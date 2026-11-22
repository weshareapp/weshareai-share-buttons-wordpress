<?php
/**
 * Native admin page (top-level "WeShareAI" menu) in separate sections, each with its own form or none:
 *   - Buttons, services, placements, after-share and local-statistics switch  (form "Save settings")
 *   - Local sharing statistics: local sharing-click statistics, read-only, 7/30-day filters (no form, no save)
 *   - Optional connection to the publisher's own Google Analytics 4           (form "Save GA4 connection")
 *   - WeShareAI Analytics information
 * Plus migration status / rollback forms. Forms are never nested; every handler checks capability and nonce.
 * No iframe, no external scripts or images, no bundled UI libraries; service icons are local data: URIs.
 */
defined('ABSPATH') or die('No direct access permitted');

final class Weshareai_Admin {

    const SLUG = 'emailit_admin_panel.php';
    const NEW_FIELD = 'weshareai_new';

    public static function register_hooks() {
        add_action('admin_init', array(__CLASS__, 'register_settings'));
        add_action('admin_menu', array(__CLASS__, 'add_menu'));
        add_action('admin_init', array(__CLASS__, 'redirect_legacy_route'), 1);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_action('admin_post_weshareai_rollback', array(__CLASS__, 'handle_rollback'));
        add_action('admin_post_weshareai_migrate', array(__CLASS__, 'handle_migrate'));
        add_action('admin_post_weshareai_save_settings', array(__CLASS__, 'handle_save_settings'));
        add_action('admin_post_weshareai_save_ga4', array(__CLASS__, 'handle_save_ga4'));
        add_filter('plugin_action_links_' . plugin_basename(EMAILIT_PLUGIN_FILE), array(__CLASS__, 'action_links'));
    }

    public static function register_settings() {
        // Keeps any other writer of the legacy option (e.g. a direct options.php post) behind the same sanitiser.
        register_setting('emailit_options', Weshareai_Settings::OPTION, array('sanitize_callback' => array('Weshareai_Settings', 'sanitize_form')));
    }

    public static function add_menu() {
        add_menu_page('WeShareAI', 'WeShareAI', 'manage_options', self::SLUG, array(__CLASS__, 'render_page'), 'dashicons-share', 58);
    }

    /** Earlier builds listed the page under Settings; old bookmarks and links keep working through a redirect. */
    public static function redirect_legacy_route() {
        global $pagenow;
        if ($pagenow !== 'options-general.php' || !isset($_GET['page']) || sanitize_text_field(wp_unslash($_GET['page'])) !== self::SLUG || !current_user_can('manage_options')) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        $args = array();
        foreach (array('weshareai_notice', 'weshareai_range') as $key) {
            if (isset($_GET[$key])) { // phpcs:ignore WordPress.Security.NonceVerification
                $args[$key] = sanitize_key(wp_unslash($_GET[$key])); // phpcs:ignore WordPress.Security.NonceVerification
            }
        }
        wp_safe_redirect(self::page_url($args));
        exit;
    }

    /** @param array<int,string> $links @return array<int,string> */
    public static function action_links($links) {
        array_unshift($links, '<a href="' . esc_url(self::page_url()) . '">' . esc_html__('Settings', 'e-mailit') . '</a>');
        return $links;
    }

    private static function page_url($args = array(), $anchor = '') {
        $url = add_query_arg($args, admin_url('admin.php?page=' . self::SLUG));
        return $anchor !== '' ? $url . '#' . $anchor : $url;
    }

    public static function enqueue($hook) {
        if ($hook !== 'toplevel_page_emailit_admin_panel') {
            return;
        }
        wp_enqueue_style('weshareai-admin-icons', plugins_url('assets/css/admin-icons.css', EMAILIT_PLUGIN_FILE), array(), EMAILIT_VERSION);
        wp_enqueue_style('weshareai-admin', plugins_url('assets/css/admin.css', EMAILIT_PLUGIN_FILE), array('weshareai-admin-icons'), EMAILIT_VERSION);
        wp_enqueue_script('weshareai-admin', plugins_url('assets/js/admin.js', EMAILIT_PLUGIN_FILE), array(), EMAILIT_VERSION, true);
    }

    // ------------------------------------------------------------------ handlers

