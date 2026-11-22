<?php
/**
 * Safe, idempotent, rollback-able migration of the legacy `emailit_options`.
 *
 * Replaces the legacy `emailit_update()`, which called delete_option('emailit_options') whenever
 * `emailit_version` was missing (`isset(false)` is true, and version_compare(false, '8.0', '<') is true) and
 * overwrote existing values in later steps. This migrator never deletes `emailit_options`; it backs the
 * original value up once, adds only missing keys, writes once, and can restore the backup.
 */
defined('ABSPATH') or die('No direct access permitted');

final class Weshareai_Migration {

    const STATE_OPTION = 'weshareai_migration_state';
    const BACKUP_OPTION = 'emailit_options_backup_pre15';
    const LOCK_OPTION = 'weshareai_migration_lock';
    const VERSION_OPTION = 'emailit_version';
    const LOCK_TTL = 60;
    const ROLLBACK_VERSION_MARKER = '14.0.1';

    /** @return array<string,mixed> */
    public static function state() {
        $state = get_option(self::STATE_OPTION, array());
        return is_array($state) ? $state : array();
    }

    /**
     * Cheap on every request: two autoloaded options. Runs the migration only when needed.
     *
     * @return array<string,mixed>
     */
    public static function maybe_run() {
        $state = self::state();
        $status = isset($state['status']) ? $state['status'] : '';
        if ($status === 'rolled_back') {
            return $state;
        }
        $installed = get_option(self::VERSION_OPTION, null);
        if ($status === 'completed' && $installed === EMAILIT_VERSION) {
            return $state;
        }
        if ($status === 'needs_attention' && isset($state['target']) && $state['target'] === EMAILIT_VERSION) {
            return $state;
        }
        return self::run(false);
    }

    /**
     * @param bool $force re-evaluate even when the state says completed (still non-destructive and idempotent)
     * @return array<string,mixed>
     */
    public static function run($force = false) {
        $target = EMAILIT_VERSION;

        if (!add_option(self::LOCK_OPTION, time(), '', 'no')) {
            $locked_at = (int) get_option(self::LOCK_OPTION, 0);
            if ($locked_at > time() - self::LOCK_TTL) {
                $state = self::state();
                $state['busy'] = true;
                return $state;
            }
            delete_option(self::LOCK_OPTION);
            if (!add_option(self::LOCK_OPTION, time(), '', 'no')) {
                $state = self::state();
                $state['busy'] = true;
                return $state;
            }
        }

        try {
            return self::run_locked($target, $force);
        } catch (Exception $e) {
            return self::write_state(array(
                'status' => 'failed',
                'target' => $target,
                'error' => substr($e->getMessage(), 0, 300),
                'at' => gmdate('c'),
            ));
        } finally {
            delete_option(self::LOCK_OPTION);
        }
    }

    /**
     * @param string $target
     * @param bool   $force
     * @return array<string,mixed>
     */
    private static function run_locked($target, $force) {
        $from = get_option(self::VERSION_OPTION, null);
        $from = (is_scalar($from) && (string) $from !== '') ? (string) $from : null;
        $raw = get_option(Weshareai_Settings::OPTION, null);
        $now = gmdate('c');

        if ($from !== null && version_compare($from, $target, '>')) {
            return self::write_state(array(
                'status' => 'newer_installed',
                'from' => $from,
                'target' => $target,
                'at' => $now,
            ));
        }

        if ($raw === null || $raw === false) {
            Weshareai_Settings::write_raw(Weshareai_Settings::defaults());
            update_option(self::VERSION_OPTION, $target);
            return self::write_state(array(
                'status' => 'completed',
                'mode' => 'fresh',
                'from' => $from,
                'to' => $target,
                'target' => $target,
                'backup' => false,
                'added_keys' => array_keys(Weshareai_Settings::defaults()),
                'at' => $now,
            ));
        }

        self::ensure_backup($raw, $from, $target);

        if (!is_array($raw)) {
            return self::write_state(array(
                'status' => 'needs_attention',
                'reason' => 'options_not_array',
                'from' => $from,
                'target' => $target,
                'backup' => true,
                'at' => $now,
            ));
        }

        $legacy_defaults = self::legacy_defaults($raw);
        $added = array();
        $new = $raw;

        if ($from !== null && version_compare($from, '9.0.0', '<')) {
            // Legacy 9.0.0 schema step (toolbar style conversion); the pre-upgrade backup makes it reversible.
            if (isset($new['circular']) && $new['circular'] === 'true') {
                unset($new['circular']);
                $new['toolbar_type'] = 'circular';
            } elseif (!isset($new['toolbar_type']) || $new['toolbar_type'] !== 'native') {
                $new['toolbar_type'] = 'square';
            }
        }
        foreach (Weshareai_Settings::defaults() as $key => $fresh_default) {
            if (!array_key_exists($key, $new)) {
                $new[$key] = array_key_exists($key, $legacy_defaults) ? $legacy_defaults[$key] : $fresh_default;
                $added[] = $key;
            }
        }
        foreach ($legacy_defaults as $key => $value) {
            if (!array_key_exists($key, $new)) {
                $new[$key] = $value;
                $added[] = $key;
            }
        }

        if ($new !== $raw) {
            Weshareai_Settings::write_raw($new);
        }
        update_option(self::VERSION_OPTION, $target);

        $mode = 'upgrade';
        if ($from === null) {
            $mode = 'upgrade_missing_version';
        } elseif (version_compare($from, '8.0', '<')) {
            $mode = 'upgrade_pre8_nondestructive';
        }

        return self::write_state(array(
            'status' => 'completed',
            'mode' => $mode,
            'from' => $from,
            'to' => $target,
            'target' => $target,
            'backup' => true,
            'added_keys' => $added,
            'at' => $now,
        ));
    }

