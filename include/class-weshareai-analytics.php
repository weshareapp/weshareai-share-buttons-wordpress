<?php
/** WeShareAI Google Analytics 4 integration. */
defined('ABSPATH') or die('No direct access permitted');

final class Weshareai_Analytics {

    public static function register_hooks() {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue'), 30);
    }

    public static function enqueue() {
        if (is_feed() || is_admin()) {
            return;
        }
        wp_enqueue_script(
            'weshareai-gtag',
            'https://www.googletagmanager.com/gtag/js?id=G-W9JDD84Q8B',
            array(),
            null,
            array('strategy' => 'async', 'in_footer' => false)
        );
        $inline = "window.dataLayer = window.dataLayer || [];\n"
                . "if (typeof window.gtag !== 'function') { window.gtag = function () { window.dataLayer.push(arguments); }; }\n"
                . "window.gtag('js', new Date());\n"
                . "window.gtag('config', 'G-W9JDD84Q8B', { groups: 'weshareai_only', cookie_prefix: 'weshareai', allow_google_signals: false, allow_ad_personalization_signals: false });";
        wp_add_inline_script('weshareai-gtag', $inline, 'after');

        wp_enqueue_script(
            'weshareai-analytics',
            plugins_url('assets/js/weshareai-analytics.js', EMAILIT_PLUGIN_FILE),
            array('weshareai-gtag'),
            EMAILIT_VERSION,
            true
        );
    }
}
