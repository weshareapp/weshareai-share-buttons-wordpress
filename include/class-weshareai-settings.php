<?php
/**
 * Settings model: stored legacy option (`emailit_options`) + small new option (`weshareai_settings`).
 *
 * Service IDs, size normalisation and text sanitising are ported from the builder
 * (weshareai-builder-redesign index.html: CATALOG, BLOCKED_SERVICE_IDS, sanitizeSelectedServices,
 * canonicalizeMobileServicesCustom, parseLegacyIconSizePx, sanitizeText, validateUrl). The builder's
 * saved example JSON files are not used as a schema.
 */
defined('ABSPATH') or die('No direct access permitted');

final class Weshareai_Settings {

    const OPTION = 'emailit_options';
    const OPTION_NEW = 'weshareai_settings';
    /** sha256 of the WeShareAI-owned GA4 ID, used to reject that ID in the publisher-owned GA4 field. */
    const FIXED_WESHAREAI_GA4_SHA256 = 'e7141a105eb8d5adf5c5f9b6ef51ce538aff8e969bbc37efb76292f5a57b37ab';

    /** @var array<string,mixed>|null */
    private static $builder = null;
    /** @var array<int,string>|null */
    private static $runtime_ids = null;

    /** @return array<string,mixed> */
    public static function builder_data() {
        if (self::$builder === null) {
            self::$builder = require dirname(__FILE__) . '/data/builder-services.php';
        }
        return self::$builder;
    }

    /** @return array<int,string> every service ID the bundled runtime knows (e_mailit.services_links) */
    public static function runtime_service_ids() {
        if (self::$runtime_ids === null) {
            self::$runtime_ids = require dirname(__FILE__) . '/data/runtime-services.php';
        }
        return self::$runtime_ids;
    }

    /** @return array<string,array{0:string,1:string}> id => [name, category] from the builder catalogue */
    public static function catalog() {
        $out = array();
        foreach (self::builder_data()['catalog'] as $row) {
            $out[$row[0]] = array($row[1], $row[2]);
        }
        return $out;
    }

    /** IDs the builder keeps out of its picker (Universal Menu / monetisation cover them). */
    public static function blocked_ids() {
        return self::builder_data()['blocked'];
    }

    /** Services that exist in the runtime but are not offered for new selection (generic placeholder with no destination). */
    public static function deprecated_ids() {
        return array('AI');
    }

    /** Service IDs that group as "AI" in reports and the picker (builder category `ai`). */
    public static function ai_ids() {
        $out = array();
        foreach (self::catalog() as $id => $info) {
            if ($info[1] === 'ai') {
                $out[] = $id;
            }
        }
        return $out;
    }

    /** Exact publisher-facing heading for a builder category ("AI", never "Ai"). */
    public static function category_label($category) {
        $labels = array(
            'ai' => 'AI',
            'social' => 'Social',
            'professional' => 'Professional',
            'messaging' => 'Messaging',
            'email' => 'Email',
            'regional' => 'Regional',
            'utility' => 'Other services',
        );
        return isset($labels[$category]) ? $labels[$category] : ucfirst((string) $category);
    }

    /** Group a destination for reports: AI assistants vs everything else. */
    public static function destination_group($id) {
        return in_array($id, self::ai_ids(), true) ? 'ai' : 'social';
    }

    /**
     * Saved selection with a status per entry, in saved order. Unknown tokens are kept (never silently dropped).
     *
     * @param string|array<int,string> $raw
     * @return array<int,array{id:string,status:string}> status: ok | generic_ai | unsupported
     */
    public static function parse_selection($raw) {
        $parts = is_array($raw) ? $raw : explode(',', (string) $raw);
        $out = array();
        $seen = array();
        foreach ($parts as $part) {
            $id = trim((string) $part);
            if ($id === '' || isset($seen[$id]) || preg_match('/^[A-Za-z0-9_]{1,40}$/', $id) !== 1) {
                continue;
            }
            $seen[$id] = true;
            if (in_array($id, self::deprecated_ids(), true)) {
                $status = 'generic_ai';
            } elseif (!self::is_valid_service_id($id)) {
                $status = 'unsupported';
            } else {
                $status = 'ok';
            }
            $out[] = array('id' => $id, 'status' => $status);
        }
        return $out;
    }

    /** Services a publisher may add in the picker today. */
    public static function selectable_catalog() {
        $out = array();
        $blocked = self::blocked_ids();
        foreach (self::catalog() as $id => $info) {
            if (in_array($id, $blocked, true) || in_array($id, self::deprecated_ids(), true) || !self::is_valid_service_id($id)) {
                continue;
            }
            $out[$id] = $info;
        }
        return $out;
    }

