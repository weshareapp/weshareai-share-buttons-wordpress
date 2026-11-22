<?php
defined('ABSPATH') or die('No direct access permitted');

class EmailitSidebarWidget extends WP_Widget {

    const STYLES = array('square', 'wide', 'circular', 'native');

    function __construct() {
        $widget_ops = array('classname' => 'EmailitWidget', 'description' => __("Share buttons for your sidebar: social networks and AI assistants.", 'e-mailit'));
        parent::__construct('EmailitWidget', __('WeShareAI Share', 'e-mailit'), $widget_ops);
    }

    function form($instance) {
        $instance = wp_parse_args((array) $instance, array('title' => __('Share', 'e-mailit'), 'toolbar_type' => 'large', 'button_id' => ''));
        $title = (string) $instance['title'];
        $toolbar_type = (string) $instance['toolbar_type'];
        $labels = array('square' => __('Square', 'e-mailit'), 'wide' => __('Wide', 'e-mailit'), 'circular' => __('Circle', 'e-mailit'), 'native' => __('Native (original 3rd party share buttons)', 'e-mailit'));
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php esc_html_e('Title', 'e-mailit'); ?>:
                <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>" />
            </label>
        </p>
        <p>
            <label class="label"><?php esc_html_e('STYLE', 'e-mailit'); ?></label>
        </p>
        <ul class="radio">
            <?php foreach (self::STYLES as $style) : ?>
                <li>
                    <label>
                        <input type="radio" name="<?php echo esc_attr($this->get_field_name('toolbar_type')); ?>" value="<?php echo esc_attr($style); ?>" <?php checked($toolbar_type, $style); ?>/>
                        <?php echo esc_html($labels[$style]); ?>
                    </label>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php
    }

    function update($new_instance, $old_instance) {
        $instance = (array) $old_instance;
        $instance['title'] = sanitize_text_field(isset($new_instance['title']) ? $new_instance['title'] : '');
        $instance['button_id'] = sanitize_text_field(isset($new_instance['button_id']) ? $new_instance['button_id'] : (isset($old_instance['button_id']) ? $old_instance['button_id'] : ''));
        $type = isset($new_instance['toolbar_type']) ? (string) $new_instance['toolbar_type'] : '';
        $instance['toolbar_type'] = in_array($type, self::STYLES, true) ? $type : 'circular';
        return $instance;
    }

    function widget($args, $instance) {
        if ((is_page() || is_single()) && Weshareai_Renderer::is_excluded((int) get_queried_object_id())) {
            return;
        }
        $title = empty($instance['title']) ? '' : apply_filters('widget_title', $instance['title']);
        $toolbar_type = isset($instance['toolbar_type']) ? (string) $instance['toolbar_type'] : '';

        echo isset($args['before_widget']) ? $args['before_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput
        if ($title !== '') {
            echo (isset($args['before_title']) ? $args['before_title'] : '') . esc_html($title) . (isset($args['after_title']) ? $args['after_title'] : ''); // phpcs:ignore WordPress.Security.EscapeOutput
        }
        echo Weshareai_Renderer::widget_html($toolbar_type); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in create_button()
        echo isset($args['after_widget']) ? $args['after_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput
    }
}
