<?php
/**
 * Front-end renderer: legacy-compatible markup (`e-mailit_toolbox`, `e-mailit_btn_<ID>`), the `{e-mailit}` token,
 * excerpt/archive/search placement, floating bar, widget output, per-post exclusion, and the bundled runtime.
 *
 * All option values are validated here before they reach HTML or JavaScript; JSON is encoded with the HEX flags
 * so no stored value can close a script tag.
 */
defined('ABSPATH') or die('No direct access permitted');

final class Weshareai_Renderer {

    const TOKEN = '{e-mailit}';
    const HANDLE = 'weshareai-runtime';

    /** @var bool */
    private static $needs_runtime = false;

    public static function register_hooks() {
        add_action('wp_enqueue_scripts', array(__CLASS__, 'enqueue_runtime'));
        add_action('wp_head', array(__CLASS__, 'print_config'), 1);
        add_filter('get_the_excerpt', array(__CLASS__, 'filter_excerpt'), 11);
        add_action('init', array(__CLASS__, 'init_content_filter'));
        add_action('wp_footer', array(__CLASS__, 'print_floating_bar'));
    }

    public static function init_content_filter() {
        $options = Weshareai_Settings::get();
        $type = isset($options['plugin_type']) ? $options['plugin_type'] : 'content';
        if ($type === 'content') {
            add_filter('the_content', array(__CLASS__, 'filter_content'));
        }
    }

    /** Runtime is bundled, versioned, depends on WordPress' own jQuery and loads in the footer. */
    public static function enqueue_runtime() {
        if (is_feed()) {
            return;
        }
        wp_enqueue_style(self::HANDLE, plugins_url('assets/css/weshareai-runtime.css', EMAILIT_PLUGIN_FILE), array(), EMAILIT_VERSION);
        wp_register_script(self::HANDLE, plugins_url('assets/js/weshareai-runtime.js', EMAILIT_PLUGIN_FILE), array('jquery'), EMAILIT_VERSION, true);
        wp_enqueue_script(self::HANDLE);
    }

    /**
     * @param array<string,mixed>|null $options
     * @return array<string,mixed> the object assigned to `e_mailit_config` (legacy shape consumed by the runtime)
     */
    public static function build_config($options = null) {
        $o = $options === null ? Weshareai_Settings::get() : $options;
        $get = static function ($key) use ($o) {
            return isset($o[$key]) ? $o[$key] : '';
        };
        $bool = static function ($key) use ($get) {
            return $get($key) !== '' && $get($key) !== false && $get($key) !== null && $get($key) !== '0' && $get($key) !== 0;
        };

        $config = array();
        $config['display_counter'] = $bool('display_counter');

        $twitter = Weshareai_Settings::text($get('TwitterID'), 60);
        if ($twitter !== '') {
            $config['TwitterID'] = $twitter;
        }
        $fb = preg_replace('/\D/', '', (string) $get('FB_appId'));
        if ($fb !== '') {
            $config['FB_appId'] = $fb;
        }

        $config['follow_services'] = (object) self::follow_services($get('follow_services'));

        $thanks = Weshareai_Settings::text($get('thanks_message'), 500);
        if ($thanks !== '') {
            $config['thanks_message'] = $thanks;
        }
        foreach (array('global_back_color', 'mobile_back_color', 'global_text_color') as $key) {
            $color = Weshareai_Settings::hex_color($get($key));
            if ($color !== '') {
                $config[$key] = $color;
            }
        }

        $text = Weshareai_Settings::text($get('text_display'), 40);
        if ($text !== '' && $text !== 'Share') {
            $config['text_display'] = $text;
        }

        $config['mobile_bar'] = $bool('mobile_bar');
        if ($get('mobile_position') === 'top') {
            $config['mobile_position'] = 'top';
        }
        $new_settings = Weshareai_Settings::new_settings();
        $mode = Weshareai_Settings::after_share_mode($o, $new_settings);
        $cta = $new_settings['after_share']['cta'];
        $cta_ready = $cta['message'] !== '' && $cta['label'] !== '' && $cta['url'] !== '';
        $config['after_share_dialog'] = $mode === 'thanks' || ($mode === 'cta' && $cta_ready);
        if ($mode === 'cta' && $cta_ready) {
            $config['cta'] = array('message' => $cta['message'], 'label' => $cta['label'], 'url' => $cta['url']);
            $config['thanks_message'] = '';
        }
        $config['display_ads'] = $bool('display_ads');
        $config['hover_pinit'] = $bool('hover_pinit');
        if ($bool('popup')) {
            $config['popup'] = true;
        }
        $ad_url = (string) $get('ad_url');
        if (strpos($ad_url, '//') === 0) {
            $ad_url = 'https:' . $ad_url;
        }
        if (Weshareai_Settings::https_url($ad_url) !== '') {
            $config['ad_url'] = $get('ad_url');
        }

        if (in_array($get('open_on'), array('onclick', 'onhover'), true)) {
            $config['open_on'] = $get('open_on');
        }
        $auto = $get('auto_popup');
        if (is_numeric($auto) && (float) $auto > 0 && (float) $auto <= 600) {
            $config['auto_popup'] = (int) round((float) $auto * 1000);
        }
        $logo = Weshareai_Settings::https_url($get('logo'));
        if ($logo !== '') {
            $config['logo'] = $logo;
        }
        $config['emailit_branding'] = $bool('emailit_branding');
        $config['notrack'] = $bool('notrack');

        $headline = array();
        $headline_content = Weshareai_Settings::text($get('headline_content'), 200);
        if ($headline_content !== '') {
            $headline['content'] = $headline_content;
            $family = preg_replace('/[^A-Za-z0-9 ,\'"-]/', '', (string) $get('headline_font-family'));
            $headline['font-family'] = $family;
            $size = (string) $get('headline_font-size');
            $headline['font-size'] = preg_match('/^\d{1,3}(px|em|rem|%)$/', $size) ? $size : '26px';
            $color = Weshareai_Settings::hex_color($get('headline_color'));
            $headline['color'] = $color !== '' ? $color : '#000000';
        }
        $config['headline'] = (object) $headline;

        $mobile = self::mobile_services_value($o);
        if ($mobile !== null) {
            $config['mobileServices'] = $mobile;
        }

        return $config;
    }