    private static function guard($action) {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Not allowed.', 'e-mailit'), 403);
        }
        check_admin_referer($action);
    }

    public static function handle_rollback() {
        self::guard('weshareai_rollback');
        $result = Weshareai_Migration::rollback();
        $flag = is_wp_error($result) ? 'rollback_failed' : 'rolled_back';
        wp_safe_redirect(self::page_url(array('weshareai_notice' => $flag)));
        exit;
    }

    public static function handle_migrate() {
        self::guard('weshareai_migrate');
        delete_option(Weshareai_Migration::STATE_OPTION);
        Weshareai_Migration::run(true);
        wp_safe_redirect(self::page_url(array('weshareai_notice' => 'migrated')));
        exit;
    }

    /** Form 1: owns the legacy `emailit_options` fields it renders plus the after-share and counting sections of `weshareai_settings`. */
    public static function handle_save_settings() {
        self::guard('weshareai_save_settings');
        // phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the nonce is verified in guard(); the arrays are sanitized by Weshareai_Settings::sanitize_form()/sanitize_new() before use
        $legacy_in = (isset($_POST[Weshareai_Settings::OPTION]) && is_array($_POST[Weshareai_Settings::OPTION])) ? wp_unslash($_POST[Weshareai_Settings::OPTION]) : array();
        $new_in = (isset($_POST[self::NEW_FIELD]) && is_array($_POST[self::NEW_FIELD])) ? wp_unslash($_POST[self::NEW_FIELD]) : array();
        // phpcs:enable
        $new_in = array_intersect_key($new_in, array('after_share' => 1, 'measurement' => 1));

        $legacy = Weshareai_Settings::sanitize_form($legacy_in);
        $mode = isset($new_in['after_share']['mode']) ? (string) $new_in['after_share']['mode'] : '';
        if (in_array($mode, array('disabled', 'thanks', 'cta'), true)) {
            $legacy['after_share_dialog'] = $mode === 'disabled' ? '' : 'true';
        }
        Weshareai_Settings::write_raw($legacy);
        update_option(Weshareai_Settings::OPTION_NEW, Weshareai_Settings::sanitize_new($new_in));
        wp_safe_redirect(self::page_url(array('weshareai_notice' => 'settings_saved'), 'weshareai-section-buttons'));
        exit;
    }

    /** Form 3: owns only the `ga4` section of `weshareai_settings`. */
    public static function handle_save_ga4() {
        self::guard('weshareai_save_ga4');
        // phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the nonce is verified in guard(); the arrays are sanitized by Weshareai_Settings::sanitize_form()/sanitize_new() before use
        $in = (isset($_POST[self::NEW_FIELD]) && is_array($_POST[self::NEW_FIELD])) ? wp_unslash($_POST[self::NEW_FIELD]) : array();
        // phpcs:enable
        $ga4 = (isset($in['ga4']) && is_array($in['ga4'])) ? $in['ga4'] : array();
        update_option(Weshareai_Settings::OPTION_NEW, Weshareai_Settings::sanitize_new(array('ga4' => $ga4)));
        wp_safe_redirect(self::page_url(array('weshareai_notice' => 'ga4_saved'), 'weshareai-section-ga4'));
        exit;
    }

    private static function render_section_analytics() {
        ?>
        <p id="weshareai-analytics-info" class="description">Like most web tools, WeShareAI uses Google Analytics 4 to collect aggregated usage metrics and improve our services. We do not collect personally identifiable visitor data on your site, and we never sell data to third-party vendors. <a href="<?php echo esc_url('https://policies.google.com/privacy'); ?>" target="_blank" rel="noopener noreferrer">Google Privacy Policy</a>.</p>
        <?php
    }

    // ------------------------------------------------------------------ small form helpers

    private static function checkbox($name, $checked, $label) {
        echo '<label class="weshareai-check"><input type="hidden" name="' . esc_attr($name) . '" value="" />';
        echo '<input type="checkbox" name="' . esc_attr($name) . '" value="true"' . checked($checked, true, false) . ' /> ' . esc_html($label) . '</label>';
    }

    /** @param array<string,string> $choices */
    private static function select($name, $current, $choices, $extra = '') {
        echo '<select name="' . esc_attr($name) . '"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- $extra is a literal attribute string from this class
        foreach ($choices as $value => $label) {
            echo '<option value="' . esc_attr($value) . '"' . selected($current, $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
    }

    // ------------------------------------------------------------------ page

    public static function render_page() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'e-mailit'));
        }
        Weshareai_Measure::ensure_tables();
        $o = Weshareai_Settings::get();
        $new = Weshareai_Settings::new_settings();
        $state = Weshareai_Migration::state();
        $flag = static function ($key) use ($o) {
            return isset($o[$key]) && $o[$key] !== '' && $o[$key] !== '0';
        };
        $notice = isset($_GET['weshareai_notice']) ? sanitize_key(wp_unslash($_GET['weshareai_notice'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification
        $messages = array(
            'rolled_back' => 'Settings restored from the pre-upgrade backup. Automatic migration is paused until the plugin is reactivated or you run it again.',
            'rollback_failed' => 'Rollback failed: no pre-upgrade backup exists.',
            'migrated' => 'Migration executed again (non-destructive; existing settings were kept).',
            'settings_saved' => 'Settings saved: buttons, services, placements, after-share and local sharing statistics. Your GA4 connection was not changed. If you use a page cache or CDN, purge it now so visitors receive pages that match these settings.',
            'ga4_saved' => 'GA4 connection saved. Your button, after-share and statistics settings were not changed.',
        );
        $meas_state = Weshareai_Measure::state();
        $health = Weshareai_Measure::storage_health();
        $meas_label = array('disabled' => 'Off (nothing is counted)', 'denied' => 'Blocked by a site policy hook (nothing is counted)', 'active' => 'On (clicks are counted in this site\'s database)');
        ?>
        <div class="wrap weshareai-admin">
            <h1>WeShareAI</h1>
            <?php self::$scoped_notice = ''; ?>
            <?php if ($notice !== '' && isset($messages[$notice])) : ?>
                <?php
                $notice_html = '<div class="notice notice-success inline" data-weshareai-notice="' . esc_attr($notice) . '"><p>' . esc_html($messages[$notice]) . '</p></div>';
                if (in_array($notice, array('settings_saved', 'ga4_saved'), true)) {
                    self::$scoped_notice = $notice;
                    self::$scoped_notice_html = $notice_html;
                } else {
                    echo $notice_html; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above
                }
                ?>
            <?php endif; ?>

            <?php
            $upgraded = Weshareai_Migration::has_backup();
            $needs_attention = !empty($state['status']) && in_array($state['status'], array('failed', 'needs_attention'), true);
            ?>
            <div class="weshareai-summary" data-weshareai-summary="<?php echo $upgraded ? 'upgrade' : 'fresh'; ?>">
                <ul>
                    <li><strong>Local sharing statistics</strong> <?php echo esc_html(self::meas_summary($meas_state, $meas_label, $health)); ?></li>
                    <li><strong>Your Google Analytics 4</strong> <?php echo $new['ga4']['enabled'] ? 'On &mdash; share clicks are sent to your own property ' . esc_html($new['ga4']['measurement_id']) : 'Off (optional, nothing to set up)'; // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
                    <li><strong>Settings</strong> <?php echo $upgraded ? 'Your existing settings were kept when this version was installed. If you use a page cache or CDN, purge it so visitors receive this version.' : 'This is a fresh install, so the plugin defaults are shown. Save only when you want to change something.'; ?></li>
                </ul>
                <?php if ($needs_attention) : ?>
                    <p class="weshareai-warn">The settings upgrade needs attention. Open the technical details below.</p>
                <?php endif; ?>
            </div>

            <?php self::render_section_buttons($o, $new, $flag, $meas_state); ?>
            <?php self::render_section_statistics(); ?>
            <?php self::render_section_ga4($new); ?>
            <?php self::render_section_analytics(); ?>

            <details class="weshareai-technical" id="weshareai-technical"<?php echo $needs_attention ? ' open' : ''; ?>>
                <summary>Technical details, migration and rollback</summary>
                <table class="widefat striped weshareai-status">
                    <tbody>
                    <tr><th>Third-party loading</th><td>Standard buttons load nothing from other companies until a visitor clicks one (the click then opens that network or assistant). The &ldquo;Native&rdquo; style, &ldquo;Pin hover&rdquo; and share counters, if an earlier version saved them, load scripts from those networks.</td></tr>
                    <tr><th>Runtime</th><td>Bundled <code>assets/js/weshareai-runtime.js</code>, WordPress jQuery, <code>sha256 <?php echo esc_html(self::runtime_sha()); ?></code></td></tr>
                    <tr><th>Migration</th><td><?php echo esc_html(self::describe_state($state)); ?></td></tr>
                    <tr><th>Pre-upgrade backup</th><td><?php echo $upgraded ? 'present (option <code>emailit_options_backup_pre15</code>)' : 'none (fresh install)'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
                    </tbody>
                </table>
                <div class="weshareai-actions">
                    <?php if ($upgraded) : ?>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="weshareai-inline">
                            <input type="hidden" name="action" value="weshareai_rollback" />
                            <?php wp_nonce_field('weshareai_rollback'); ?>
                            <button type="submit" class="button" onclick="return confirm('Restore the settings saved before this upgrade?');">Roll back to pre-upgrade settings</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="weshareai-inline">
                        <input type="hidden" name="action" value="weshareai_migrate" />
                        <?php wp_nonce_field('weshareai_migrate'); ?>
                        <button type="submit" class="button">Run migration check again</button>
                    </form>
                </div>
            </details>
        </div>
        <?php
    }

    /** @param array<string,mixed> $o @param array<string,mixed> $new */
    private static function render_section_buttons($o, $new, $flag, $meas_state) {
        $field = Weshareai_Settings::OPTION;
        $nf = self::NEW_FIELD;
        $sizes = Weshareai_Settings::builder_data()['icon_sizes'];
        $size_choices = array();
        foreach ($sizes as $n) {
            $size_choices[$n . ' px'] = $n . ' px';
        }
        $styles = array('square' => 'Square', 'circular' => 'Circle', 'wide' => 'Wide');
        $style_names = $styles + array('native' => 'Native (original share buttons)', 'large' => 'Large (legacy)', 'small' => 'Small (legacy)');
        $toolbar = isset($o['toolbar_type']) ? (string) $o['toolbar_type'] : 'circular';
        $legacy_style = isset($styles[$toolbar]) ? '' : $toolbar;
        $legacy_name = '';
        $choices = $styles;
        if ($legacy_style !== '') {
            $legacy_token = trim((string) strtok($legacy_style, ' '));
            $legacy_name = isset($style_names[$legacy_token]) ? $style_names[$legacy_token] : 'an unrecognised style';
            $short = array('native' => 'Native', 'large' => 'Large', 'small' => 'Small');
            $choices = array($legacy_style => 'Current: ' . (isset($short[$legacy_token]) ? $short[$legacy_token] : 'unrecognised') . ' (legacy)') + $styles;
        }
        $mode = Weshareai_Settings::after_share_mode($o, $new);
        $cta = $new['after_share']['cta'];
        $limits = Weshareai_Renderer::floating_limits();
        $floating_on = isset($o['floating_bar']) && in_array($o['floating_bar'], array('left', 'right'), true);
        $first_style = trim((string) strtok($toolbar, ' '));
        ?>
        <section id="weshareai-section-buttons" class="weshareai-section">
            <h2>Buttons, placements and after-share</h2>
            <?php echo self::scoped_notice('settings_saved'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
            <p class="description">Everything in this section is saved together with <strong>Save settings</strong>. The local sharing statistics report and your GA4 connection are separate and are not changed by this form.</p>
            <div class="weshareai-restore">
                <button type="button" class="button" id="weshareai-restore-defaults" data-confirm="<?php echo esc_attr('Put the default button settings into this form? Nothing is saved until you click Save settings.'); ?>">Restore button defaults</button>
                <span class="description">Puts the plugin&rsquo;s default button appearance, services, placements and after-share setting into the form below. Nothing changes until you click <strong>Save settings</strong>. It does not touch your GA4 connection, the counting switch, reports, the pre-upgrade backup or any other setting.</span>
            </div>
            <div class="notice notice-warning inline weshareai-staged" id="weshareai-staged-notice" role="status" hidden><p><strong>Unsaved changes.</strong> The default button settings are in the form but are not saved yet. Click <strong>Save settings</strong> to apply them, or reload the page to keep your current settings.</p></div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="weshareai-form-buttons" data-defaults="<?php echo esc_attr((string) wp_json_encode(Weshareai_Settings::button_defaults(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>">
                <input type="hidden" name="action" value="weshareai_save_settings" />
                <?php wp_nonce_field('weshareai_save_settings'); ?>
                <table class="form-table" role="presentation">
                    <tr><th scope="row">Style and size</th><td>
                        <?php self::select($field . '[toolbar_type]', $toolbar, $choices, ' data-weshareai-style'); ?>
                        <?php self::select($field . '[icon_size]', Weshareai_Settings::icon_size_px(isset($o['icon_size']) ? $o['icon_size'] : '32') . ' px', $size_choices, ' data-weshareai-size'); ?>
                        <?php self::checkbox($field . '[rounded]', ($o['rounded'] ?? '') === 'true', 'Rounded corners'); ?>
                        <p class="description">These three choices apply to the buttons in your content, the floating bar and widgets. The mobile share bar has its own fixed layout.</p>
                        <?php if ($legacy_style !== '') : ?>
                            <p class="weshareai-legacy-style" data-weshareai-legacy="<?php echo esc_attr($legacy_style); ?>"><strong>Legacy style in use:</strong> <?php echo esc_html($legacy_name); ?>. It is no longer offered, but your site keeps using it and saving other settings does not change it. Choose Square, Circle or Wide to replace it.</p>
                        <?php endif; ?>
                        <p class="weshareai-warn" data-weshareai-note="large-size"<?php echo ($first_style === 'large') ? '' : ' hidden'; ?>>Large (legacy) draws its icons at least 29&nbsp;px wide, so sizes 16, 20 and 24&nbsp;px display at 29&nbsp;px, in your content and in the floating bar.</p>
                    </td></tr>
                    <tr><th scope="row">Services</th><td>
                        <?php self::render_service_picker($field . '[default_buttons]', isset($o['default_buttons']) ? $o['default_buttons'] : ''); ?>
                    </td></tr>
                    <tr><th scope="row">Global button</th><td>
                        <?php self::select($field . '[global_button]', isset($o['global_button']) ? $o['global_button'] : 'last', array('first' => 'First', 'last' => 'Last', 'disabled' => 'Hidden')); ?>
                        <p class="description">Opens the Universal Menu with every service. Its label stays as already saved.</p>
                    </td></tr>
                    <tr><th scope="row">Placement in content</th><td>
                        <?php self::select($field . '[button_position]', isset($o['button_position']) ? $o['button_position'] : 'bottom', array('top' => 'Above content', 'bottom' => 'Below content', 'both' => 'Above and below')); ?>
                        <p>
                        <?php
                        self::checkbox($field . '[emailit_showonposts]', $flag('emailit_showonposts'), 'Posts');
                        self::checkbox($field . '[emailit_showonpages]', $flag('emailit_showonpages'), 'Pages');
                        self::checkbox($field . '[emailit_showonhome]', $flag('emailit_showonhome'), 'Home');
                        self::checkbox($field . '[emailit_showonexcerpts]', $flag('emailit_showonexcerpts'), 'Excerpts');
                        self::checkbox($field . '[emailit_showonarchives]', $flag('emailit_showonarchives'), 'Archives');
                        self::checkbox($field . '[emailit_showoncats]', $flag('emailit_showoncats'), 'Categories');
                        self::checkbox($field . '[emailit_showonsearch]', $flag('emailit_showonsearch'), 'Search');
                        ?>
                        </p>
                        <p class="description">Manual placement: write <code>{e-mailit}</code> in a post, or add the &ldquo;WeShareAI Share&rdquo; widget. Tick &ldquo;Hide WeShareAI share buttons on this page&rdquo; in a post to exclude that post.</p>
                    </td></tr>
                    <tr><th scope="row">Floating bar</th><td>
                        <?php self::select($field . '[floating_bar]', isset($o['floating_bar']) ? $o['floating_bar'] : 'disabled', array('disabled' => 'Disabled', 'left' => 'Left', 'right' => 'Right')); ?>
                        <p class="description">The floating bar always uses the style, size and rounded corners chosen above. Separate floating appearance values saved by earlier versions are kept for rollback but are not used.</p>
                        <?php foreach ($limits as $style => $reason) : ?>
                            <p class="weshareai-warn" data-weshareai-note="floating-<?php echo esc_attr($style); ?>"<?php echo ($floating_on && $first_style === $style) ? '' : ' hidden'; ?>>The floating bar is not shown with the <?php echo esc_html($style_names[$style]); ?> style. <?php echo esc_html($reason); ?> Choose another style to show the floating bar.</p>
                        <?php endforeach; ?>
                        <?php foreach (Weshareai_Renderer::floating_differences() as $style => $diff) : ?>
                            <p class="description" data-weshareai-note="floating-diff-<?php echo esc_attr($style); ?>"<?php echo ($floating_on && $first_style === $style) ? '' : ' hidden'; ?>><?php echo esc_html($diff); ?></p>
                        <?php endforeach; ?>
                    </td></tr>
                    <tr><th scope="row">Mobile share bar</th><td>
                        <?php self::checkbox($field . '[mobile_bar]', $flag('mobile_bar'), 'Enable'); ?>
                        <?php self::select($field . '[mobile_position]', isset($o['mobile_position']) ? $o['mobile_position'] : 'bottom', array('top' => 'Top', 'bottom' => 'Bottom')); ?>
                    </td></tr>
                    <tr><th scope="row">After a share click</th><td>
                        <div class="weshareai-aftershare" id="weshareai-aftershare">
                            <input type="hidden" name="<?php echo esc_attr($nf); ?>[after_share][mode]" id="weshareai-as-mode" value="<?php echo esc_attr($mode); ?>" />
                            <label class="weshareai-as-enable"><input type="checkbox" id="weshareai-as-enable"<?php checked($mode !== 'disabled'); ?> /> <strong>Show a dialog after a share-button click</strong></label>
                            <p class="description">The dialog opens right after a visitor clicks a share button and the share window opens. It does not mean the share was completed.</p>
                            <div id="weshareai-as-options"<?php echo $mode === 'disabled' ? ' hidden' : ''; ?>>
                                <fieldset class="weshareai-as-kinds">
                                    <legend class="screen-reader-text">What the dialog shows</legend>
                                    <label><input type="radio" name="weshareai_as_kind" value="thanks"<?php checked($mode !== 'cta'); ?> /> <strong>Thank-you message</strong></label>
                                    <label><input type="radio" name="weshareai_as_kind" value="cta"<?php checked($mode === 'cta'); ?> /> <strong>Message with a button</strong></label>
                                </fieldset>
                                <div data-as-panel="thanks"<?php echo $mode === 'cta' ? ' hidden' : ''; ?>>
                                    <p class="description">Visitors see your thank-you text in a small dialog after they click a share button.</p>
                                    <p><label>Thank-you message<br /><input type="text" id="weshareai-as-thanks" name="<?php echo esc_attr($field); ?>[thanks_message]" value="<?php echo esc_attr(isset($o['thanks_message']) ? $o['thanks_message'] : ''); ?>" maxlength="500" class="regular-text" placeholder="Thank you for sharing!" /></label></p>
                                </div>
                                <div data-as-panel="cta"<?php echo $mode === 'cta' ? '' : ' hidden'; ?>>
                                    <p class="description">Visitors see your message and a button. The button opens your own page in a new tab, for example a newsletter, an offer or a related article. All three fields are required.</p>
                                    <p><label>Message<br /><input type="text" id="weshareai-as-message" data-as-field="message" name="<?php echo esc_attr($nf); ?>[after_share][cta][message]" value="<?php echo esc_attr($cta['message']); ?>" maxlength="160" class="regular-text" placeholder="Enjoyed this? Get more every week." /></label>
                                        <span class="weshareai-field-error" data-error-for="message" role="alert" hidden></span></p>
                                    <p><label>Button text<br /><input type="text" id="weshareai-as-label" data-as-field="label" name="<?php echo esc_attr($nf); ?>[after_share][cta][label]" value="<?php echo esc_attr($cta['label']); ?>" maxlength="40" class="regular-text" placeholder="Read more" /></label>
                                        <span class="weshareai-field-error" data-error-for="label" role="alert" hidden></span></p>
                                    <p><label>Button destination (https only)<br /><input type="url" id="weshareai-as-url" data-as-field="url" name="<?php echo esc_attr($nf); ?>[after_share][cta][url]" value="<?php echo esc_attr($cta['url']); ?>" maxlength="500" class="regular-text" placeholder="https://example.com/offer" /></label>
                                        <span class="weshareai-field-error" data-error-for="url" role="alert" hidden></span></p>
                                    <p class="description">The message and button text are plain text. The destination must be a full https address without a username or password; it opens in a new tab. No HTML or script can be entered.</p>
                                </div>
                                <div class="weshareai-as-preview" aria-live="polite">
                                    <strong>Preview</strong> <span class="description">(uses what is typed above; nothing is saved or sent)</span>
                                    <div class="weshareai-as-dialog" id="weshareai-as-dialog">
                                        <p class="weshareai-as-pv-message" data-pv="message"></p>
                                        <span class="button button-primary weshareai-as-pv-button" data-pv="button" aria-disabled="true" hidden></span>
                                        <p class="description" data-pv="note"></p>
                                    </div>
                                </div>
                                <?php if ($mode === 'cta' && ($cta['message'] === '' || $cta['label'] === '' || $cta['url'] === '')) : ?>
                                    <p class="weshareai-warn" data-weshareai-note="cta-incomplete">The saved message with a button is incomplete (it needs a message, button text and a valid https destination), so no dialog is shown after a share click until it is completed.</p>
                                <?php endif; ?>
                            </div>
                            <p class="weshareai-warn weshareai-as-summary" id="weshareai-as-summary" role="alert" hidden>Complete the highlighted fields, or choose Thank-you message, then save.</p>
                            <p class="weshareai-adnote"><strong>Advertising is separate.</strong> This plugin never loads an advertising or promotional frame. An advertising setting saved by an earlier version (currently <strong><?php echo $flag('display_ads') ? 'on' : 'off'; ?></strong>) is kept unchanged but not used. Showing advertising needs a supported publisher ad integration; WeShareAI does not create an ad account, supply ad inventory or guarantee income.</p>
                        </div>
                    </td></tr>
                    <tr><th scope="row">Local sharing statistics</th><td>
                        <?php self::checkbox($nf . '[measurement][enabled]', !empty($new['measurement']['enabled']), 'Count clicks on share buttons on this site'); ?>
                        <p class="description"><strong>Off by default.</strong> When on, each click on a share button sends a small count (post, destination, placement, a random one-time event id) to this site&rsquo;s own WordPress endpoint, stored as daily totals in this site&rsquo;s database. The plugin stores no visitor ID, IP address or text, and this local counting mechanism sends nothing to WeShareAI. Aggregated service metrics are handled separately as noted below. Your web server or other plugins may still log requests. A click is a button click, not a confirmed completed share. Currently: <strong><?php echo esc_html($meas_state === 'active' ? 'on' : ($meas_state === 'denied' ? 'on, but blocked by a site policy hook' : 'off')); ?></strong>.</p>
                        <p class="description" data-weshareai-consent-note><strong>Local counting does not check visitor consent.</strong> Switching counting on is your decision as the site publisher; it is not visitor consent and it is not a legal assessment. If your site needs visitor consent or another legal basis for this kind of counting, arrange that yourself, for example with your own consent tool and the <code>weshareai_measurement_allowed</code> filter.</p>
                        <p class="description" data-weshareai-disable-note>Switching counting off stops the site from accepting and storing new click events and keeps the totals already stored. Pages that are cached or already open in a browser may keep sending requests; the site rejects them. After you change this setting, purge your page cache and CDN so visitors receive pages that match.</p>
                    </td></tr>
                </table>
                <?php submit_button('Save settings', 'primary', 'submit', true, array('id' => 'weshareai-save-settings')); ?>
            </form>
            <div class="weshareai-help">
                <h3>Like this plugin?</h3>
                <p><a href="<?php echo esc_url('https://wordpress.org/support/plugin/e-mailit/reviews/#new-post'); ?>" target="_blank" rel="noopener noreferrer">Rate WeShareAI on WordPress.org</a>.</p>
                <h3>Need support?</h3>
                <p>See the <a href="<?php echo esc_url('https://wordpress.org/plugins/e-mailit/faq/'); ?>" target="_blank" rel="noopener noreferrer">FAQs</a>.</p>
            </div>
        </section>
        <?php
    }

    private static function render_section_statistics() {
        $range = (isset($_GET['weshareai_range']) && (int) $_GET['weshareai_range'] === 30) ? 30 : 7; // phpcs:ignore WordPress.Security.NonceVerification
        $r = Weshareai_Measure::report($range);
        $health = Weshareai_Measure::storage_health();
        $links = array();
        foreach (array(7, 30) as $d) {
            $links[] = '<a href="' . esc_url(self::page_url(array('weshareai_range' => $d), 'weshareai-section-stats')) . '" class="' . ($d === $range ? 'weshareai-range current' : 'weshareai-range') . '"' . ($d === $range ? ' aria-current="true"' : '') . '>Last ' . (int) $d . ' days</a>';
        }
        ?>
        <section id="weshareai-section-stats" class="weshareai-section">
            <h2>Local sharing statistics</h2>
            <p class="description"><strong>Local sharing-click statistics stored on this WordPress site.</strong> Read-only: nothing on this part of the page changes your settings. These are counts of clicks on share buttons. A click does not confirm that a share was completed, and the counts are not visitors, sessions or click-through rate. Days are in UTC. Counts are stored in this site&rsquo;s own database; nothing is sent to WeShareAI. This page shows this site&rsquo;s own local counts only, and counting is off until you switch it on.</p>
            <p class="description" data-weshareai-retention>Data kept: daily totals for <?php echo esc_html(Weshareai_Measure::RETAIN_DAYS); ?> days and one-time event ids for <?php echo esc_html(Weshareai_Measure::SEEN_RETAIN_DAYS); ?> days. They are removed by a daily cleanup that runs through WordPress scheduled tasks (WP-Cron); if scheduled tasks do not run on your site, older data stays longer. Switching counting off or deactivating the plugin keeps the data; deleting the plugin from the Plugins screen removes it. This version has no reset or export button.</p>
            <p class="weshareai-ranges"><?php echo implode(' | ', $links); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts ?></p>
            <?php
            if ($r['state'] === 'disabled') {
                echo '<div class="notice notice-info inline" data-weshareai-stats-state="disabled"><p><strong>Measurement is off.</strong> Nothing is being counted. Switch on &ldquo;Count clicks on share buttons&rdquo; in the Buttons section above to start. Counts recorded earlier, if any, are shown below.</p></div>';
            } elseif ($r['state'] === 'denied') {
                echo '<div class="notice notice-warning inline" data-weshareai-stats-state="denied"><p><strong>Counting is blocked by a site policy.</strong> The <code>weshareai_measurement_allowed</code> filter currently refuses it, so nothing is being counted. Counts recorded earlier, if any, are shown below.</p></div>';
            }
            if ($health['status'] === 'engine') {
                $names = array();
                foreach ($health['engines'] as $table => $engine) {
                    $names[] = $table . ' (' . $engine . ')';
                }
                echo '<div class="notice notice-error inline" data-weshareai-stats-state="storage-engine"><p><strong>Counting is not working: the collector is refusing events.</strong> '
                    . esc_html('The event tables use a storage engine that cannot keep event ids and counts consistent: ' . implode(', ', $names) . '. To avoid losing or double-counting clicks, the collector answers every counting request with an error (HTTP 503) and stores nothing, even if counting is switched on.')
                    . '</p><p><strong>Next step:</strong> ' . esc_html('ask your host or database administrator to convert these two tables to InnoDB after taking a backup (for example ALTER TABLE tablename ENGINE=InnoDB), then reload this page. This plugin never converts or changes tables by itself. No database credentials are needed for this and none are shown here.')
                    . '</p></div>';
            }
            if (!$r['tables']) {
                echo '<div class="notice notice-error inline" data-weshareai-stats-state="error"><p><strong>Collection problem.</strong> The statistics tables could not be created, so clicks cannot be stored. Check the database user&rsquo;s permission to create tables, then reload this page.</p></div></section>';
                return;
            }
            if ($r['error'] && !($health['status'] === 'engine' && $r['error']['last_code'] === 'engine')) {
                echo '<div class="notice notice-error inline" data-weshareai-stats-state="error"><p><strong>Collection error.</strong> ' . esc_html((int) $r['error']['count']) . ' storage error(s) recorded; the latest was &ldquo;' . esc_html($r['error']['last_code']) . '&rdquo; at ' . esc_html(gmdate('Y-m-d H:i', $r['error']['last_at'])) . ' UTC. Some clicks may be missing from these counts.</p></div>';
            }
            if ($r['total'] === 0 && $r['unattributed'] === 0) {
                if ($r['state'] === 'active') {
                    echo '<div class="notice notice-info inline" data-weshareai-stats-state="nodata"><p><strong>No data yet.</strong> Counting is on, but no share-button clicks have been recorded in this period.' . ($r['since'] !== '' ? ' Counting started ' . esc_html($r['since']) . '.' : '') . '</p></div>';
                }
                echo '</section>';
                return;
            }
            $max = 0;
            foreach ($r['trend'] as $row) {
                $max = max($max, $row['clicks']);
            }
            ?>
            <h3>Clicks on share buttons: <span class="weshareai-total" data-weshareai-total><?php echo esc_html($r['total']); ?></span> in the last <?php echo esc_html($range); ?> days</h3>
            <p class="description"><?php echo esc_html($r['from']); ?> to <?php echo esc_html($r['to']); ?>.
            <?php
            if ($r['previous'] === null) {
                echo esc_html($r['previous_note']);
            } else {
                $prev = (int) $r['previous'];
                echo 'Previous ' . esc_html($range) . ' days (' . esc_html($r['prev_from']) . ' to ' . esc_html($r['prev_to']) . '): ' . esc_html($prev) . '. ';
                if ($prev > 0) {
                    $delta = $r['total'] - $prev;
                    echo 'Change: ' . esc_html(($delta >= 0 ? '+' : '') . $delta) . ' (' . esc_html(($delta >= 0 ? '+' : '') . round($delta * 100 / $prev)) . '%).';
                } else {
                    echo 'No clicks were recorded in the previous period, so no percentage change is shown.';
                }
            }
            ?>
            </p>
            <table class="widefat striped weshareai-trend">
                <thead><tr><th>Day (UTC)</th><th>Clicks</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($r['trend'] as $row) : ?>
                    <tr<?php echo $row['measured'] ? '' : ' class="weshareai-unmeasured"'; ?>>
                        <td><?php echo esc_html($row['day']); ?></td>
                        <?php if ($row['measured']) : ?>
                            <td><?php echo esc_html($row['clicks']); ?></td>
                            <td><span class="weshareai-bar"><span style="width:<?php echo $max > 0 ? (int) round($row['clicks'] * 100 / $max) : 0; ?>%"></span></span></td>
                        <?php else : ?>
                            <td colspan="2"><em>not measured</em></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <h3>Top articles by share-button clicks</h3>
            <?php if (!$r['posts']) : ?>
                <p>No clicks on single posts or pages in this period.</p>
            <?php else : ?>
                <table class="widefat striped weshareai-posts"><thead><tr><th>Article</th><th>Clicks</th></tr></thead><tbody>
                <?php foreach ($r['posts'] as $row) : ?>
                    <?php $post = get_post($row['post_id']); ?>
                    <tr><td><?php echo $post ? '<a href="' . esc_url(get_permalink($post)) . '">' . esc_html(get_the_title($post)) . '</a>' : esc_html('(deleted post #' . $row['post_id'] . ')'); // phpcs:ignore WordPress.Security.EscapeOutput ?></td><td><?php echo esc_html($row['clicks']); ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            <?php endif; ?>
            <?php if ($r['unattributed'] > 0) : ?>
                <p class="description">Not attributed to a single article (home, archives, search): <?php echo esc_html($r['unattributed']); ?> click(s).</p>
            <?php endif; ?>

            <h3>Clicks by destination</h3>
            <?php
            $catalog = Weshareai_Settings::catalog();
            $groups = array('ai' => array('label' => 'AI assistants', 'rows' => array()), 'social' => array('label' => 'Social and other sharing', 'rows' => array()));
            foreach ($r['destinations'] as $dest => $n) {
                $groups[Weshareai_Settings::destination_group($dest)]['rows'][$dest] = $n;
            }
            foreach ($groups as $gkey => $g) :
                $sum = array_sum($g['rows']);
                ?>
                <h4 data-weshareai-group="<?php echo esc_attr($gkey); ?>"><?php echo esc_html($g['label']); ?>: <?php echo esc_html($sum); ?></h4>
                <?php if ($g['rows']) : ?>
                    <table class="widefat striped weshareai-dest"><tbody>
                    <?php foreach ($g['rows'] as $dest => $n) : ?>
                        <tr><td><span class="weshareai-ico weshareai-ico-<?php echo esc_attr($dest); ?>" aria-hidden="true"></span> <?php echo esc_html(isset($catalog[$dest]) ? $catalog[$dest][0] : str_replace('_', ' ', $dest)); ?></td><td><?php echo esc_html($n); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table>
                <?php else : ?>
                    <p class="description">None in this period.</p>
                <?php endif; ?>
            <?php endforeach; ?>

            <h3>Clicks by placement</h3>
            <table class="widefat striped weshareai-place"><tbody>
            <?php foreach (Weshareai_Measure::placements() as $pid => $plabel) : ?>
                <tr><td><?php echo esc_html($plabel); ?></td><td><?php echo esc_html(isset($r['placements'][$pid]) ? $r['placements'][$pid] : 0); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </section>
        <?php
    }

    /** @param array<string,mixed> $new */
    private static function render_section_ga4($new) {
        $nf = self::NEW_FIELD;
        ?>
        <section id="weshareai-section-ga4" class="weshareai-section">
            <h2>Optional: send share clicks to your own Google Analytics 4</h2>
            <?php echo self::scoped_notice('ga4_saved'); // phpcs:ignore WordPress.Security.EscapeOutput ?>
            <ul class="weshareai-points">
                <li>This sends share-button clicks to <strong>your own</strong> GA4 property, using the Measurement ID you enter.</li>
                <li>It is optional and <strong>off by default</strong>.</li>
                <li>It does <strong>not</strong> give WeShareAI access to your GA4 account or reports.</li>
                <li>This connection sends to your own GA4 property. WeShareAI service metrics are handled separately as noted below. No SIP collector is used.</li>
                <li>This publisher connection does not load Google Analytics: it sends a <code>weshare_share</code> event only if your site already provides <code>gtag()</code>. The WeShareAI-owned property is rejected in this publisher field.</li>
            </ul>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="weshareai-form-ga4">
                <input type="hidden" name="action" value="weshareai_save_ga4" />
                <?php wp_nonce_field('weshareai_save_ga4'); ?>
                <table class="form-table" role="presentation">
                    <tr><th scope="row">Send share events to my GA4</th><td>
                        <input type="hidden" name="<?php echo esc_attr($nf); ?>[ga4][enabled]" value="" />
                        <label><input type="checkbox" name="<?php echo esc_attr($nf); ?>[ga4][enabled]" value="1"<?php checked($new['ga4']['enabled']); ?> /> Enabled (OFF by default)</label><br />
                        <label>Measurement ID <input type="text" name="<?php echo esc_attr($nf); ?>[ga4][measurement_id]" value="<?php echo esc_attr($new['ga4']['measurement_id']); ?>" placeholder="G-XXXXXXXXXX" pattern="[Gg]-[A-Za-z0-9]{4,12}" class="regular-text" /></label>
                    </td></tr>
                </table>
                <?php submit_button('Save GA4 connection', 'primary', 'submit', true, array('id' => 'weshareai-save-ga4')); ?>
            </form>
        </section>
        <?php
    }
    /** @var string */
    private static $scoped_notice = '';
    /** @var string */
    private static $scoped_notice_html = '';

    private static function scoped_notice($key) {
        return self::$scoped_notice === $key ? self::$scoped_notice_html : '';
    }

    /** @param array<string,string> $labels @param array<string,mixed> $health */
    private static function meas_summary($state, $labels, $health) {
        if ($health['status'] === 'ok') {
            return $labels[$state];
        }
        $problem = $health['status'] === 'engine' ? 'the event tables cannot store counts safely, so events are refused' : 'the event tables are missing, so events cannot be stored';
        return $state === 'active' ? 'On, but not counting: ' . $problem . '. See Local sharing statistics below.' : $labels[$state] . '. Storage problem: ' . $problem . '. See Local sharing statistics below.';
    }

    private static function runtime_sha() {
        $file = plugin_dir_path(EMAILIT_PLUGIN_FILE) . 'assets/js/weshareai-runtime.js';
        $sha = is_readable($file) ? hash_file('sha256', $file) : 'missing';
        return substr((string) $sha, 0, 16) . '…';
    }

    /** @param array<string,mixed> $state */
    private static function describe_state($state) {
        if (!$state || empty($state['status'])) {
            return 'not run yet';
        }
        $parts = array((string) $state['status']);
        if (!empty($state['mode'])) {
            $parts[] = 'mode ' . $state['mode'];
        }
        if (array_key_exists('from', $state)) {
            $parts[] = 'from ' . ($state['from'] === null ? '(no version recorded)' : $state['from']);
        }
        if (!empty($state['to'])) {
            $parts[] = 'to ' . $state['to'];
        }
        if (!empty($state['added_keys']) && is_array($state['added_keys'])) {
            $parts[] = count($state['added_keys']) . ' missing key(s) added, no existing value changed';
        }
        if (!empty($state['at'])) {
            $parts[] = $state['at'];
        }
        return implode(' / ', $parts);
    }


    private static function render_service_picker($name, $current) {
        $catalog = Weshareai_Settings::catalog();
        $selected = Weshareai_Settings::parse_selection($current);
        $selected_ids = array();
        $meta = array();
        foreach ($selected as $row) {
            $selected_ids[] = $row['id'];
            $meta[$row['id']] = array(
                'name' => isset($catalog[$row['id']]) ? $catalog[$row['id']][0] : str_replace('_', ' ', $row['id']),
                'status' => $row['status'],
            );
        }
        $groups = array();
        foreach (Weshareai_Settings::selectable_catalog() as $id => $info) {
            $groups[$info[1]][$id] = $info[0];
            if (!isset($meta[$id])) {
                $meta[$id] = array('name' => $info[0], 'status' => 'ok');
            }
        }
        // AI first, then the rest in a stable order.
        $order = array('ai', 'social', 'messaging', 'email', 'professional', 'regional', 'utility');
        uksort($groups, static function ($a, $b) use ($order) {
            $ia = array_search($a, $order, true);
            $ib = array_search($b, $order, true);
            return ($ia === false ? 99 : $ia) - ($ib === false ? 99 : $ib);
        });
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        echo '<div class="weshareai-picker" data-target="' . esc_attr($name) . '" data-meta="' . esc_attr((string) wp_json_encode($meta, $flags)) . '">';
        echo '<input type="hidden" class="weshareai-picker-value" name="' . esc_attr($name) . '" value="' . esc_attr(implode(',', $selected_ids)) . '" />';
        echo '<p class="description">Selected services, in the order visitors see them:</p>';
        echo '<ol class="weshareai-picker-selected" aria-label="Selected services in order">';
        foreach ($selected as $row) {
            if ($row['status'] === 'generic_ai') {
                continue; // placeholder with no destination: kept in the stored value for rollback, never shown or rendered here
            }
            echo self::picker_item($row['id'], $meta[$row['id']]['name'], $row['status']); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in picker_item()
        }
        echo '</ol>';
        echo '<details><summary>Choose services</summary>';
        foreach ($groups as $group => $items) {
            echo '<fieldset><legend>' . esc_html(Weshareai_Settings::category_label($group)) . '</legend>';
            foreach ($items as $id => $label) {
                echo '<label class="weshareai-svc"><input type="checkbox" value="' . esc_attr($id) . '"' . checked(in_array($id, $selected_ids, true), true, false) . ' /> <span class="weshareai-ico weshareai-ico-' . esc_attr($id) . '" aria-hidden="true"></span> <span class="weshareai-name">' . esc_html($label) . '</span></label>';
            }
            echo '</fieldset>';
        }
        echo '</details></div>';
    }

    /** Server-rendered selected-service row (admin.js re-renders the same structure when the order changes). */
    private static function picker_item($id, $name, $status) {
        $icon_class = $status === 'unsupported' ? 'weshareai-ico weshareai-ico-none' : 'weshareai-ico weshareai-ico-' . $id;
        $flag = '';
        if ($status === 'unsupported') {
            $flag = ' <span class="weshareai-flag">Not supported by this version &mdash; kept until you remove it</span>';
        }
        return '<li data-id="' . esc_attr($id) . '" data-status="' . esc_attr($status) . '"><span class="' . esc_attr($icon_class) . '" aria-hidden="true"></span> <span class="weshareai-name">' . esc_html($name) . '</span>' . $flag . '</li>';
    }
}
