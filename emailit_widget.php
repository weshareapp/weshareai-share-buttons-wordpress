<?php
/*
 * Plugin Name: WeShareAI
 * Plugin URI: https://www.weshareapp.io
 * Description: Share buttons for social networks and AI assistants, with optional local sharing statistics and an optional connection to your own Google Analytics 4. [<a href="admin.php?page=emailit_admin_panel.php">Settings</a>]
 * Author: WeShareAI
 * Text Domain: e-mailit
 * Version: 15.0.0
 * Requires at least: 5.5
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author URI: https://www.weshareapp.io
 *
 * Copyright (C) 2026 WeShareAI - https://www.weshareapp.io
 * GNU General Public License, version 2 or later.
 * The licence text is in the file LICENSE in this folder.
 *
 * The plugin folder and this file name are intentionally unchanged (e-mailit/emailit_widget.php) so that this
 * version upgrades a legacy installation in place. Option and meta names are unchanged: emailit_options,
 * emailit_version, emailit_exclude, emailit_ignore_notice. Shortcode token: {e-mailit}. Widget: EmailitSidebarWidget.
 */
defined('ABSPATH') or die('No direct access permitted');

define('EMAILIT_VERSION', '15.0.0');
define('EMAILIT_PLUGIN_FILE', __FILE__);

require_once plugin_dir_path(__FILE__) . 'include/class-weshareai-settings.php';
require_once plugin_dir_path(__FILE__) . 'include/class-weshareai-migration.php';
require_once plugin_dir_path(__FILE__) . 'include/class-weshareai-renderer.php';
require_once plugin_dir_path(__FILE__) . 'include/class-weshareai-measure.php';
require_once plugin_dir_path(__FILE__) . 'include/class-weshareai-admin.php';
require_once plugin_dir_path(__FILE__) . 'include/class-weshareai-analytics.php';

register_activation_hook(__FILE__, array('Weshareai_Migration', 'on_activation'));
register_activation_hook(__FILE__, array('Weshareai_Measure', 'install'));
register_deactivation_hook(__FILE__, array('Weshareai_Measure', 'unschedule_cleanup'));
add_action('plugins_loaded', array('Weshareai_Migration', 'maybe_run'), 5);
add_action('widgets_init', 'emailit_widget_init');

Weshareai_Renderer::register_hooks();
Weshareai_Measure::register_hooks();
Weshareai_Admin::register_hooks();
Weshareai_Analytics::register_hooks();

function emailit_widget_init() {
    require_once plugin_dir_path(__FILE__) . 'emailit_sidebar_widget.php';
    register_widget('EmailitSidebarWidget');
}

/** Legacy API kept for themes/snippets that called it directly. */
function emailit_createButton($emailit_options, $url = null, $title = null) {
    return Weshareai_Renderer::create_button(is_array($emailit_options) ? $emailit_options : Weshareai_Settings::get(), $url, $title);
}

/** Legacy API kept for themes/snippets that called it directly. */
function emailit_display_button($content) {
    return Weshareai_Renderer::filter_content($content);
}

require_once plugin_dir_path(__FILE__) . 'emailit_post_metabox.php';