    /**
     * @param array<string,mixed> $o
     * @return string|null
     */
    private static function mobile_services_value($o) {
        $set = isset($o['mob_button_set']) ? $o['mob_button_set'] : '';
        if ($set === 'mob_same') {
            $services = Weshareai_Settings::service_list(isset($o['default_buttons']) ? $o['default_buttons'] : '');
            $global = isset($o['global_button']) ? $o['global_button'] : '';
            if ($global === 'last') {
                $services[] = 'EMAILiT';
            } elseif ($global === 'first') {
                array_unshift($services, 'EMAILiT');
            }
            return implode(',', array_values(array_unique($services)));
        }
        if ($set === 'mob_custom') {
            return implode(',', Weshareai_Settings::mobile_services(isset($o['mobile_services']) ? $o['mobile_services'] : ''));
        }
        return null;
    }

    /**
     * @param mixed $stored JSON object string as stored by the legacy admin
     * @return array<string,string>
     */
    private static function follow_services($stored) {
        if (is_array($stored)) {
            $decoded = $stored;
        } else {
            $decoded = json_decode(is_string($stored) && $stored !== '' ? $stored : '{}', true);
        }
        $out = array();
        if (!is_array($decoded)) {
            return $out;
        }
        foreach ($decoded as $service => $handle) {
            if (is_string($service) && preg_match('/^[A-Za-z0-9_]{1,40}$/', $service) && (is_string($handle) || is_numeric($handle))) {
                $clean = Weshareai_Settings::text((string) $handle, 200);
                if ($clean !== '') {
                    $out[$service] = $clean;
                }
            }
        }
        return $out;
    }

    /** Inline config. Never contains a measurement ID unless publisher GA4 is explicitly enabled. */
    public static function print_config() {
        if (is_feed()) {
            return;
        }
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES;
        $json = wp_json_encode(self::build_config(), $flags);
        if (!is_string($json)) {
            $json = '{}';
        }
        $out = 'window.e_mailit_config = ' . $json . ';';

        $new = Weshareai_Settings::new_settings();
        if ($new['ga4']['enabled']) {
            $ga = wp_json_encode(array('ga4' => array('enabled' => true, 'id' => $new['ga4']['measurement_id'])), $flags);
            if (is_string($ga)) {
                $out .= 'window.weshareai_runtime_config = ' . $ga . ';';
            }
        }
        echo "<script type='text/javascript' id='weshareai-config'>" . $out . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
    }

