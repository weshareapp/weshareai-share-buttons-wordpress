<?php
defined('ABSPATH') or die('No direct access permitted');

class emailit_post_metabox {

    function admin_init() {
        $screens = apply_filters('emailit_post_metabox_screens', array('post', 'page'));
        foreach ($screens as $screen) {
            add_meta_box('emailit', 'WeShareAI', array($this, 'post_metabox'), $screen, 'side', 'default');
        }
        add_action('save_post', array($this, 'save_post'));
        add_filter('default_hidden_meta_boxes', array($this, 'default_hidden_meta_boxes'));
    }

    function default_hidden_meta_boxes($hidden) {
        $hidden[] = 'emailit';
        return $hidden;
    }

    function post_metabox($post = null) {
        $post_id = ($post instanceof WP_Post) ? $post->ID : (int) get_the_ID();
        $checked = ($post_id && get_post_meta($post_id, 'emailit_exclude', true) === 'true') ? ' checked="checked"' : '';
        wp_nonce_field('emailit_postmetabox_nonce', 'emailit_postmetabox_nonce');
        echo '<label for="emailit_show_option">' . esc_html__('Hide WeShareAI share buttons on this page:', 'e-mailit') . '</label> ';
        echo '<input type="checkbox" id="emailit_show_option" name="emailit_show_option" value="1"' . $checked . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
    }

    function save_post($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!isset($_POST['emailit_postmetabox_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['emailit_postmetabox_nonce'])), 'emailit_postmetabox_nonce')) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        if (isset($_POST['emailit_show_option'])) {
            update_post_meta($post_id, 'emailit_exclude', 'true');
        } else {
            delete_post_meta($post_id, 'emailit_exclude');
        }
    }
}

$emailit_post_metabox = new emailit_post_metabox;
add_action('admin_init', array($emailit_post_metabox, 'admin_init'));
