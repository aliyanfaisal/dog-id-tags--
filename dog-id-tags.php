<?php
/**
 * Plugin Name: DOG ID Tags - QR Code Pet Identification
 * Plugin URI: https://aliyanfaisal.com/
 * Description: Custom WooCommerce plugin for DOG ID tags with QR code generation and pet profile management
 * Version: 1.0.6
 * Author: Aliyan Faisal
 * Author URI: https://aliyanfaisal.com
 * Text Domain: dog-id-tags
 * Domain Path: /languages
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * Requires at least: 5.0
 * Requires PHP: 7.4
 *
 * @package DOG_ID_Tags
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('DOG_ID_TAGS_VERSION', '1.0.0');
define('DOG_ID_TAGS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DOG_ID_TAGS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DOG_ID_TAGS_PLUGIN_BASENAME', plugin_basename(__FILE__));

class DOG_ID_Tags_Plugin {
    
   
    protected static $instance = null;
    
     
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
     
    public function __construct() {
        $this->includes();
        $this->init_hooks();
    }
    
    private function includes() {
        require_once DOG_ID_TAGS_PLUGIN_DIR . 'includes/class-admin-settings.php';
        require_once DOG_ID_TAGS_PLUGIN_DIR . 'includes/class-database.php';
        require_once DOG_ID_TAGS_PLUGIN_DIR . 'includes/class-form-handler.php';
        require_once DOG_ID_TAGS_PLUGIN_DIR . 'includes/class-qr-generator.php';
        require_once DOG_ID_TAGS_PLUGIN_DIR . 'includes/class-product-hooks.php';
        require_once DOG_ID_TAGS_PLUGIN_DIR . 'includes/class-order-hooks.php';
        require_once DOG_ID_TAGS_PLUGIN_DIR . 'includes/class-shortcodes.php';
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'init_components'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        add_action('init', array($this, 'load_text_domain'));
        
        
        // Check WooCommerce dependency
        add_action('admin_init', array($this, 'check_woocommerce_dependency'));

        add_action('before_woocommerce_init', function () {
            if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
                \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
                \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
            }
        });
    }
    
    /**
     * Initialize plugin components
     */
    public function init_components() {
        if (!$this->is_woocommerce_active()) {
            return;
        }
        
        // Initialize all components
        new DOG_ID_Tags_Admin_Settings();
        new DOG_ID_Tags_Database();
        new DOG_ID_Tags_Form_Handler();
        new DOG_ID_Tags_QR_Generator();
        new DOG_ID_Tags_Product_Hooks();
        new DOG_ID_Tags_Order_Hooks();
        new DOG_ID_Tags_Shortcodes();
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_frontend_scripts() {
        // Enqueue custom CSS
        wp_enqueue_style(
            'dog-id-tags-frontend',
            DOG_ID_TAGS_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            DOG_ID_TAGS_VERSION
        );
        
        // Enqueue custom JavaScript
        wp_enqueue_script(
            'dog-id-tags-frontend',
            DOG_ID_TAGS_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery'),
            DOG_ID_TAGS_VERSION,
            true
        );
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('dog-id-tags-frontend', 'dog_id_tags_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dog_id_tags_nonce'),
            'plugin_url' => DOG_ID_TAGS_PLUGIN_URL,
            'custom_css' => get_option('dog_id_form_custom_css', ''),
            'skip_confirm' => __('Möchten Sie diesen Schritt wirklich überspringen?', 'dog-id-tags'),
            'saving' => __('Speichern...', 'dog-id-tags'),
            'submit_button' => __('Haustierprofil speichern', 'dog-id-tags'),
            'error_message' => __('Ein Fehler ist aufgetreten. Bitte versuchen Sie es erneut.', 'dog-id-tags'),
            'regenerate_confirm' => __('Möchten Sie das Token wirklich neu generieren?', 'dog-id-tags'),
            'token_regenerated' => __('Token erfolgreich neu generiert', 'dog-id-tags'),
            'token_error' => __('Fehler beim Neugenerieren des Tokens', 'dog-id-tags'),
            'copied' => __('Kopiert!', 'dog-id-tags'),
            'copy_failed' => __('Kopieren in die Zwischenablage fehlgeschlagen', 'dog-id-tags'),
            'my_account_url' => get_permalink(get_option('woocommerce_myaccount_page_id')),
            'images_uploading' => __('Bitte warten Sie, bis die Bilder hochgeladen sind', 'dog-id-tags'),
            'delete_confirm' => __('Sind Sie sicher, dass Sie diese Bestellung löschen möchten?', 'dog-id-tags'),
            'delete_success' => __('Bestellung erfolgreich gelöscht', 'dog-id-tags'),
            'dashboard_url' => get_option('dog_id_user_dashboard_page') ? get_permalink(get_option('dog_id_user_dashboard_page')) : get_permalink(get_option('woocommerce_myaccount_page_id')),
        ));

        // Inject CSS variables for colors
        $bg_color = get_option('dog_id_form_background_color', '#ffffff');
        $text_color = get_option('dog_id_form_text_color', '#333333');
        $button_color = get_option('dog_id_form_button_color', '#007cba');
        $button_text_color = get_option('dog_id_form_button_text_color', '#ffffff');
        $header_bg_color = get_option('dog_id_header_bg_color', '#667eea');

        $custom_css = "
            :root {
                --dog-id-bg-color: {$bg_color};
                --dog-id-form-bg: {$bg_color};
                --dog-id-text-color: {$text_color};
                --dog-id-primary-color: {$button_color};
                --dog-id-button-text: {$button_text_color};
                --dog-id-header-bg: {$header_bg_color};
            }
        ";
        wp_add_inline_style('dog-id-tags-frontend', $custom_css);
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook_suffix) {
        // Only load on plugin admin pages
        if (strpos($hook_suffix, 'dog-id-tags') === false) {
            return;
        }
        
        // Enqueue admin CSS
        wp_enqueue_style(
            'dog-id-tags-admin',
            DOG_ID_TAGS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            DOG_ID_TAGS_VERSION
        );
        
        // Enqueue admin JavaScript
        wp_enqueue_script(
            'dog-id-tags-admin',
            DOG_ID_TAGS_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            DOG_ID_TAGS_VERSION,
            true
        );
        
        // Localize admin script
        wp_localize_script('dog-id-tags-admin', 'dog_id_tags_admin', array(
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
    }
    
    /**
     * Load plugin text domain
     */
    public function load_text_domain() {
        load_plugin_textdomain(
            'dog-id-tags',
            false,
            dirname(DOG_ID_TAGS_PLUGIN_BASENAME) . '/languages'
        );
    }

    
    /**
     * Check if WooCommerce is active
     *
     * @return bool
     */
    public function is_woocommerce_active() {
        return in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')));
    }
    
    /**
     * Check WooCommerce dependency and show notice if not active
     */
    public function check_woocommerce_dependency() {
        if (!$this->is_woocommerce_active()) {
            add_action('admin_notices', array($this, 'woocommerce_dependency_notice'));
        }
    }
    
    /**
     * Show WooCommerce dependency notice
     */
    public function woocommerce_dependency_notice() {
        ?>
        <div class="notice notice-error">
            <p><?php _e('DOG ID Tags plugin requires WooCommerce to be installed and activated.', 'dog-id-tags'); ?></p>
        </div>
        <?php
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create database tables
        $database = new DOG_ID_Tags_Database();
        $database->create_tables();
        
        // Set default options
        $this->set_default_options();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
        flush_rewrite_rules();
    }
    
    /**
     * Set default plugin options
     */
    private function set_default_options() {
        $default_options = array(
            'dog_id_enabled_categories' => array(),
            'dog_id_product_note' => '',
            'dog_id_qr_code_size' => 300,
            'dog_id_qr_code_format' => 'png',
            'dog_id_form_background_color' => '#ffffff',
            'dog_id_form_text_color' => '#333333',
            'dog_id_form_button_color' => '#007cba',
            'dog_id_form_button_text_color' => '#ffffff',
            'dog_id_header_bg_color' => '#667eea',
        );
        
        foreach ($default_options as $key => $value) {
            if (get_option($key) === false) {
                update_option($key, $value);
            }
        }
    }
}

// Initialize the plugin
DOG_ID_Tags_Plugin::get_instance();