    /** Is the current singular post excluded with the "Remove E-MAILiT" box? */
    public static function is_excluded($post_id = 0) {
        $post_id = $post_id ? (int) $post_id : (int) get_the_ID();
        if ($post_id <= 0) {
            return false;
        }
        return get_post_meta($post_id, 'emailit_exclude', true) === 'true';
    }

    /**
     * @param array<string,mixed> $o
     * @return string
     */
    public static function create_button($o, $url = null, $title = null, $post_id = 0) {
        $toolbar = isset($o['toolbar_type']) ? (string) $o['toolbar_type'] : 'large';
        $tokens = array();
        foreach (preg_split('/\s+/', trim($toolbar)) as $token) {
            $token = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $token);
            if ($token !== '') {
                $tokens[] = $token;
            }
        }
        $style = $tokens ? implode(' ', $tokens) : 'large';

        $attrs = '';
        if ($url !== null && $url !== '') {
            $attrs .= " data-emailit-url='" . esc_url($url) . "'";
        }
        if ($title !== null && $title !== '') {
            $attrs .= " data-emailit-title='" . esc_attr(wp_strip_all_tags((string) $title)) . "'";
        }

        if ((int) $post_id > 0 && class_exists('Weshareai_Measure') && Weshareai_Measure::is_active()) {
            $attrs .= " data-weshareai-post='" . (int) $post_id . "'";
        }

        $back = Weshareai_Settings::hex_color(isset($o['back_color']) ? $o['back_color'] : '');
        $text = Weshareai_Settings::hex_color(isset($o['text_color']) ? $o['text_color'] : '');
        if ($back !== '') {
            $style .= ' no_bgr';
            $attrs .= " data-back-color='" . esc_attr($back) . "'";
        }
        if ($text !== '') {
            $attrs .= " data-text-color='" . esc_attr($text) . "'";
        }

        $first_token = isset($tokens[0]) ? $tokens[0] : 'large';
        if ($first_token !== 'native') {
            $size = isset($o['icon_size']) ? Weshareai_Settings::icon_size_px($o['icon_size']) : 32;
            $style .= ' size' . $size;
            if (isset($o['rounded']) && $o['rounded'] === 'true') {
                $style .= ' rounded';
            }
        }

