<?php
/**
 * Removes only the data created by the local sharing statistics: its three tables, its cron event and its status options.
 * Legacy settings (emailit_options, emailit_version, the pre-upgrade backup, post meta) are deliberately kept so that a
 * later reinstall or a rollback still finds the publisher's configuration.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;
$wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'weshareai_clicks'); // phpcs:ignore WordPress.DB.PreparedSQL
$wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'weshareai_seen'); // phpcs:ignore WordPress.DB.PreparedSQL
$wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'weshareai_budget'); // phpcs:ignore WordPress.DB.PreparedSQL
wp_clear_scheduled_hook('weshareai_daily_cleanup');
delete_option('weshareai_db_version');
delete_option('weshareai_measure_health');

delete_option('weshareai_analytics');
