<?php
/**
 * Local sharing statistics (click counts only).
 *
 * - Bounded daily aggregates in two indexed tables; nothing is stored per visitor, no IP, no persistent ID, no text.
 * - A public REST endpoint validates every field against allow-lists and existing public posts.
 * - Duplicate deliveries are absorbed by a short-lived event-id table (unique key, atomic INSERT IGNORE).
 * - Event-id claims and aggregate increments are committed in ONE transaction, so an interrupted request leaves neither
 *   a claim without a count nor a count without a claim (SQLite and MariaDB/MySQL InnoDB). Increments are atomic SQL
 *   (`clicks = clicks + n`); writes per request are bounded and reported back.
 * - Admission control: a site-wide event budget per minute is checked (read) before any event insert and consumed with
 *   one atomic conditional UPDATE. Refused requests cost no database write. The budget is global, not per visitor: it
 *   deliberately uses no IP address, no cookie and no persistent identifier. It limits database writes, not the cost
 *   of PHP/WordPress handling a request; per-client throttling needs an unresolved infrastructure/policy decision.
 * - No option write happens per event. Options are written only on a (rate-limited) collection error.
 *
 * These are counts of clicks on share buttons. They are not completed shares, visitors, sessions or click-through rate.
 * Nothing in this class contacts any external service: local counting is separate from the optional WeShareAI Analytics adapter.
 */
defined('ABSPATH') or die('No direct access permitted');

final class Weshareai_Measure {

    const DB_VERSION = '2';
    const DB_VERSION_OPTION = 'weshareai_db_version';
    const HEALTH_OPTION = 'weshareai_measure_health';
    const ROUTE_NS = 'weshareai/v1';
    const ROUTE = '/click';
    const CRON_HOOK = 'weshareai_daily_cleanup';
    const MAX_BODY = 4096;
    const MAX_EVENTS = 10;
    const RETAIN_DAYS = 400;
    const SEEN_RETAIN_DAYS = 2;
    const CLEANUP_BATCH = 2000;
    const CLEANUP_MAX_BATCHES = 5;
    const ERROR_WRITE_INTERVAL = 300;
    const BUDGET_WINDOW = 60;
    const BUDGET_DEFAULT = 300;
    const BUDGET_MIN = 30;
    const BUDGET_MAX = 6000;
    const BUDGET_RETAIN_WINDOWS = 1440;

    /** @return array<string,string> placement id => publisher-facing label */
    public static function placements() {
        return array(
            'content_top' => 'Above content',
            'content_bottom' => 'Below content',
            'manual' => 'Manual (token or widget)',
            'floating' => 'Floating bar',
            'mobile' => 'Mobile bar',
            'menu' => 'Universal menu',
        );
    }