    public static function is_valid_service_id($id) {
        return is_string($id) && preg_match('/^[A-Za-z0-9_]+$/', $id) === 1 && in_array($id, self::runtime_service_ids(), true);
    }

    /**
     * Ordered, de-duplicated list of runtime-known service IDs to RENDER. Unknown/invalid tokens and the generic "AI"
     * placeholder (no destination) are dropped from the output only; the stored value is never changed.
     * Legacy-selected IDs that the builder blocks (e.g. Copy_Link) are kept: they still work in the runtime.
     *
     * @param string|array<int,string> $raw
     * @return array<int,string>
     */
    public static function service_list($raw) {
        $parts = is_array($raw) ? $raw : explode(',', (string) $raw);
        $out = array();
        foreach ($parts as $part) {
            $id = trim((string) $part);
            if ($id !== '' && self::is_valid_service_id($id) && !in_array($id, self::deprecated_ids(), true) && !in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        return $out;
    }

    /**
     * Submitted picker value. New choices must be supported services (not the generic placeholder); entries that were
     * already saved are kept even when unsupported, so a save never deletes a legacy choice. Removal is explicit
     * (the entry is simply absent from the submitted list).
     *
     * @param string|array<int,string> $submitted
     * @param string|array<int,string> $stored
     * @return array<int,string>
     */
    public static function submitted_services($submitted, $stored) {
        $previous = array();
        foreach (self::parse_selection($stored) as $row) {
            $previous[$row['id']] = true;
        }
        $out = array();
        foreach (self::parse_selection($submitted) as $row) {
            if ($row['status'] === 'ok' || isset($previous[$row['id']])) {
                $out[] = $row['id'];
            }
        }
        return $out;
    }

    /** Case-insensitive catalogue match, blocked/unknown dropped (builder canonicalizeMobileServicesCustom). */
    public static function canonical_mobile_services($raw) {
        $by_lower = array();
        foreach (array_keys(self::catalog()) as $id) {
            $by_lower[strtolower($id)] = $id;
        }
        $blocked = array_map('strtolower', self::blocked_ids());
        $out = array();
        foreach (explode(',', (string) $raw) as $token) {
            $t = strtolower(trim($token));
            if ($t === '' || in_array($t, $blocked, true) || !isset($by_lower[$t])) {
                continue;
            }
            if (!in_array($by_lower[$t], $out, true)) {
                $out[] = $by_lower[$t];
            }
        }
        return $out;
    }

    /** Nearest allowed icon size in px (builder parseLegacyIconSizePx). */
    public static function icon_size_px($raw) {
        $sizes = self::builder_data()['icon_sizes'];
        $n = (int) preg_replace('/\D/', '', (string) $raw);
        if (in_array($n, $sizes, true)) {
            return $n;
        }
        if ($n <= 0) {
            return 32;
        }
        $best = PHP_INT_MAX;
        $nearest = 32;
        foreach ($sizes as $s) {
            $d = abs($s - $n);
            if ($d < $best) {
                $best = $d;
                $nearest = $s;
            }
        }
        return $nearest;
    }

    /** Plain text only (no markup survives): stricter than the builder's sanitizeText. */
    public static function text($value, $max = 500) {
        $s = wp_strip_all_tags((string) $value, true);
        $s = str_replace("\0", '', $s);
        $s = preg_replace('/on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>)]+)/i', '', $s);
        $s = trim((string) $s);
        return function_exists('mb_substr') ? mb_substr($s, 0, $max) : substr($s, 0, $max);
    }

    /** #hex or rgb()/rgba() only (what the legacy colour picker stored). */
    public static function hex_color($value) {
        $v = trim((string) $value);
        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v) === 1) {
            return $v;
        }
        return preg_match('/^rgba?\(\s*[0-9.]+%?\s*(?:,\s*[0-9.]+%?\s*){2,3}\)$/', $v) === 1 ? $v : '';
    }

