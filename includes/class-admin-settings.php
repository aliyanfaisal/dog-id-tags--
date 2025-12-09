<?php
use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;

/**
 * DOG ID Tags Admin Settings Class
 *
 * @package DOG_ID_Tags
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin Settings Class
 */
class DOG_ID_Tags_Admin_Settings {
    
    /**
     * Settings page slug
     *
     * @var string
     */
    private $page_slug = 'dog-id-tags-settings';
    
    /**
     * Settings group name
     *
     * @var string
     */
    private $settings_group = 'dog_id_tags_settings';
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'init_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_settings_scripts'));
        add_action('wp_ajax_dog_id_reset_settings', array($this, 'reset_settings_ajax'));
        add_action('add_meta_boxes', array($this, 'register_order_metabox'));
        add_action('add_meta_boxes_shop_order', array($this, 'register_order_metabox'));
        add_action('add_meta_boxes_woocommerce_page_wc-orders', array($this, 'register_order_metabox'));
        add_filter('woocommerce_admin_order_data_tabs', array($this, 'add_order_data_tab'));
        add_action('woocommerce_admin_order_data_panels', array($this, 'render_order_data_panel'));
    }
    
    /**
     * Add admin menu item
     */
    public function add_admin_menu() {
        add_menu_page(
            __('DOG ID Tags Settings', 'dog-id-tags'),
            __('DOG ID Tags', 'dog-id-tags'),
            'manage_options',
            $this->page_slug,
            array($this, 'settings_page'),
            'dashicons-pets',
            58
        );
    }
    
    /**
     * Initialize settings
     */
    public function init_settings() {
        // Register settings with validation callbacks
        register_setting($this->settings_group, 'dog_id_user_dashboard_page', array(
            'sanitize_callback' => 'absint'
        ));
        register_setting($this->settings_group, 'dog_id_pet_profile_page', array(
            'sanitize_callback' => 'absint'
        ));
        register_setting($this->settings_group, 'dog_id_enabled_categories', array(
            'sanitize_callback' => array($this, 'sanitize_enabled_categories')
        ));
        register_setting($this->settings_group, 'dog_id_product_note', array(
            'sanitize_callback' => 'sanitize_textarea_field'
        ));
        register_setting($this->settings_group, 'dog_id_qr_code_size', array(
            'sanitize_callback' => array($this, 'sanitize_qr_code_size')
        ));
        register_setting($this->settings_group, 'dog_id_qr_code_format', array(
            'sanitize_callback' => array($this, 'sanitize_qr_code_format')
        ));
        register_setting($this->settings_group, 'dog_id_form_background_color', array(
            'sanitize_callback' => 'sanitize_hex_color'
        ));
        register_setting($this->settings_group, 'dog_id_form_text_color', array(
            'sanitize_callback' => 'sanitize_hex_color'
        ));
        register_setting($this->settings_group, 'dog_id_form_button_color', array(
            'sanitize_callback' => 'sanitize_hex_color'
        ));
        register_setting($this->settings_group, 'dog_id_form_button_text_color', array(
            'sanitize_callback' => 'sanitize_hex_color'
        ));
        register_setting($this->settings_group, 'dog_id_header_bg_color', array(
            'sanitize_callback' => 'sanitize_hex_color'
        ));
        register_setting($this->settings_group, 'dog_id_form_custom_css', array(
            'sanitize_callback' => 'wp_strip_all_tags'
        ));
        register_setting($this->settings_group, 'dog_id_admin_email', array(
            'sanitize_callback' => 'sanitize_email'
        ));
        
        // Localize admin script
        wp_localize_script('dog-id-tags-admin', 'dog_id_tags_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'select_all' => __('Select All', 'dog-id-tags'),
            'select_none' => __('Select None', 'dog-id-tags'),
            'search_categories' => __('Search categories...', 'dog-id-tags'),
            'color_preview' => __('Live Preview', 'dog-id-tags'),
            'sample_label' => __('Sample Label', 'dog-id-tags'),
            'sample_input' => __('Sample input', 'dog-id-tags'),
            'sample_button' => __('Sample Button', 'dog-id-tags'),
            'saving' => __('Saving...', 'dog-id-tags'),
            'reset_button' => __('Reset to Defaults', 'dog-id-tags'),
            'reset_confirm' => __('Are you sure you want to reset all settings to defaults?', 'dog-id-tags'),
            'resetting' => __('Resetting...', 'dog-id-tags'),
            'reset_success' => __('Settings reset to defaults successfully!', 'dog-id-tags'),
            'reset_error' => __('Error resetting settings. Please try again.', 'dog-id-tags'),
            'nonce' => wp_create_nonce('dog_id_tags_admin_nonce'),
        ));
        
        // Add settings sections
        add_settings_section(
            'dog_id_pages_section',
            __('Page Settings', 'dog-id-tags'),
            array($this, 'pages_section_callback'),
            $this->page_slug
        );
        add_settings_section(
            'dog_id_general_section',
            __('General Settings', 'dog-id-tags'),
            array($this, 'general_section_callback'),
            $this->page_slug
        );
        
        add_settings_section(
            'dog_id_categories_section',
            __('Product Categories', 'dog-id-tags'),
            array($this, 'categories_section_callback'),
            $this->page_slug
        );
        
        add_settings_section(
            'dog_id_appearance_section',
            __('Form Appearance', 'dog-id-tags'),
            array($this, 'appearance_section_callback'),
            $this->page_slug
        );
        
        add_settings_section(
            'dog_id_qr_section',
            __('QR Code Settings', 'dog-id-tags'),
            array($this, 'qr_section_callback'),
            $this->page_slug
        );
        
        // Add settings fields
        add_settings_field(
            'dog_id_user_dashboard_page',
            __('User DOG ID Dashboard Page', 'dog-id-tags'),
            array($this, 'user_dashboard_page_field_callback'),
            $this->page_slug,
            'dog_id_pages_section'
        );

        add_settings_field(
            'dog_id_pet_profile_page',
            __('Pet Profile Page', 'dog-id-tags'),
            array($this, 'pet_profile_page_field_callback'),
            $this->page_slug,
            'dog_id_pages_section'
        );
        add_settings_field(
            'dog_id_product_note',
            __('Product Note', 'dog-id-tags'),
            array($this, 'product_note_field_callback'),
            $this->page_slug,
            'dog_id_general_section'
        );
        add_settings_field(
            'dog_id_admin_email',
            __('Admin Email Address', 'dog-id-tags'),
            array($this, 'admin_email_field_callback'),
            $this->page_slug,
            'dog_id_general_section'
        );
        
        add_settings_field(
            'dog_id_enabled_categories',
            __('Enabled Categories', 'dog-id-tags'),
            array($this, 'enabled_categories_field_callback'),
            $this->page_slug,
            'dog_id_categories_section'
        );
        
        add_settings_field(
            'dog_id_form_background_color',
            __('Form Background Color', 'dog-id-tags'),
            array($this, 'color_field_callback'),
            $this->page_slug,
            'dog_id_appearance_section',
            array('field' => 'dog_id_form_background_color')
        );
        
        add_settings_field(
            'dog_id_form_text_color',
            __('Form Text Color', 'dog-id-tags'),
            array($this, 'color_field_callback'),
            $this->page_slug,
            'dog_id_appearance_section',
            array('field' => 'dog_id_form_text_color')
        );
        
        add_settings_field(
            'dog_id_form_button_color',
            __('Button Color', 'dog-id-tags'),
            array($this, 'color_field_callback'),
            $this->page_slug,
            'dog_id_appearance_section',
            array('field' => 'dog_id_form_button_color')
        );
        
        add_settings_field(
            'dog_id_form_button_text_color',
            __('Button Text Color', 'dog-id-tags'),
            array($this, 'color_field_callback'),
            $this->page_slug,
            'dog_id_appearance_section',
            array('field' => 'dog_id_form_button_text_color')
        );

        add_settings_field(
            'dog_id_header_bg_color',
            __('Header Background Color', 'dog-id-tags'),
            array($this, 'color_field_callback'),
            $this->page_slug,
            'dog_id_appearance_section',
            array('field' => 'dog_id_header_bg_color')
        );
        
        add_settings_field(
            'dog_id_form_custom_css',
            __('Custom CSS', 'dog-id-tags'),
            array($this, 'custom_css_field_callback'),
            $this->page_slug,
            'dog_id_appearance_section'
        );
        
        add_settings_field(
            'dog_id_qr_code_size',
            __('QR Code Size', 'dog-id-tags'),
            array($this, 'qr_size_field_callback'),
            $this->page_slug,
            'dog_id_qr_section'
        );
        
        add_settings_field(
            'dog_id_qr_code_format',
            __('QR Code Format', 'dog-id-tags'),
            array($this, 'qr_format_field_callback'),
            $this->page_slug,
            'dog_id_qr_section'
        );
    }
    
    /**
     * Section callbacks
     */
    public function general_section_callback() {
        echo '<p class="description">' . __('Configure general settings for DOG ID Tags plugin.', 'dog-id-tags') . '</p>';
    }
    
    public function categories_section_callback() {
        echo '<p class="description">' . __('Select product categories where DOG ID features should be enabled.', 'dog-id-tags') . '</p>';
    }

    public function pages_section_callback() {
        echo '<p class="description">' . __('Select pages used by DOG ID features.', 'dog-id-tags') . '</p>';
    }

    public function appearance_section_callback() {
        echo '<p class="description">' . __('Customize the appearance of the customer form.', 'dog-id-tags') . '</p>';
    }
    
    public function qr_section_callback() {
        echo '<p class="description">' . __('Configure QR code generation settings.', 'dog-id-tags') . '</p>';
    }
    
    /**
     * Field callbacks
     */
    public function product_note_field_callback() {
        $value = get_option('dog_id_product_note', '');
        ?>
        <textarea 
            name="dog_id_product_note" 
            id="dog_id_product_note" 
            rows="4" 
            cols="50" 
            class="large-text dog-id-textarea"
            placeholder="<?php esc_attr_e('Enter the note that will appear on product pages...', 'dog-id-tags'); ?>"
        ><?php echo esc_textarea($value); ?></textarea>
        <p class="description dog-id-field-hint">
            <?php _e('This note will appear on product pages for all selected DOG ID categories.', 'dog-id-tags'); ?>
        </p>
        <?php
    }

    public function admin_email_field_callback() {
        $default = get_option('admin_email');
        $value = get_option('dog_id_admin_email', $default);
        ?>
        <input 
            type="email" 
            name="dog_id_admin_email" 
            id="dog_id_admin_email" 
            value="<?php echo esc_attr($value); ?>" 
            class="regular-text" 
            placeholder="<?php echo esc_attr($default); ?>"
        />
        <p class="description">
            <?php _e('All plugin admin notifications will be sent to this address.', 'dog-id-tags'); ?>
        </p>
        <?php
    }
    
    public function enabled_categories_field_callback() {
        $selected_categories = get_option('dog_id_enabled_categories', array());
        $product_categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ));
        
        if (empty($product_categories) || is_wp_error($product_categories)) {
            echo '<p>' . __('No product categories found.', 'dog-id-tags') . '</p>';
            return;
        }
        
        ?>
        <div class="dog-id-categories-container">
            <div class="dog-id-categories-controls">
                <div class="dog-id-categories-description">
                    <p class="description"><?php _e('Select categories where DOG ID features should be enabled:', 'dog-id-tags'); ?></p>
                </div>
                <div class="dog-id-categories-actions">
                    <button type="button" class="button button-secondary dog-id-bulk-deselect"><?php _e('Select None', 'dog-id-tags'); ?></button>
                    <button type="button" class="button button-primary dog-id-bulk-select"><?php _e('Select All', 'dog-id-tags'); ?></button>
                </div>
            </div>
            <div class="dog-id-categories-search-container">
                <input type="text" class="dog-id-category-search" placeholder="<?php esc_attr_e('Search categories...', 'dog-id-tags'); ?>" />
                <span class="dashicons dashicons-search"></span>
            </div>
            <div class="dog-id-categories-grid">
                <?php foreach ($product_categories as $category): ?>
                    <div class="dog-id-category-item" data-category-name="<?php echo esc_attr(strtolower($category->name)); ?>" data-category-description="<?php echo esc_attr(strtolower($category->description)); ?>">
                        <label class="dog-id-category-label">
                            <input 
                                type="checkbox" 
                                name="dog_id_enabled_categories[]" 
                                value="<?php echo esc_attr($category->term_id); ?>"
                                <?php checked(in_array($category->term_id, (array)$selected_categories)); ?>
                                class="dog-id-category-checkbox"
                            />
                            <span class="dog-id-category-name"><?php echo esc_html($category->name); ?></span>
                            <?php if ($category->description): ?>
                                <span class="dog-id-category-description"><?php echo esc_html($category->description); ?></span>
                            <?php endif; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="dog-id-selected-count">0 <?php _e('selected', 'dog-id-tags'); ?></div>
        </div>
        <?php
    }

    public function user_dashboard_page_field_callback() {
        $selected_page_id = get_option('dog_id_user_dashboard_page', 0);
        wp_dropdown_pages(array(
            'name' => 'dog_id_user_dashboard_page',
            'id' => 'dog_id_user_dashboard_page',
            'selected' => $selected_page_id,
            'show_option_none' => __('— Select a page —', 'dog-id-tags'),
        ));
        echo '<p class="description">' . sprintf(__('Place the shortcode %s on the selected page to display the user dashboard.', 'dog-id-tags'), '<code>[user_dog_id_dashboard]</code>') . '</p>';
    }

    public function pet_profile_page_field_callback() {
        $selected_page_id = get_option('dog_id_pet_profile_page', 0);
        wp_dropdown_pages(array(
            'name' => 'dog_id_pet_profile_page',
            'id' => 'dog_id_pet_profile_page',
            'selected' => $selected_page_id,
            'show_option_none' => __('— Select a page —', 'dog-id-tags'),
        ));
        echo '<p class="description">' . sprintf(__('Place the shortcode %s on the selected page. The plugin will use this page URL for Pet Profile links.', 'dog-id-tags'), '<code>[dog_id_profile]</code>') . '</p>';
    }
    
    public function color_field_callback($args) {
        $field = $args['field'];
        $value = get_option($field, $this->get_default_color($field));
        ?>
        <input 
            type="color" 
            name="<?php echo esc_attr($field); ?>" 
            id="<?php echo esc_attr($field); ?>" 
            value="<?php echo esc_attr($value); ?>"
            class="dog-id-color-picker"
        />
        <button type="button" class="button button-secondary dog-id-reset-color" data-default="<?php echo esc_attr($this->get_default_color($field)); ?>">
            <?php _e('Reset', 'dog-id-tags'); ?>
        </button>
        <?php
    }
    
    public function custom_css_field_callback() {
        $value = get_option('dog_id_form_custom_css', '');
        ?>
        <textarea 
            name="dog_id_form_custom_css" 
            id="dog_id_form_custom_css" 
            rows="10" 
            cols="50" 
            class="large-text dog-id-css-editor"
            placeholder="<?php esc_attr_e('Enter custom CSS for the form...', 'dog-id-tags'); ?>"
        ><?php echo esc_textarea($value); ?></textarea>
        <p class="description">
            <?php _e('Add custom CSS to style the customer form. This will be applied in addition to the color settings above.', 'dog-id-tags'); ?>
        </p>
        <?php
    }
    
    public function qr_size_field_callback() {
        $value = get_option('dog_id_qr_code_size', 300);
        ?>
        <input 
            type="number" 
            name="dog_id_qr_code_size" 
            id="dog_id_qr_code_size" 
            value="<?php echo esc_attr($value); ?>"
            min="100" 
            max="1000" 
            step="10"
            class="small-text"
        />
        <span class="description"><?php _e('pixels', 'dog-id-tags'); ?></span>
        <?php
    }
    
    public function qr_format_field_callback() {
        $value = get_option('dog_id_qr_code_format', 'png');
        $formats = array(
            'png' => __('PNG Image', 'dog-id-tags'),
            'svg' => __('SVG Vector', 'dog-id-tags'),
        );
        ?>
        <select name="dog_id_qr_code_format" id="dog_id_qr_code_format" class="regular-text">
            <?php foreach ($formats as $key => $label): ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($value, $key); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php
    }
    
    /**
     * Get default color values
     */
    private function get_default_color($field) {
        $defaults = array(
            'dog_id_form_background_color' => '#ffffff',
            'dog_id_form_text_color' => '#333333',
            'dog_id_form_button_color' => '#007cba',
            'dog_id_form_button_text_color' => '#ffffff',
        );
        
        return isset($defaults[$field]) ? $defaults[$field] : '#000000';
    }
    
    /**
     * Sanitize enabled categories
     */
    public function sanitize_enabled_categories($input) {
        if (!is_array($input)) {
            return array();
        }
        
        // Ensure all values are integers
        return array_map('intval', $input);
    }
    
    /**
     * Sanitize QR code size
     */
    public function sanitize_qr_code_size($input) {
        $size = intval($input);
        
        // Ensure size is within valid range
        if ($size < 100) {
            $size = 100;
        } elseif ($size > 1000) {
            $size = 1000;
        }
        
        return $size;
    }
    
    /**
     * Sanitize QR code format
     */
    public function sanitize_qr_code_format($input) {
        $valid_formats = array('png', 'svg');
        
        if (in_array($input, $valid_formats)) {
            return $input;
        }
        
        return 'png'; // Default format
    }
    
    /**
     * Enqueue settings page scripts
     */
    public function enqueue_settings_scripts($hook_suffix) {
        if ($hook_suffix !== 'toplevel_page_' . $this->page_slug) {
            return;
        }
        
        // Enqueue custom settings script
        wp_enqueue_script(
            'dog-id-tags-settings',
            DOG_ID_TAGS_PLUGIN_URL . 'assets/js/admin-settings.js',
            array('jquery'),
            DOG_ID_TAGS_VERSION,
            true
        );
    }

    public function register_order_metabox() {

         $screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' ) && wc_get_container()->get( CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
        ? wc_get_page_screen_id( 'shop-order' )
        : 'shop_order';

        add_meta_box(
            'dog_id_order_profile',
            __('DOG ID Pet Profile', 'dog-id-tags'),
            array($this, 'render_order_metabox'),
            $screen,
            'normal',
            'default'
        );
    }

    public function render_order_metabox($post) {
        $order = null;
        $order_id = 0;
        if (is_object($post) && class_exists('WC_Order') && $post instanceof WC_Order) {
            $order = $post;
            $order_id = $order->get_id();
        } elseif (is_object($post) && isset($post->ID)) {
            $order_id = intval($post->ID);
            $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
        } elseif (is_numeric($post)) {
            $order_id = intval($post);
            $order = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
        }
        $profile_id = 0;
        if ($order) {
            $profile_id = intval($order->get_meta('_dog_id_profile_id'));
            if (!$profile_id) {
                $profile_id = intval(get_post_meta($order_id, '_dog_id_profile_id', true));
            }
        } else {
            $profile_id = intval(get_post_meta($order_id, '_dog_id_profile_id', true));
        }
        $db = new DOG_ID_Tags_Database();
        $profile = $profile_id ? $db->get_pet_profile($profile_id) : null;
        $pet_info = $profile ? $db->get_pet_info($profile_id) : null;
        $owner_info = $profile ? $db->get_owner_info($profile_id) : null;
        $qr_code = $profile ? $db->get_qr_code($profile_id) : null;
        $dashboard_page_id = intval(get_option('dog_id_user_dashboard_page', 0));
        $dashboard_url = $dashboard_page_id ? get_permalink($dashboard_page_id) : admin_url('edit.php?post_type=shop_order');
        $profile_url = '';
        if ($profile && !empty($profile->unique_token)) {
            $page_id = intval(get_option('dog_id_pet_profile_page', 0));
            $profile_url = $page_id ? add_query_arg('token', $profile->unique_token, get_permalink($page_id)) : home_url('/dog-profile/' . $profile->unique_token);
        }
        echo '<div class="dog-id-order-meta">';
        if ($qr_code) {
            echo '<div class="dog-id-order-section">';
            echo '<h3>' . esc_html__('QR Code', 'dog-id-tags') . '</h3>';
            $qr = new DOG_ID_Tags_QR_Generator();
            $px = intval(get_option('dog_id_qr_code_size', 300));
            $size_arg = ($px <= 200) ? 'small' : (($px <= 350) ? 'medium' : 'large');
            echo $qr->display_qr_code($profile_id, array('size' => $size_arg, 'show_download' => true));
            echo '</div>';
        }
        echo '<div class="dog-id-order-section">';
        echo '<h3>' . esc_html__('Personal Information', 'dog-id-tags') . '</h3>';
        echo '<table class="widefat fixed striped">';
        echo '<tbody>';
        $owner_name = $owner_info ? (($owner_info->owner_name ?? '') ?: trim(($owner_info->first_name ?? '') . ' ' . ($owner_info->last_name ?? ''))) : '';
        echo '<tr><th>' . esc_html__('Name', 'dog-id-tags') . '</th><td>' . esc_html($owner_name) . '</td></tr>';
        echo '<tr><th>' . esc_html__('Email', 'dog-id-tags') . '</th><td>' . esc_html($owner_info ? ($owner_info->email ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Street', 'dog-id-tags') . '</th><td>' . esc_html($owner_info ? ($owner_info->street ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('No.', 'dog-id-tags') . '</th><td>' . esc_html($owner_info ? ($owner_info->street_number ?? '') : '') . '</td></tr>'; 
        echo '<tr><th>' . esc_html__('City', 'dog-id-tags') . '</th><td>' . esc_html($owner_info ? ($owner_info->city ?? '') : '') . '</td></tr>';
        $phones = array();
        if ($owner_info && !empty($owner_info->phone)) { $phones[] = $owner_info->phone; }
        if ($owner_info && !empty($owner_info->phone_numbers)) {
            $pn = maybe_unserialize($owner_info->phone_numbers);
            if (is_array($pn)) { $phones = array_merge($phones, array_filter($pn)); }
        }
        echo '<tr><th>' . esc_html__('Phone', 'dog-id-tags') . '</th><td>' . esc_html(implode(', ', $phones)) . '</td></tr>';
        // echo '<tr><th>' . esc_html__('Address', 'dog-id-tags') . '</th><td>' . nl2br(esc_html($owner_info ? ($owner_info->address ?? '') : '')) . '</td></tr>';
        echo '<tr><th>' . esc_html__('Language', 'dog-id-tags') . '</th><td>' . esc_html($owner_info ? ($owner_info->language ?? '') : '') . '</td></tr>';
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        echo '<div class="dog-id-order-section">';
        echo '<h3>' . esc_html__('Dog Profile', 'dog-id-tags') . '</h3>';
        echo '<table class="widefat fixed striped"><tbody>';
        echo '<tr><th>' . esc_html__('Pet Name', 'dog-id-tags') . '</th><td>' . esc_html($pet_info ? ($pet_info->pet_name ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Species', 'dog-id-tags') . '</th><td>' . esc_html($pet_info ? ($pet_info->species ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Breed', 'dog-id-tags') . '</th><td>' . esc_html($pet_info ? ($pet_info->breed ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Date of Birth', 'dog-id-tags') . '</th><td>' . esc_html($pet_info ? ($pet_info->date_of_birth ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Gender', 'dog-id-tags') . '</th><td>' . esc_html($pet_info ? ($pet_info->gender ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Microchip No', 'dog-id-tags') . '</th><td>' . esc_html($pet_info ? ($pet_info->microchip_number ?? '') : '') . '</td></tr>';
        echo '</tbody></table>';
        if ($pet_info && !empty($pet_info->special_notes)) {
            echo '<h4>' . esc_html__('Special Notes', 'dog-id-tags') . '</h4>';
            echo '<div class="dog-id-admin-block">' . wpautop(esc_html($pet_info->special_notes)) . '</div>';
        }
        if ($pet_info && !empty($pet_info->medical_notes)) {
            echo '<h4>' . esc_html__('Medical Notes', 'dog-id-tags') . '</h4>';
            echo '<div class="dog-id-admin-block">' . wpautop(esc_html($pet_info->medical_notes)) . '</div>';
        }
        if ($pet_info && !empty($pet_info->emergency_message)) {
            echo '<h4>' . esc_html__('In Case of Emergency', 'dog-id-tags') . '</h4>';
            echo '<div class="dog-id-admin-block">' . wpautop(esc_html($pet_info->emergency_message)) . '</div>';
        }
        if ($pet_info && !empty($pet_info->image_urls)) {
            $image_urls = maybe_unserialize($pet_info->image_urls);
            if (is_array($image_urls) && !empty($image_urls)) {
                echo '<h4>' . esc_html__('Pet Images', 'dog-id-tags') . '</h4>';
                echo '<div class="dog-id-admin-images">';
                foreach ($image_urls as $img) {
                    $aid = attachment_url_to_postid($img);
                    $full_url = $aid ? (function_exists('wp_get_original_image_url') ? wp_get_original_image_url($aid) : wp_get_attachment_image_url($aid, 'full')) : $img;
                    echo '<img src="' . esc_url($img) . '" data-full="' . esc_url($full_url) . '" style="width:120px;height:120px;object-fit:cover;margin-right:8px;border:1px solid #e5e5e5;border-radius:6px;" />';
                }
                echo '</div>';
            }
        }
        echo '</div>';
        echo '<div class="dog-id-order-section">';
        echo '<h3>' . esc_html__('ID Tag Information', 'dog-id-tags') . '</h3>';
        echo '<table class="widefat fixed striped"><tbody>';
        echo '<tr><th>' . esc_html__('Unique Token', 'dog-id-tags') . '</th><td>' . esc_html($profile ? ($profile->unique_token ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Status', 'dog-id-tags') . '</th><td>' . esc_html($profile ? ($profile->status ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Creation Date', 'dog-id-tags') . '</th><td>' . esc_html($profile ? ($profile->created_date ?? '') : '') . '</td></tr>';
        echo '<tr><th>' . esc_html__('Profile URL', 'dog-id-tags') . '</th><td>' . ($profile_url ? '<a href="' . esc_url($profile_url) . '" target="_blank">' . esc_html($profile_url) . '</a>' : '') . '</td></tr>';
        echo '</tbody></table>';
        echo '<div style="margin-top:10px;display:flex;gap:8px;">';
        if ($profile_url) { echo '<a href="' . esc_url($profile_url) . '" target="_blank" class="button button-primary">' . esc_html__('View Pet Profile', 'dog-id-tags') . '</a>'; }
        $update_url = '';
        if ($order && method_exists($order, 'get_checkout_order_received_url')) {
            $update_url = $order->get_checkout_order_received_url();
        } elseif ($order) {
            $update_url = add_query_arg('key', $order->get_order_key(), wc_get_endpoint_url('order-received', $order_id, wc_get_page_permalink('checkout')));
        }
        if ($update_url) { echo '<a href="' . esc_url($update_url) . '" target="_blank" class="button">' . esc_html__('Open Order Received Form', 'dog-id-tags') . '</a>'; }
        $send_admin_url = admin_url('admin-post.php?action=dog_id_send_admin_email&order_id=' . intval($order_id) . '&_wpnonce=' . wp_create_nonce('dog_id_tags_admin_nonce'));
        echo '<a href="' . esc_url($send_admin_url) . '" class="button">' . esc_html__('Send Admin Summary Email', 'dog-id-tags') . '</a>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    public function add_order_data_tab($tabs) {
        $tabs['dog_id_profile'] = array(
            'label' => __('DOG ID Pet Profile', 'dog-id-tags'),
            'target' => 'dog_id_profile_data',
            'class' => array()
        );
        return $tabs;
    }

    public function render_order_data_panel() {
        global $post;
        if (!$post || $post->post_type !== 'shop_order') {
            return;
        }
        echo '<div id="dog_id_profile_data" class="panel woocommerce_options_panel">';
        $this->render_order_metabox($post);
        echo '</div>'; 
    }
    
    /**
     * Render settings page
     */
    public function settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Handle settings save
        if (isset($_GET['settings-updated']) && $_GET['settings-updated'] === 'true') {
            add_settings_error('dog_id_tags_messages', 'dog_id_tags_message', __('Settings saved successfully!', 'dog-id-tags'), 'updated');
        }
        
        ?>
        <div class="wrap dog-id-settings-page">
            <?php settings_errors('dog_id_tags_messages'); ?>
            <div class="dog-id-settings-header">
                <h1 class="dog-id-page-title">
                    <span class="dashicons dashicons-pets"></span>
                    <span style="color: white;"><?php echo esc_html(get_admin_page_title()); ?></span>
                </h1>
                
                <div class="dog-id-settings-version">
                    <?php printf(__('Version %s', 'dog-id-tags'), DOG_ID_TAGS_VERSION); ?>
                </div>
            </div>
            
            <div class="dog-id-settings-container">
                <div class="dog-id-settings-sidebar">
                    <div class="dog-id-settings-info-box">
                        <h3><?php _e('Plugin Information', 'dog-id-tags'); ?></h3>
                        <p><?php _e('DOG ID Tags plugin allows you to create custom pet identification tags with QR codes that link to online profiles.', 'dog-id-tags'); ?></p>
                        <ul>
                            <li><?php _e('Customizable product categories', 'dog-id-tags'); ?></li>
                            <li><?php _e('QR code generation', 'dog-id-tags'); ?></li>
                            <li><?php _e('Pet profile management', 'dog-id-tags'); ?></li>
                            <li><?php _e('Responsive form design', 'dog-id-tags'); ?></li>
                        </ul>
                    </div>
                    

                </div>
                
                <div class="dog-id-settings-content">
                    <form method="post" action="options.php" class="dog-id-settings-form">
                        <?php
                        settings_fields($this->settings_group);
                        do_settings_sections($this->page_slug);
                        ?>
                        
                        <div class="dog-id-settings-actions">
                            <?php submit_button(__('Save Settings', 'dog-id-tags'), 'primary dog-id-save-button', 'submit', false); ?>
                            <button type="button" class="button button-secondary dog-id-reset-settings">
                                <?php _e('Reset to Defaults', 'dog-id-tags'); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    public function reset_settings_ajax() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Nicht autorisiert', 'dog-id-tags')));
        }
        check_ajax_referer('dog_id_tags_admin_nonce', 'nonce');

        update_option('dog_id_enabled_categories', array());
        update_option('dog_id_product_note', '');
        update_option('dog_id_qr_code_size', 300);
        update_option('dog_id_qr_code_format', 'png');
        update_option('dog_id_form_background_color', '#ffffff');
        update_option('dog_id_form_text_color', '#333333');
        update_option('dog_id_form_button_color', '#007cba');
        update_option('dog_id_form_button_text_color', '#ffffff');
        update_option('dog_id_form_custom_css', '');
        update_option('dog_id_admin_email', get_option('admin_email'));

        wp_send_json_success(array('message' => __('Einstellungen erfolgreich auf Standardwerte zurückgesetzt!', 'dog-id-tags')));
    }
}