    public static function register_hooks() {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
        add_action('plugins_loaded', array(__CLASS__, 'maybe_install'), 6);
        add_action(self::CRON_HOOK, array(__CLASS__, 'cleanup'));
        add_action('init', array(__CLASS__, 'schedule_cleanup'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_script'), 20);
        add_action('wp_head', array(__CLASS__, 'print_config'), 2);
    }

    public static function table_clicks() {
        global $wpdb;
        return $wpdb->prefix . 'weshareai_clicks';
    }

    public static function table_seen() {
        global $wpdb;
        return $wpdb->prefix . 'weshareai_seen';
    }

    public static function table_budget() {
        global $wpdb;
        return $wpdb->prefix . 'weshareai_budget';
    }

    // ------------------------------------------------------------------ policy boundary

    /**
     * Counting state: `disabled` (publisher has not switched it on), `denied` (a site policy hook refuses it) or `active`.
     * Counting is OFF by default on fresh installs and upgrades; the publisher switches it on explicitly after reading the
     * disclosure in the settings page. The plugin does not read any visitor consent signal and has no consent-tool integration:
     * the `weshareai_measurement_allowed` filter lets a site's own consent/policy code deny counting.
     *
     * @return string
     */
    public static function state() {
        $new = Weshareai_Settings::new_settings();
        if (empty($new['measurement']['enabled'])) {
            return 'disabled';
        }
        $allowed = apply_filters('weshareai_measurement_allowed', true);
        return $allowed === false ? 'denied' : 'active';
    }

    public static function is_active() {
        return self::state() === 'active';
    }

    // ------------------------------------------------------------------ install / schema

    public static function maybe_install() {
        if (get_option(self::DB_VERSION_OPTION) === self::DB_VERSION) {
            return;
        }
        self::install();
    }

    /** Admin-side repair: recreate the tables if they were dropped while the version option survived. */
    public static function ensure_tables() {
        if (!self::tables_exist()) {
            self::install();
        }
        return self::tables_exist();
    }

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $clicks = self::table_clicks();
        $seen = self::table_seen();
        $budget = self::table_budget();
        dbDelta("CREATE TABLE {$clicks} (
  day date NOT NULL,
  post_id bigint(20) unsigned NOT NULL,
  destination varchar(40) NOT NULL,
  placement varchar(16) NOT NULL,
  clicks int(10) unsigned NOT NULL default 0,
  PRIMARY KEY  (day,post_id,destination,placement),
  KEY post_day (post_id,day)
) {$charset} ENGINE=InnoDB;");
        dbDelta("CREATE TABLE {$seen} (
  event_id char(24) NOT NULL,
  day date NOT NULL,
  PRIMARY KEY  (event_id),
  KEY by_day (day)
) {$charset} ENGINE=InnoDB;");
        dbDelta("CREATE TABLE {$budget} (
  slot int(10) unsigned NOT NULL,
  used int(10) unsigned NOT NULL default 0,
  PRIMARY KEY  (slot)
) {$charset};");
        if (self::tables_exist()) {
            update_option(self::DB_VERSION_OPTION, self::DB_VERSION, false);
        }
    }

    public static function unschedule_cleanup() {
        wp_clear_scheduled_hook(self::CRON_HOOK);
    }

    public static function tables_exist() {
        global $wpdb;
        foreach (array(self::table_clicks(), self::table_seen(), self::table_budget()) as $table) {
            $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
            if ($found !== $table) {
                return false;
            }
        }
        return true;
    }

    public static function schedule_cleanup() {
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK);
        }
    }

    /** Bounded cleanup: at most CLEANUP_MAX_BATCHES batches of CLEANUP_BATCH rows per table per run. */
    public static function cleanup() {
        global $wpdb;
        $deleted = array('clicks' => 0, 'seen' => 0, 'budget' => 0);
        $budget_cut = (int) floor(time() / self::BUDGET_WINDOW) - self::BUDGET_RETAIN_WINDOWS;
        $deleted['budget'] = (int) $wpdb->query($wpdb->prepare('DELETE FROM ' . self::table_budget() . ' WHERE slot < %d LIMIT %d', $budget_cut, self::CLEANUP_BATCH)); // phpcs:ignore WordPress.DB.PreparedSQL
        $limits = array(
            array('seen', self::table_seen(), gmdate('Y-m-d', time() - self::SEEN_RETAIN_DAYS * DAY_IN_SECONDS)),
            array('clicks', self::table_clicks(), gmdate('Y-m-d', time() - self::RETAIN_DAYS * DAY_IN_SECONDS)),
        );
        foreach ($limits as $row) {
            for ($i = 0; $i < self::CLEANUP_MAX_BATCHES; $i++) {
                $n = $wpdb->query($wpdb->prepare("DELETE FROM {$row[1]} WHERE day < %s LIMIT %d", $row[2], self::CLEANUP_BATCH)); // phpcs:ignore WordPress.DB.PreparedSQL
                if (!is_int($n) || $n <= 0) {
                    break;
                }
                $deleted[$row[0]] += $n;
                if ($n < self::CLEANUP_BATCH) {
                    break;
                }
            }
        }
        return $deleted;
    }

    // ------------------------------------------------------------------ front end hooks

    public static function enqueue_script() {
        if (is_feed() || !self::is_active()) {
            return;
        }
        wp_enqueue_script('weshareai-measure', plugins_url('assets/js/weshareai-measure.js', EMAILIT_PLUGIN_FILE), array(), EMAILIT_VERSION, true);
    }

    public static function print_config() {
        if (is_feed() || !self::is_active()) {
            return;
        }
        $post = (is_singular() && get_queried_object_id()) ? (int) get_queried_object_id() : 0;
        $cfg = array(
            'endpoint' => rest_url(self::ROUTE_NS . self::ROUTE),
            'post' => $post,
        );
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
        echo "<script type='text/javascript' id='weshareai-measure-config'>window.weshareai_measure = " . wp_json_encode($cfg, $flags) . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
    }

    // ------------------------------------------------------------------ REST endpoint

    public static function register_routes() {
        register_rest_route(self::ROUTE_NS, self::ROUTE, array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'handle_click'),
            'permission_callback' => '__return_true',
        ));
    }

    /**
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public static function handle_click($request) {
        $state = self::state();
        if ($state !== 'active') {
            return new WP_REST_Response(array('status' => $state), 403);
        }
        $body = (string) $request->get_body();
        if ($body === '' || strlen($body) > self::MAX_BODY) {
            return new WP_REST_Response(array('status' => 'bad_request'), strlen($body) > self::MAX_BODY ? 413 : 400);
        }
        $data = json_decode($body, true);
        if (!is_array($data) || !isset($data['events']) || !is_array($data['events']) || count($data['events']) < 1 || count($data['events']) > self::MAX_EVENTS) {
            return new WP_REST_Response(array('status' => 'bad_request'), 400);
        }
        $result = self::ingest($data['events'], true);
        if (!empty($result['limited'])) {
            $response = new WP_REST_Response(array('status' => 'rate_limited', 'retry_after' => $result['retry_after']), 429);
            $response->header('Retry-After', (string) $result['retry_after']);
            return $response;
        }
        $status = $result['error'] ? 503 : 200;
        unset($result['error'], $result['limited'], $result['retry_after']);
        return new WP_REST_Response($result, $status);
    }

    /** Events per minute the whole site accepts (site-wide, never per visitor). Filterable within hard bounds. */
    public static function budget_limit() {
        $v = (int) apply_filters('weshareai_collector_events_per_minute', self::BUDGET_DEFAULT);
        return max(self::BUDGET_MIN, min(self::BUDGET_MAX, $v));
    }

    /**
     * Admission control for $n events. Read first: a refused request performs no write. Otherwise one atomic
     * conditional UPDATE consumes the budget (`used = used + n WHERE used + n <= limit`), so concurrent requests cannot
     * overshoot it. The budget is committed immediately (outside the event transaction) so a refused or failed request
     * never holds a lock on it.
     *
     * @return array{ok:bool,error:bool,retry_after:int,writes:int}
     */
    public static function admit($n, $now = null) {
        global $wpdb;
        $now = $now === null ? time() : (int) $now;
        $n = max(1, (int) $n);
        $limit = self::budget_limit();
        $slot = (int) floor($now / self::BUDGET_WINDOW);
        $retry = max(1, ($slot + 1) * self::BUDGET_WINDOW - $now);
        $table = self::table_budget();
        $writes = 0;

        $used = $wpdb->get_var($wpdb->prepare("SELECT used FROM {$table} WHERE slot = %d", $slot)); // phpcs:ignore WordPress.DB.PreparedSQL
        if ($wpdb->last_error !== '') {
            return array('ok' => false, 'error' => true, 'retry_after' => $retry, 'writes' => 0);
        }
        if ($used !== null && (int) $used + $n > $limit) {
            return array('ok' => false, 'error' => false, 'retry_after' => $retry, 'writes' => 0);
        }
        if ($used === null) {
            $writes++;
            if ($wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$table} (slot, used) VALUES (%d, 0)", $slot)) === false) { // phpcs:ignore WordPress.DB.PreparedSQL
                return array('ok' => false, 'error' => true, 'retry_after' => $retry, 'writes' => $writes);
            }
        }
        $writes++;
        $affected = $wpdb->query($wpdb->prepare("UPDATE {$table} SET used = used + %d WHERE slot = %d AND used + %d <= %d", $n, $slot, $n, $limit)); // phpcs:ignore WordPress.DB.PreparedSQL
        if ($affected === false) {
            return array('ok' => false, 'error' => true, 'retry_after' => $retry, 'writes' => $writes);
        }
        return array('ok' => (int) $affected === 1, 'error' => false, 'retry_after' => $retry, 'writes' => $writes);
    }

    /** True when the event tables support transactions (SQLite integration, or InnoDB on MySQL/MariaDB). */
    public static function transactional($refresh = false) {
        global $wpdb;
        static $cache = null;
        if ($cache !== null && !$refresh) {
            return $cache;
        }
        if (defined('SQLITE_DB_DROPIN_VERSION') || stripos(get_class($wpdb), 'sqlite') !== false) {
            return $cache = true;
        }
        foreach (array(self::table_clicks(), self::table_seen()) as $table) {
            $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table));
            if (!is_string($engine) || strcasecmp($engine, 'InnoDB') !== 0) {
                return $cache = false;
            }
        }
        return $cache = true;
    }

    /**
     * Whether the collector can store events right now, for the admin page. Read-only: never converts or alters tables.
     *
     * @return array{status:string,engines:array<string,string>} status: ok | tables | engine
     */
    public static function storage_health() {
        global $wpdb;
        if (!self::tables_exist()) {
            return array('status' => 'tables', 'engines' => array());
        }
        if (self::transactional(true)) {
            return array('status' => 'ok', 'engines' => array());
        }
        $engines = array();
        foreach (array(self::table_clicks(), self::table_seen()) as $table) {
            $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table));
            $engines[$table] = is_string($engine) && $engine !== '' ? $engine : 'unknown';
        }
        return array('status' => 'engine', 'engines' => $engines);
    }

    /**
     * Validates the events (no database access), then (optionally) applies admission control, then writes.
     *
     * @param array<int,mixed> $events
     * @param bool             $admission Apply the site-wide event budget (the REST route does; direct callers may not).
     * @return array<string,mixed> accepted, duplicates, rejected, writes, admission_writes, error, limited, retry_after
     */
    public static function ingest($events, $admission = false) {
        $out = array('accepted' => 0, 'duplicates' => 0, 'rejected' => 0, 'writes' => 0, 'admission_writes' => 0, 'error' => false, 'limited' => false, 'retry_after' => 0);
        $list = self::normalize($events, $out);
        if (!$list) {
            return $out;
        }
        if ($admission) {
            $a = self::admit(count($list));
            $out['admission_writes'] = $a['writes'];
            if ($a['error']) {
                $out['error'] = true;
                self::record_error('budget');
                return $out;
            }
            if (!$a['ok']) {
                $out['limited'] = true;
                $out['retry_after'] = $a['retry_after'];
                $out['rejected'] = 0;
                $out['duplicates'] = 0;
                return $out;
            }
        }
        $list = self::drop_non_public($list, $out);
        if ($list) {
            self::write($list, $out);
        }
        return $out;
    }

    /**
     * Structural validation only. @return array<int,array{0:string,1:int,2:string,3:string}> [id24, post, dest, place]
     */
    private static function normalize($events, &$out) {
        $allowed_dest = array_flip(array_diff(Weshareai_Settings::runtime_service_ids(), array('EMAILiT', 'AI')));
        $placements = self::placements();
        $seen = array();
        $list = array();
        foreach ($events as $e) {
            if (!is_array($e)) {
                $out['rejected']++;
                continue;
            }
            $id = isset($e['id']) && is_string($e['id']) ? strtolower($e['id']) : '';
            $post = isset($e['post']) && (is_int($e['post']) || (is_string($e['post']) && ctype_digit($e['post']))) ? (int) $e['post'] : -1;
            $dest = isset($e['dest']) && is_string($e['dest']) ? $e['dest'] : '';
            $place = isset($e['place']) && is_string($e['place']) ? $e['place'] : '';
            if (preg_match('/^[a-f0-9]{16,24}$/', $id) !== 1 || $post < 0 || $post > 4294967295 || !isset($allowed_dest[$dest]) || !isset($placements[$place]) || isset($seen[$id])) {
                if (isset($seen[$id])) {
                    $out['duplicates']++;
                } else {
                    $out['rejected']++;
                }
                continue;
            }
            $seen[$id] = true;
            $list[] = array(str_pad($id, 24, '0'), $post, $dest, $place);
        }
        return $list;
    }

    private static function drop_non_public($list, &$out) {
        $post_ok = array(0 => true);
        $keep = array();
        foreach ($list as $e) {
            if (!isset($post_ok[$e[1]])) {
                $post_ok[$e[1]] = self::is_public_post($e[1]);
            }
            if ($post_ok[$e[1]]) {
                $keep[] = $e;
            } else {
                $out['rejected']++;
            }
        }
        return $keep;
    }

    /**
     * Claims event ids and increments the aggregates inside one transaction. If the request is interrupted at any
     * point before COMMIT the server discards both, so no event stays claimed-but-uncounted. Rows are touched in sorted
     * order to keep concurrent requests from deadlocking.
     */
    private static function write($list, &$out) {
        global $wpdb;
        if (!self::transactional()) {
            $out['error'] = true;
            self::record_error('engine');
            return;
        }
        usort($list, static function ($a, $b) {
            return strcmp($a[0], $b[0]);
        });
        $today = gmdate('Y-m-d');
        if ($wpdb->query('START TRANSACTION') === false) {
            $out['error'] = true;
            self::record_error('begin');
            return;
        }
        $agg = array();
        $duplicates = 0;
        $writes = 0;
        foreach ($list as $e) {
            $writes++;
            $inserted = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . self::table_seen() . ' (event_id, day) VALUES (%s, %s)', $e[0], $today)); // phpcs:ignore WordPress.DB.PreparedSQL
            if ($inserted === false) {
                self::fail_write($out, 'seen_insert', $writes);
                return;
            }
            if ((int) $inserted === 0) {
                $duplicates++;
                continue;
            }
            $key = $e[1] . '|' . $e[2] . '|' . $e[3];
            if (!isset($agg[$key])) {
                $agg[$key] = array($e[1], $e[2], $e[3], 0);
            }
            $agg[$key][3]++;
        }
        ksort($agg, SORT_STRING);
        $accepted = 0;
        foreach ($agg as $row) {
            $writes++;
            if (!self::increment($today, $row[0], $row[1], $row[2], $row[3])) {
                self::fail_write($out, 'upsert', $writes);
                return;
            }
            $accepted += $row[3];
        }
        if ($wpdb->query('COMMIT') === false) {
            self::fail_write($out, 'commit', $writes);
            return;
        }
        $out['accepted'] += $accepted;
        $out['duplicates'] += $duplicates;
        $out['writes'] += $writes;
    }

    private static function fail_write(&$out, $code, $writes) {
        global $wpdb;
        $wpdb->query('ROLLBACK');
        $out['error'] = true;
        $out['writes'] += $writes;
        self::record_error($code);
    }

    /** Atomic increment of one daily aggregate row. */
    public static function increment($day, $post_id, $destination, $placement, $n) {
        global $wpdb;
        $n = max(1, (int) $n);
        return $wpdb->query($wpdb->prepare(
            "INSERT INTO {$wpdb->prefix}weshareai_clicks (day, post_id, destination, placement, clicks) VALUES (%s, %d, %s, %s, %d) ON DUPLICATE KEY UPDATE clicks = clicks + %d",
            $day,
            $post_id,
            $destination,
            $placement,
            $n,
            $n
        )) !== false;
    }

    private static function is_public_post($post_id) {
        if ($post_id === 0) {
            return true;
        }
        $post = get_post($post_id);
        return $post instanceof WP_Post && $post->post_status === 'publish' && $post->post_password === '' && is_post_type_viewable($post->post_type);
    }

    /** Rate-limited error record: at most one option write per ERROR_WRITE_INTERVAL seconds, never per event. */
    public static function record_error($code) {
        $h = get_option(self::HEALTH_OPTION, array());
        $h = is_array($h) ? $h : array();
        $now = time();
        if (!empty($h['last_at']) && ($now - (int) $h['last_at']) < self::ERROR_WRITE_INTERVAL) {
            return;
        }
        update_option(self::HEALTH_OPTION, array(
            'last_at' => $now,
            'last_code' => preg_replace('/[^a-z_]/', '', (string) $code),
            'count' => (isset($h['count']) ? (int) $h['count'] : 0) + 1,
        ), false);
    }

    /** @return array{last_at:int,last_code:string,count:int}|null */
    public static function last_error() {
        $h = get_option(self::HEALTH_OPTION, array());
        if (!is_array($h) || empty($h['last_at'])) {
            return null;
        }
        return array('last_at' => (int) $h['last_at'], 'last_code' => (string) $h['last_code'], 'count' => (int) $h['count']);
    }

    // ------------------------------------------------------------------ reports

    /**
     * @param string $from Y-m-d
     * @param string $to   Y-m-d
     * @return array<string,int> day => clicks (only days with data)
     */
    public static function daily_totals($from, $to) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT day, SUM(clicks) AS c FROM ' . self::table_clicks() . ' WHERE day BETWEEN %s AND %s GROUP BY day ORDER BY day', $from, $to), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL
        $out = array();
        foreach ((array) $rows as $r) {
            $out[(string) $r['day']] = (int) $r['c'];
        }
        return $out;
    }

    /** @return array<int,array{post_id:int,clicks:int}> */
    public static function top_posts($from, $to, $limit = 10) {
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT post_id, SUM(clicks) AS c FROM ' . self::table_clicks() . ' WHERE day BETWEEN %s AND %s AND post_id > 0 GROUP BY post_id ORDER BY c DESC, post_id ASC LIMIT %d', $from, $to, $limit), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL
        $out = array();
        foreach ((array) $rows as $r) {
            $out[] = array('post_id' => (int) $r['post_id'], 'clicks' => (int) $r['c']);
        }
        return $out;
    }

    /** @return array<string,int> */
    public static function by_column($column, $from, $to) {
        global $wpdb;
        $column = $column === 'placement' ? 'placement' : 'destination';
        $rows = $wpdb->get_results($wpdb->prepare("SELECT {$column} AS k, SUM(clicks) AS c FROM " . self::table_clicks() . " WHERE day BETWEEN %s AND %s GROUP BY {$column} ORDER BY c DESC, k ASC", $from, $to), ARRAY_A); // phpcs:ignore WordPress.DB.PreparedSQL
        $out = array();
        foreach ((array) $rows as $r) {
            $out[(string) $r['k']] = (int) $r['c'];
        }
        return $out;
    }

    /** Number of clicks logged on the site's listing/archive pages (post_id 0). */
    public static function unattributed($from, $to) {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(clicks),0) FROM ' . self::table_clicks() . ' WHERE day BETWEEN %s AND %s AND post_id = 0', $from, $to)); // phpcs:ignore WordPress.DB.PreparedSQL
    }

    /**
     * Full report model for a 7- or 30-day window ending today (UTC) and the comparable previous window.
     * The previous period is only offered when measurement was on for the whole of it.
     *
     * @param int         $days 7 or 30
     * @param string|null $today Y-m-d (tests)
     * @return array<string,mixed>
     */
    public static function report($days, $today = null) {
        $days = $days === 30 ? 30 : 7;
        $today = $today ?: gmdate('Y-m-d');
        $t = strtotime($today . ' 00:00:00 UTC');
        $cur_from = gmdate('Y-m-d', $t - ($days - 1) * DAY_IN_SECONDS);
        $prev_to = gmdate('Y-m-d', $t - $days * DAY_IN_SECONDS);
        $prev_from = gmdate('Y-m-d', $t - (2 * $days - 1) * DAY_IN_SECONDS);

        $new = Weshareai_Settings::new_settings();
        $since = $new['measurement']['since'];
        $report = array(
            'days' => $days,
            'state' => self::state(),
            'tables' => self::tables_exist(),
            'error' => self::last_error(),
            'since' => $since,
            'from' => $cur_from,
            'to' => $today,
            'prev_from' => $prev_from,
            'prev_to' => $prev_to,
        );
        if (!$report['tables']) {
            return $report;
        }
        $series = self::daily_totals($cur_from, $today);
        $trend = array();
        $total = 0;
        for ($i = 0; $i < $days; $i++) {
            $d = gmdate('Y-m-d', $t - ($days - 1 - $i) * DAY_IN_SECONDS);
            $measured = ($since === '' && isset($series[$d])) || ($since !== '' && $d >= $since) || isset($series[$d]);
            $c = isset($series[$d]) ? $series[$d] : 0;
            $trend[] = array('day' => $d, 'clicks' => $c, 'measured' => $measured);
            $total += $c;
        }
        $report['trend'] = $trend;
        $report['total'] = $total;
        $report['posts'] = self::top_posts($cur_from, $today);
        $report['unattributed'] = self::unattributed($cur_from, $today);
        $report['destinations'] = self::by_column('destination', $cur_from, $today);
        $report['placements'] = self::by_column('placement', $cur_from, $today);

        $report['previous'] = null;
        $report['previous_note'] = '';
        if ($since === '' || $since > $prev_from) {
            $report['previous_note'] = $since === ''
                ? 'No comparison yet: there is no recorded start date for counting.'
                : 'No comparison yet: counting was switched on ' . $since . ', after the start of the previous period (' . $prev_from . ').';
        } else {
            $prev_total = array_sum(self::daily_totals($prev_from, $prev_to));
            $report['previous'] = $prev_total;
        }
        return $report;
    }
}