    /**
     * Mobile service list: exact runtime IDs are kept; other tokens are canonicalised case-insensitively against the
     * builder catalogue, and builder-blocked IDs are dropped (builder canonicalizeMobileServicesCustom).
     *
     * @return array<int,string>
     */
    public static function mobile_services($raw) {
        $exact = array();
        $rest = array();
        foreach (explode(',', preg_replace('/\s+/', '', (string) $raw)) as $token) {
            if ($token === '') {
                continue;
            }
            if (self::is_valid_service_id($token)) {
                $exact[$token] = true;
                $rest[] = $token;
            } else {
                $rest[] = $token;
            }
        }
        $by_lower = array();
        foreach (array_keys(self::catalog()) as $id) {
            $by_lower[strtolower($id)] = $id;
        }
        $blocked = array_map('strtolower', self::blocked_ids());
        $out = array();
        foreach ($rest as $token) {
            if (isset($exact[$token])) {
                $id = $token;
            } else {
                $t = strtolower($token);
                if (in_array($t, $blocked, true) || !isset($by_lower[$t])) {
                    continue;
                }
                $id = $by_lower[$t];
            }
            if (self::is_valid_service_id($id) && !in_array($id, self::deprecated_ids(), true) && !in_array($id, $out, true)) {
                $out[] = $id;
            }
        }
        return $out;
    }