        $html = '<div class="e-mailit_toolbox ' . esc_attr($style) . ' "' . $attrs . '>' . PHP_EOL;
        $global = isset($o['global_button']) ? $o['global_button'] : '';
        if ($global === 'first') {
            $html .= '<div class="e-mailit_btn_EMAILiT"></div>' . PHP_EOL;
        }
        foreach (Weshareai_Settings::service_list(isset($o['default_buttons']) ? $o['default_buttons'] : '') as $id) {
            $html .= '<div class="e-mailit_btn_' . esc_attr($id) . '"></div>' . PHP_EOL;
        }
        if ($global === 'last') {
            $html .= '<div class="e-mailit_btn_EMAILiT"></div>';
        }
        $html .= '</div>' . PHP_EOL;
        return $html;
    }

    private static function display_allowed($o) {
        $flag = static function ($key) use ($o) {
            return isset($o[$key]) && $o[$key] !== '' && $o[$key] !== false && $o[$key] !== '0';
        };
        if (is_home() || is_front_page()) {
            return $flag('emailit_showonhome');
        }
        if (is_archive() && !is_category()) {
            return $flag('emailit_showonarchives');
        }
        if (is_category()) {
            return $flag('emailit_showoncats');
        }
        if (is_search()) {
            return $flag('emailit_showonsearch');
        }
        if (is_page()) {
            return $flag('emailit_showonpages');
        }
        if (is_single()) {
            return $flag('emailit_showonposts');
        }
        return false;
    }

    public static function filter_content($content) {
        if (is_feed()) {
            return str_replace(self::TOKEN, '', $content);
        }
        $o = Weshareai_Settings::get();
        $post_id = (int) get_the_ID();

        if (self::is_excluded($post_id)) {
            return str_replace(self::TOKEN, '', $content);
        }

        $button = self::create_button($o, $post_id ? get_permalink($post_id) : null, $post_id ? get_the_title($post_id) : null, $post_id);
        $content = str_replace(self::TOKEN, $button, $content);

        if (!self::display_allowed($o)) {
            return $content;
        }
        $position = isset($o['button_position']) ? $o['button_position'] : '';
        if ($position === 'top' || $position === 'both') {
            $content = '<div class="e-mailit_top_toolbox">' . $button . '</div>' . $content;
        }
        if ($position === 'bottom' || $position === 'both') {
            $content = $content . '<div class="e-mailit_bottom_toolbox">' . $button . '</div>';
        }
        return $content;
    }

    public static function filter_excerpt($excerpt) {
        $o = Weshareai_Settings::get();
        if (!empty($o['emailit_showonexcerpts']) && !is_feed()) {
            return self::filter_content($excerpt);
        }
        return $excerpt;
    }

    /**
     * Floating-bar options. The bar uses the SAME style, icon size, rounded corners and colours as the main buttons
     * (the stored `toolbar_type`, `icon_size`, `rounded`, `back_color`, `text_color`). The legacy, separately stored
     * `floating_type`, `floating_icon_size`, `floating_rounded` and `floating_*_color` values are kept in the database
     * (rollback) but are not used for rendering. Only the position (left/right) and an optional custom service list
     * (`floating_button_set` = `floating_custom`) remain floating-specific.
     *
     * @param array<string,mixed> $o
     * @return array<string,mixed>|null null when the bar is off or the selected style cannot be shown as a floating bar
     */
    public static function floating_options($o) {
        $bar = isset($o['floating_bar']) ? $o['floating_bar'] : 'disabled';
        if (!in_array($bar, array('left', 'right'), true)) {
            return null;
        }
        $support = self::floating_support(isset($o['toolbar_type']) ? (string) $o['toolbar_type'] : 'large');
        if (!$support['supported']) {
            return null;
        }
        $o['toolbar_type'] = $support['style'] . ' ' . $bar;
        if (isset($o['floating_button_set']) && $o['floating_button_set'] === 'floating_custom') {
            $o['global_button'] = 'disabled';
            $o['default_buttons'] = isset($o['floating_services']) ? $o['floating_services'] : '';
        }
        return $o;
    }

    /**
     * Which main-button styles can be rendered as a floating bar. Styles are never silently replaced by another style.
     *
     * @return array{supported:bool,style:string,reason:string}
     */
    public static function floating_support($toolbar_type) {
        $tokens = preg_split('/\s+/', trim((string) $toolbar_type));
        $style = $tokens && $tokens[0] !== '' ? preg_replace('/[^A-Za-z0-9_-]/', '', $tokens[0]) : 'large';
        $limits = self::floating_limits();
        if (isset($limits[$style])) {
            return array('supported' => false, 'style' => $style, 'reason' => $limits[$style]);
        }
        return array('supported' => true, 'style' => $style, 'reason' => '');
    }

    /** @return array<string,string> style => precise reason it is not offered as a floating bar */
    public static function floating_limits() {
        return array(
            'native' => 'Native (original share buttons) loads each network\'s own script and draws its own widget; it has no fixed icon size and cannot be laid out as a vertical floating bar.',
        );
    }

    /** Supported styles whose floating rendering is not pixel-identical to the inline one, stated precisely. */
    public static function floating_differences() {
        return array(
            'wide' => 'Floating wide buttons are 3 px shorter than the same buttons in your content, because the bundled stylesheet adds 3 px of vertical padding only to inline wide buttons. Width, colours, labels and rounded corners match.',
        );
    }

    public static function print_floating_bar() {
        if (is_feed()) {
            return;
        }
        if ((is_page() || is_single()) && self::is_excluded((int) get_queried_object_id())) {
            return;
        }
        $o = self::floating_options(Weshareai_Settings::get());
        if ($o === null) {
            return;
        }
        echo self::create_button($o); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in create_button()
    }

    /** Sidebar widget output with the stored options and the widget's own style. */
    public static function widget_html($toolbar_type) {
        $o = Weshareai_Settings::get();
        $allowed = array('square', 'wide', 'circular', 'native', 'large', 'small');
        if (in_array($toolbar_type, $allowed, true)) {
            $o['toolbar_type'] = $toolbar_type;
        }
        return self::create_button($o);
    }
}