    /**
     * Keys the legacy migration steps used to add, with the values it used, for sites that lack them.
     * Existing keys are never overwritten.
     *
     * @param array<string,mixed> $stored
     * @return array<string,mixed>
     */
    private static function legacy_defaults($stored) {
        $toolbar = isset($stored['toolbar_type']) ? (string) $stored['toolbar_type'] : '';
        return array(
            'toolbar_type' => 'large',
            'global_button' => 'last',
            'open_on' => 'onclick',
            'text_display' => 'Share',
            'default_buttons' => 'Facebook,Twitter,Send_via_Email,Pinterest,LinkedIn',
            'emailit_showonhome' => 'true',
            'emailit_showonpages' => 'true',
            'emailit_showonposts' => 'true',
            'emailit_showonexcerpts' => 'true',
            'emailit_showonarchives' => 'true',
            'emailit_showoncats' => 'true',
            'button_position' => 'both',
            'follow_services' => '{}',
            'floating_bar' => 'disabled',
            'after_share_dialog' => 'true',
            'thanks_message' => 'Follow us!',
            'mobile_bar' => 'true',
            'display_ads' => 'true',
            'emailit_branding' => 'true',
            'icon_size' => ($toolbar === 'small') ? '16 px' : '32 px',
            'floating_icon_size' => '32 px',
            'floating_type' => 'square',
            'floating_button_set' => 'floating_same',
            'emailit_showonsearch' => 'true',
            'mobile_position' => 'bottom',
            'headline_font-family' => 'Arial,Arial,Helvetica,sans-serif',
            'headline_font-size' => '26px',
            'headline_color' => '#000000',
            'notrack' => 'true',
            'intergrate_Custom' => '',
            'rounded' => '',
            'display_counter' => '',
            'hover_pinit' => '',
            'floating_rounded' => '',
            'popup' => '',
            'intergrade_css_selector' => '',
            'ad_url' => '',
        );
    }

    /**
     * Writes the pristine pre-upgrade value exactly once. An existing backup is never overwritten, so repeated
     * runs and rollback/re-migrate cycles keep the original.
     *
     * @param mixed       $raw
     * @param string|null $from
     * @param string      $target
     */
    private static function ensure_backup($raw, $from, $target) {
        if (get_option(self::BACKUP_OPTION, null) !== null) {
            return;
        }
        $added = add_option(self::BACKUP_OPTION, array(
            'created_at' => gmdate('c'),
            'from_version' => $from,
            'plugin_version' => $target,
            'options' => $raw,
        ), '', 'no');
        if (!$added && get_option(self::BACKUP_OPTION, null) === null) {
            throw new Exception('backup_failed');
        }
    }

    /**
     * Restore the pre-upgrade options. Automatic migration then stays paused until reactivation or an explicit run.
     *
     * @return array<string,mixed>|WP_Error
     */
    public static function rollback() {
        $backup = get_option(self::BACKUP_OPTION, null);
        if (!is_array($backup) || !array_key_exists('options', $backup)) {
            return new WP_Error('weshareai_no_backup', 'No pre-upgrade backup exists.');
        }
        Weshareai_Settings::write_raw($backup['options']);
        $from = isset($backup['from_version']) && is_string($backup['from_version']) ? $backup['from_version'] : self::ROLLBACK_VERSION_MARKER;
        update_option(self::VERSION_OPTION, $from);
        return self::write_state(array(
            'status' => 'rolled_back',
            'restored_version' => $from,
            'target' => EMAILIT_VERSION,
            'backup' => true,
            'at' => gmdate('c'),
        ));
    }

    public static function has_backup() {
        $backup = get_option(self::BACKUP_OPTION, null);
        return is_array($backup) && array_key_exists('options', $backup);
    }

    public static function on_activation() {
        $state = self::state();
        if (isset($state['status']) && $state['status'] === 'rolled_back') {
            delete_option(self::STATE_OPTION);
        }
        self::run(false);
    }

    /**
     * @param array<string,mixed> $state
     * @return array<string,mixed>
     */
    private static function write_state($state) {
        update_option(self::STATE_OPTION, $state, false);
        return $state;
    }
}