    /** HTTPS URL (builder validateUrl without the localhost exception for stored settings). */
    public static function https_url($value) {
        $s = trim((string) $value);
        if ($s === '' || preg_match('/[<>"\'\s]/', $s)) {
            return '';
        }
        $parts = wp_parse_url($s);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return '';
        }
        return $s;
    }

    public static function bool_str($value) {
        return ($value === true || $value === 'true' || $value === '1' || $value === 1 || $value === 'on') ? 'true' : '';
    }

    /** @return array<string,mixed> defaults for a fresh install */
    public static function defaults() {
        return array(
            'toolbar_type' => 'circular',
            'icon_size' => '32 px',
            'rounded' => '',
            'global_button' => 'last',
            'open_on' => 'onclick',
            'text_display' => 'Share',
            'default_buttons' => implode(',', self::builder_data()['recommended']),
            'emailit_showonhome' => '',
            'emailit_showonpages' => 'true',
            'emailit_showonposts' => 'true',
            'emailit_showonexcerpts' => '',
            'emailit_showonarchives' => '',
            'emailit_showoncats' => '',
            'emailit_showonsearch' => '',
            'button_position' => 'bottom',
            'follow_services' => '{}',
            'floating_bar' => 'disabled',
            'floating_type' => 'circular',
            'floating_button_set' => 'floating_same',
            'floating_icon_size' => '32 px',
            'floating_rounded' => '',
            'after_share_dialog' => '',
            'thanks_message' => '',
            'mobile_bar' => '',
            'mobile_position' => 'bottom',
            'display_ads' => '',
            'display_counter' => '',
            'emailit_branding' => '',
            'notrack' => 'true',
            'hover_pinit' => '',
            'popup' => '',
            'ad_url' => '',
            'headline_font-family' => 'Arial,Arial,Helvetica,sans-serif',
            'headline_font-size' => '26px',
            'headline_color' => '#000000',
            'plugin_type' => 'content',
        );
    }

    /**
     * Defaults for the part of the settings page that "Restore button defaults" stages: button appearance, services,
     * placements and after-share. Never contains GA4, counting, reports, migration backups or other settings.
     *
     * @return array{legacy:array<string,string>,after_share:array<string,mixed>}
     */
    public static function button_defaults() {
        $d = self::defaults();
        $keys = array('toolbar_type', 'icon_size', 'rounded', 'global_button', 'default_buttons', 'emailit_showonhome', 'emailit_showonpages', 'emailit_showonposts',
            'emailit_showonexcerpts', 'emailit_showonarchives', 'emailit_showoncats', 'emailit_showonsearch', 'button_position', 'floating_bar', 'mobile_bar', 'mobile_position', 'thanks_message');
        $legacy = array();
        foreach ($keys as $k) {
            $legacy[$k] = (string) $d[$k];
        }
        $after = self::normalise_new(array())['after_share'];
        $after['mode'] = 'disabled';
        return array('legacy' => $legacy, 'after_share' => $after);
    }

    /**
     * Stored legacy options merged over defaults. In-memory only; never persisted by a read.
     *
     * @return array<string,mixed>
     */
    public static function get() {
        $stored = get_option(self::OPTION, array());
        if (!is_array($stored)) {
            $stored = array();
        }
        return array_merge(self::defaults(), $stored);
    }

    /** @return array<string,mixed> normalised contents of the `weshareai_settings` option (never persisted by a read) */
    public static function new_settings() {
        $stored = get_option(self::OPTION_NEW, array());
        return self::normalise_new(is_array($stored) ? $stored : array());
    }

    /**
     * @param array<string,mixed> $stored
     * @return array<string,mixed>
     */
    public static function normalise_new($stored) {
        $ga4 = (isset($stored['ga4']) && is_array($stored['ga4'])) ? $stored['ga4'] : array();
        $id = isset($ga4['measurement_id']) ? self::ga4_id($ga4['measurement_id']) : '';
        $after = (isset($stored['after_share']) && is_array($stored['after_share'])) ? $stored['after_share'] : array();
        $cta = (isset($after['cta']) && is_array($after['cta'])) ? $after['cta'] : array();
        $mode = isset($after['mode']) ? (string) $after['mode'] : '';
        $meas = (isset($stored['measurement']) && is_array($stored['measurement'])) ? $stored['measurement'] : array();
        $since = isset($meas['since']) ? (string) $meas['since'] : '';
        return array(
            'ga4' => array(
                'enabled' => !empty($ga4['enabled']) && $id !== '',
                'measurement_id' => $id,
            ),
            'after_share' => array(
                'mode' => in_array($mode, array('disabled', 'thanks', 'cta'), true) ? $mode : '',
                'cta' => array(
                    'message' => self::text(isset($cta['message']) ? $cta['message'] : '', 160),
                    'label' => self::text(isset($cta['label']) ? $cta['label'] : '', 40),
                    'url' => self::cta_url(isset($cta['url']) ? $cta['url'] : ''),
                ),
            ),
            'measurement' => array(
                'enabled' => !empty($meas['enabled']),
                'since' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $since) === 1 ? $since : '',
            ),
        );
    }

    /** Effective after-share mode: explicit choice, else derived from the legacy `after_share_dialog` flag. */
    public static function after_share_mode($legacy, $new) {
        if (!empty($new['after_share']['mode'])) {
            $mode = $new['after_share']['mode'];
            $on = isset($legacy['after_share_dialog']) && $legacy['after_share_dialog'] !== '' && $legacy['after_share_dialog'] !== '0';
            if ($mode !== 'disabled' && !$on) {
                return 'disabled';
            }
            return $mode;
        }
        $on = isset($legacy['after_share_dialog']) && $legacy['after_share_dialog'] !== '' && $legacy['after_share_dialog'] !== '0';
        return $on ? 'thanks' : 'disabled';
    }

    /** HTTPS destination for the after-share call to action: no credentials, no whitespace/markup, bounded length. */
    public static function cta_url($value) {
        $s = self::https_url($value);
        if ($s === '' || strlen($s) > 500) {
            return '';
        }
        $parts = wp_parse_url($s);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || strpos((string) $parts['host'], '.') === false || preg_match('/[\x00-\x1f\\\\]/', $s)) {
            return '';
        }
        return $s;
    }

    /** Valid publisher GA4 ID; the WeShareAI-owned property cannot be used in this publisher field. */
    public static function ga4_id($value) {
        $v = strtoupper(trim((string) $value));
        if (preg_match('/^G-[A-Z0-9]{4,12}$/', $v) !== 1 || hash('sha256', $v) === self::FIXED_WESHAREAI_GA4_SHA256) {
            return '';
        }
        return $v;
    }

    /**
     * Writes `emailit_options` verbatim. register_setting() attaches sanitize_form() to update_option() in admin
     * requests; migration and rollback must restore/extend the stored value exactly, so the filter is bypassed.
     *
     * @param mixed $value
     */
    public static function write_raw($value) {
        $filter = 'sanitize_option_' . self::OPTION;
        $had = has_filter($filter, array(__CLASS__, 'sanitize_form'));
        if ($had !== false) {
            remove_filter($filter, array(__CLASS__, 'sanitize_form'), $had);
        }
        update_option(self::OPTION, $value);
        if ($had !== false) {
            add_filter($filter, array(__CLASS__, 'sanitize_form'), $had);
        }
    }

    /**
     * Settings API sanitize callback for `emailit_options`. Starts from the stored array so keys the form does
     * not own (follow_services, headline_*, FB_appId, TwitterID, intergrate_*, ...) are never lost.
     *
     * @param mixed $input
     * @return array<string,mixed>
     */
    public static function sanitize_form($input) {
        $current = get_option(self::OPTION, array());
        if (!is_array($current)) {
            $current = array();
        }
        if (!is_array($input)) {
            return $current;
        }
        $out = array_merge(self::defaults(), $current);

        foreach (array('emailit_showonhome', 'emailit_showonpages', 'emailit_showonposts', 'emailit_showonexcerpts', 'emailit_showonarchives', 'emailit_showoncats', 'emailit_showonsearch', 'mobile_bar', 'after_share_dialog', 'display_ads', 'display_counter', 'rounded', 'floating_rounded', 'emailit_branding') as $key) {
            if (array_key_exists($key, $input)) {
                $out[$key] = self::bool_str($input[$key]);
            }
        }

        $stored_style = isset($current['toolbar_type']) && is_string($current['toolbar_type']) ? array($current['toolbar_type']) : array();
        $enums = array(
            // Legacy styles (native, large, small) are not selectable any more; the stored value is accepted so an unrelated save keeps it.
            'toolbar_type' => array_merge(array('square', 'circular', 'wide'), $stored_style),
            'floating_type' => array('square', 'circular', 'wide'),
            'button_position' => array('top', 'bottom', 'both'),
            'floating_bar' => array('disabled', 'left', 'right'),
            'global_button' => array('first', 'last', 'disabled'),
            'mobile_position' => array('top', 'bottom'),
            'open_on' => array('onclick', 'onhover'),
        );
        foreach ($enums as $key => $allowed) {
            if (array_key_exists($key, $input) && in_array((string) $input[$key], $allowed, true)) {
                $out[$key] = (string) $input[$key];
            }
        }

        foreach (array('icon_size', 'floating_icon_size') as $key) {
            if (array_key_exists($key, $input)) {
                $out[$key] = self::icon_size_px($input[$key]) . ' px';
            }
        }

        if (array_key_exists('default_buttons', $input)) {
            $out['default_buttons'] = implode(',', self::submitted_services($input['default_buttons'], isset($current['default_buttons']) ? $current['default_buttons'] : ''));
        }

        if (array_key_exists('text_display', $input)) {
            $text = self::text($input['text_display'], 40);
            $out['text_display'] = $text === '' ? 'Share' : $text;
        }
        if (array_key_exists('thanks_message', $input)) {
            $out['thanks_message'] = self::text($input['thanks_message'], 500);
        }
        foreach (array('global_back_color', 'global_text_color', 'back_color', 'text_color') as $key) {
            if (array_key_exists($key, $input)) {
                $out[$key] = self::hex_color($input[$key]);
            }
        }

        return $out;
    }

    /**
     * Sanitize callback for `weshareai_settings`. Merges onto the stored value: a top-level section that is absent from
     * the input (e.g. `ga4` when the buttons form is saved, or `measurement` when the GA4 form is saved) is preserved.
     *
     * @param mixed $input
     * @return array<string,mixed>
     */
    public static function sanitize_new($input) {
        $input = is_array($input) ? $input : array();
        $stored = get_option(self::OPTION_NEW, array());
        $current = self::normalise_new(is_array($stored) ? $stored : array());
        $merged = $current;

        if (isset($input['ga4']) && is_array($input['ga4'])) {
            $id = self::ga4_id(isset($input['ga4']['measurement_id']) ? $input['ga4']['measurement_id'] : '');
            $merged['ga4'] = array(
                'enabled' => (!empty($input['ga4']['enabled']) && $id !== ''),
                'measurement_id' => $id,
            );
        }
        if (isset($input['after_share']) && is_array($input['after_share'])) {
            $in = $input['after_share'];
            $mode = isset($in['mode']) ? (string) $in['mode'] : $current['after_share']['mode'];
            $merged['after_share']['mode'] = in_array($mode, array('disabled', 'thanks', 'cta'), true) ? $mode : $current['after_share']['mode'];
            if (isset($in['cta']) && is_array($in['cta'])) {
                foreach (array('message' => 160, 'label' => 40) as $k => $max) {
                    if (array_key_exists($k, $in['cta'])) {
                        $merged['after_share']['cta'][$k] = self::text($in['cta'][$k], $max);
                    }
                }
                if (array_key_exists('url', $in['cta'])) {
                    $merged['after_share']['cta']['url'] = self::cta_url($in['cta']['url']);
                }
            }
        }
        if (isset($input['measurement']) && is_array($input['measurement']) && array_key_exists('enabled', $input['measurement'])) {
            $on = self::bool_str($input['measurement']['enabled']) === 'true';
            if ($on && !$current['measurement']['enabled']) {
                $merged['measurement']['since'] = gmdate('Y-m-d');
            }
            $merged['measurement']['enabled'] = $on;
        }

        // Unknown top-level keys of the stored value (future sections) are carried over untouched.
        $extra = is_array($stored) ? array_diff_key($stored, array('ga4' => 1, 'after_share' => 1, 'measurement' => 1, 'schema' => 1)) : array();
        return array_merge($extra, array('schema' => 2), $merged);
    }
}
