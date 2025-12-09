<?php
/**
 * DOG ID Tags Product Hooks Class
 *
 * @package DOG_ID_Tags
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Product Hooks Class
 */
class DOG_ID_Tags_Product_Hooks {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('woocommerce_single_product_summary', array($this, 'display_product_note'), 15);
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_cart_item_data'), 10, 3);
        add_filter('woocommerce_get_item_data', array($this, 'display_cart_item_data'), 10, 2);
        add_action('woocommerce_add_order_item_meta', array($this, 'add_order_item_meta'), 10, 3);
    }
    
    /**
     * Display product note on product pages
     */
    public function display_product_note() {
        global $product;
        
        if (!$this->is_dog_id_product($product)) {
            return;
        }
        
        $product_note = get_option('dog_id_product_note', '');
        $header_bg = get_option('dog_id_header_bg_color', '#667eea');
        
        if (empty($product_note)) {
            return;
        }
        
        ?>
        <div class="dog-id-product-note" style="--dog-id-header-bg: <?php echo esc_attr($header_bg); ?>;">
            <div class="dog-id-note-icon">
                <span class="dashicons dashicons-pets"></span>
            </div>
            <div class="dog-id-note-content">
                <?php echo wp_kses_post(wpautop($product_note)); ?>
            </div>
        </div>
        <?php
    }
    
    /**
     * Check if product is a DOG ID product
     *
     * @param WC_Product $product Product object
     * @return bool True if DOG ID product, false otherwise
     */
    private function is_dog_id_product($product) {
        if (!$product) {
            return false;
        }
        
        $enabled_categories = get_option('dog_id_enabled_categories', array());
        
        if (empty($enabled_categories)) {
            return false;
        }
        
        // Get product categories
        $product_categories = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'ids'));
        
        // Check if any of the product categories are in enabled categories
        return !empty(array_intersect($product_categories, $enabled_categories));
    }
    
    /**
     * Add custom cart item data
     *
     * @param array $cart_item_data Cart item data
     * @param int $product_id Product ID
     * @param int $variation_id Variation ID
     * @return array Modified cart item data
     */
    public function add_cart_item_data($cart_item_data, $product_id, $variation_id) {
        $product = wc_get_product($product_id);
        
        if (!$this->is_dog_id_product($product)) {
            return $cart_item_data;
        }
        
        // Mark this as a DOG ID product
        $cart_item_data['dog_id_product'] = true;
        $cart_item_data['dog_id_product_id'] = $product_id;
        
        return $cart_item_data;
    }
    
    /**
     * Display custom cart item data
     *
     * @param array $item_data Item data to display
     * @param array $cart_item Cart item
     * @return array Modified item data
     */
    public function display_cart_item_data($item_data, $cart_item) {
        if (!isset($cart_item['dog_id_product']) || !$cart_item['dog_id_product']) {
            return $item_data;
        }
        
        $item_data[] = array(
            'key' => __('DOG ID Tag', 'dog-id-tags'),
            'value' => __('Personalized with QR Code', 'dog-id-tags'),
            'display' => ''
        );
        
        return $item_data;
    }
    
    /**
     * Add order item meta
     *
     * @param int $item_id Order item ID
     * @param array $values Cart item values
     * @param string $cart_item_key Cart item key
     */
    public function add_order_item_meta($item_id, $values, $cart_item_key) {
        if (!isset($values['dog_id_product']) || !$values['dog_id_product']) {
            return;
        }
        
        // Add DOG ID product meta
        wc_add_order_item_meta($item_id, '_dog_id_product', 'yes');
        wc_add_order_item_meta($item_id, '_dog_id_product_id', $values['dog_id_product_id']);
        
        // Add a note to the order
        $order_id = wc_get_order_id_by_order_item_id($item_id);
        $order = wc_get_order($order_id);
        
        if ($order) {
            $note = __('This order contains DOG ID products that require customer information.', 'dog-id-tags');
            $order->add_order_note($note);
        }
    }
    
    /**
     * Add custom fields to DOG ID products
     *
     * @param array $fields Product fields
     * @return array Modified fields
     */
    public function add_product_custom_fields() {
        global $post;
        
        $product = wc_get_product($post->ID);
        
        if (!$this->is_dog_id_product($product)) {
            return;
        }
        
        ?>
        <div class="options_group show_if_dog_id_product">
            <?php
            woocommerce_wp_checkbox(array(
                'id' => '_dog_id_enabled',
                'label' => __('Enable DOG ID Features', 'dog-id-tags'),
                'description' => __('Check this box to enable DOG ID features for this product.', 'dog-id-tags'),
                'desc_tip' => true,
            ));
            
            woocommerce_wp_text_input(array(
                'id' => '_dog_id_custom_note',
                'label' => __('Custom Product Note', 'dog-id-tags'),
                'description' => __('Add a custom note that will be displayed on this product page.', 'dog-id-tags'),
                'desc_tip' => true,
                'type' => 'textarea',
            ));
            ?>
        </div>
        <?php
    }
    
    /**
     * Save custom product fields
     *
     * @param int $product_id Product ID
     */
    public function save_product_custom_fields($product_id) {
        $product = wc_get_product($product_id);
        
        // Save DOG ID enabled status
        if (isset($_POST['_dog_id_enabled'])) {
            $product->update_meta_data('_dog_id_enabled', 'yes');
        } else {
            $product->update_meta_data('_dog_id_enabled', 'no');
        }
        
        // Save custom note
        if (isset($_POST['_dog_id_custom_note'])) {
            $product->update_meta_data('_dog_id_custom_note', sanitize_textarea_field($_POST['_dog_id_custom_note']));
        }
        
        $product->save();
    }
    
    /**
     * Add custom product type
     *
     * @param array $types Product types
     * @return array Modified product types
     */
    public function add_custom_product_type($types) {
        $types['dog_id_product'] = __('DOG ID Product', 'dog-id-tags');
        return $types;
    }
    
    /**
     * Add custom product tab
     *
     * @param array $tabs Product tabs
     * @return array Modified tabs
     */
    public function add_custom_product_tab($tabs) {
        $tabs['dog_id_info'] = array(
            'label' => __('DOG ID Information', 'dog-id-tags'),
            'target' => 'dog_id_product_data',
            'class' => array('show_if_dog_id_product'),
        );
        
        return $tabs;
    }
    
    /**
     * Display custom product tab content
     */
    public function display_custom_product_tab_content() {
        ?>
        <div id="dog_id_product_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <p class="form-field">
                    <label><?php _e('DOG ID Features', 'dog-id-tags'); ?></label>
                    <span class="description">
                        <?php _e('This product will have DOG ID features enabled, including QR code generation and pet profile creation.', 'dog-id-tags'); ?>
                    </span>
                </p>
            </div>
        </div>
        <?php
    }
}
