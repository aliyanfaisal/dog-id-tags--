<?php
/**
 * DOG ID Tags Order Hooks Class
 *
 * @package DOG_ID_Tags
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Order Hooks Class
 */
class DOG_ID_Tags_Order_Hooks {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Display form on thank you page (multiple hooks for compatibility)
        add_action('woocommerce_thankyou', array($this, 'display_customer_form'), 10, 1);
        // add_action('woocommerce_before_thankyou', array($this, 'display_customer_form'), 5, 1);
        
        // // Alternative hook for thank you page (in case the above doesn't work)
        // add_action('woocommerce_order_details_after_order_table', array($this, 'display_customer_form_alt'), 20, 1);
        
        add_action('woocommerce_order_status_completed', array($this, 'process_completed_order'), 10, 1);
        add_action('woocommerce_order_status_processing', array($this, 'process_processing_order'), 10, 1);
        add_shortcode('dog_id_customer_form', array($this, 'customer_form_shortcode'));
    }
    
    /**
     * Display customer form on thank you page
     *
     * @param int $order_id Order ID
     */
    public function display_customer_form($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return;
        }
        
        // Debug: Check if order contains DOG ID products
        $has_dog_id_products = $this->order_has_dog_id_products($order);
        
        // Check if order contains DOG ID products
        if (!$has_dog_id_products) {
            // Debug: Add a comment to see why form is not showing
            echo '<!-- DOG ID Tags: No DOG ID products found in order -->';
            return;
        }
        
        // Display the form
        echo $this->get_customer_form_html($order);
    }
    
    /**
     * Alternative display method for customer form
     *
     * @param WC_Order $order Order object
     */
    public function display_customer_form_alt($order) {
        // This hook receives the order object directly
        if (!$order) {
            return;
        }
        
        // Debug: Check if order contains DOG ID products
        $has_dog_id_products = $this->order_has_dog_id_products($order);
        
        // Check if order contains DOG ID products
        if (!$has_dog_id_products) {
            // Debug: Add a comment to see why form is not showing
            echo '<!-- DOG ID Tags (Alt): No DOG ID products found in order -->';
            return;
        }
        
        // Display the form
        echo '<!-- DOG ID Tags (Alt): Displaying form -->';
        echo $this->get_customer_form_html($order);
    }
    
    /**
     * Check if order has DOG ID products
     *
     * @param WC_Order $order Order object
     * @return bool True if order has DOG ID products, false otherwise
     */
    private function order_has_dog_id_products($order) {
        $has_dog_id_products = false;
        
        foreach ($order->get_items() as $item) {
            if ($this->is_dog_id_order_item($item)) {
                $has_dog_id_products = true;
                break;
            }
        }
        
        // Debug: Add comment with details
        echo '<!-- DOG ID Tags: Order ID ' . $order->get_id() . ' - DOG ID products found: ' . ($has_dog_id_products ? 'Yes' : 'No') . ' -->';
        
        return $has_dog_id_products;
    }
    
    /**
     * Check if order item is DOG ID product
     *
     * @param WC_Order_Item $item Order item
     * @return bool True if DOG ID product, false otherwise
     */
    private function is_dog_id_order_item($item) {
        $product_id = $item->get_product_id();
        $product = wc_get_product($product_id);
        
        if (!$product) {
            echo '<!-- DOG ID Tags: Product ID ' . $product_id . ' not found -->';
            return false;
        }
        
        $is_dog_id = $this->is_dog_id_product($product);
        echo '<!-- DOG ID Tags: Product ID ' . $product_id . ' - Is DOG ID: ' . ($is_dog_id ? 'Yes' : 'No') . ' -->';
        
        return $is_dog_id;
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
        
        echo '<!-- DOG ID Tags: Enabled categories - ' . json_encode($enabled_categories) . ' -->';
        
        if (empty($enabled_categories)) {
            echo '<!-- DOG ID Tags: No enabled categories found -->';
            return false;
        }
        
        // Get product categories
        $product_categories = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'ids'));
        
        echo '<!-- DOG ID Tags: Product categories - ' . json_encode($product_categories) . ' -->';
        
        // Check if any of the product categories are in enabled categories
        $intersect = array_intersect($product_categories, $enabled_categories);
        $has_match = !empty($intersect);
        
        echo '<!-- DOG ID Tags: Category intersection - ' . json_encode($intersect) . ' - Has match: ' . ($has_match ? 'Yes' : 'No') . ' -->';
        
        return $has_match;
    }
    
    /**
     * Get customer form HTML
     *
     * @param WC_Order $order Order object
     * @return string Form HTML
     */
    private function get_customer_form_html($order) {
        $order_id = $order->get_id();
        $user_id = $order->get_user_id();
        $dog_id_products = $this->get_dog_id_products_from_order($order);
        $database = new DOG_ID_Tags_Database();
        $saved_profile_id = 0;
        if (method_exists($order, 'get_meta')) {
            $saved_profile_id = intval($order->get_meta('_dog_id_profile_id'));
        }
        if (!$saved_profile_id) {
            $saved_profile_id = intval(get_post_meta($order_id, '_dog_id_profile_id', true));
        }
        $profile = $saved_profile_id ? $database->get_pet_profile(intval($saved_profile_id)) : null;
        $pet_info = $profile ? $database->get_pet_info($profile->id) : null;
        $owner_info = $profile ? $database->get_owner_info($profile->id) : null;

        $pref_owner_first_name = $owner_info && !empty($owner_info->first_name) ? $owner_info->first_name : $order->get_billing_first_name();
        $pref_owner_last_name = $owner_info && !empty($owner_info->last_name) ? $owner_info->last_name : $order->get_billing_last_name();
        $pref_email = $owner_info && !empty($owner_info->email) ? $owner_info->email : $order->get_billing_email();
        $pref_street = $owner_info && !empty($owner_info->street) ? $owner_info->street : $order->get_billing_address_1();
        $pref_street_number = $owner_info && !empty($owner_info->street_number) ? $owner_info->street_number : $order->get_billing_address_2();
        $pref_city = $owner_info && !empty($owner_info->city) ? $owner_info->city : $order->get_billing_city();
        $pref_language = $owner_info && !empty($owner_info->language) ? $owner_info->language : 'en';
        $pref_phone = $owner_info && !empty($owner_info->phone) ? $owner_info->phone : (method_exists($order, 'get_billing_phone') ? $order->get_billing_phone() : '');

        $pref_owner_name = $owner_info && !empty($owner_info->owner_name)
            ? $owner_info->owner_name
            : trim(($pref_owner_first_name ?: $order->get_billing_first_name()) . ' ' . ($pref_owner_last_name ?: $order->get_billing_last_name()));

        $phones = array();
        if (!empty($pref_phone)) { $phones[] = $pref_phone; }
        if ($owner_info && !empty($owner_info->phone_numbers)) {
            $pn = maybe_unserialize($owner_info->phone_numbers);
            if (is_array($pn)) { $phones = array_merge($phones, array_filter($pn)); }
        }

        $pref_pet_name = $pet_info && !empty($pet_info->pet_name) ? $pet_info->pet_name : '';
        $pref_species = $pet_info && !empty($pet_info->species) ? $pet_info->species : '';
        $pref_breed = $pet_info && !empty($pet_info->breed) ? $pet_info->breed : '';
        $pref_dob = $pet_info && !empty($pet_info->date_of_birth) ? $pet_info->date_of_birth : '';
        $pref_gender = $pet_info && !empty($pet_info->gender) ? $pet_info->gender : '';
        $pref_microchip = $pet_info && !empty($pet_info->microchip_number) ? $pet_info->microchip_number : '';
        $pref_special_notes = $pet_info && !empty($pet_info->special_notes) ? $pet_info->special_notes : '';
        $pref_medical_notes = $pet_info && !empty($pet_info->medical_notes) ? $pet_info->medical_notes : '';
        $pref_emergency_message = $pet_info && !empty($pet_info->emergency_message) ? $pet_info->emergency_message : '';

        $saved_images = array();
        if ($pet_info && !empty($pet_info->image_urls)) {
            $iu = maybe_unserialize($pet_info->image_urls);
            if (is_array($iu)) { $saved_images = array_filter($iu); }
        }

        $pref_token = $profile && !empty($profile->unique_token) ? $profile->unique_token : $this->generate_unique_token();
        $pref_status = $profile && !empty($profile->status) ? $profile->status : 'active';
        $pref_creation_date = $profile && !empty($profile->created_date) ? substr($profile->created_date, 0, 10) : current_time('Y-m-d');
        
        ob_start();
        ?>
        <div class="dog-id-customer-form-container dog-id-isolated">
            <div class="dog-id-form-header">
                <h2><?php _e('Vervollständigen Sie Ihr Haustierprofil', 'dog-id-tags'); ?></h2>
                <p class="dog-id-form-description">
                    <?php _e('Bitte geben Sie Informationen über sich und Ihr Haustier an, um Ihre DOG ID-Markenbestellung abzuschließen.', 'dog-id-tags'); ?>
                </p>
            </div>
            
            <form id="dog-id-customer-form" class="dog-id-form dog-id-isolated-form">
                <?php wp_nonce_field('dog_id_tags_nonce', 'dog_id_nonce'); ?>
                
                <input type="hidden" name="order_id" value="<?php echo esc_attr($order_id); ?>">
                <input type="hidden" name="user_id" value="<?php echo esc_attr($user_id); ?>">
                
                <!-- Personal Information Section -->
                <div class="dog-id-form-section dog-id-personal-info">
                    <h3 class="dog-id-section-title">
                        <span class="dashicons dashicons-admin-users"></span>
                        <?php _e('Persönliche Informationen', 'dog-id-tags'); ?>
                    </h3>
                    
                    <div class="dog-id-section-content">
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label for="owner_name" class="dog-id-label">
                                    <?php _e('Vollständiger Name *', 'dog-id-tags'); ?>
                                </label>
                                <input type="text" 
                                       name="owner_name" 
                                       id="owner_name" 
                                       class="dog-id-input" 
                                       value="<?php echo esc_attr($pref_owner_name); ?>"
                                       required>
                            </div>
                        </div>

                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="owner_last_name" class="dog-id-label">
                                    <?php _e('Nachname', 'dog-id-tags'); ?>
                                </label>
                                <input type="text"
                                       name="owner_last_name"
                                       id="owner_last_name"
                                       class="dog-id-input"
                                       value="<?php echo esc_attr($pref_owner_last_name); ?>">
                            </div>

                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="owner_first_name" class="dog-id-label">
                                    <?php _e('Vorname', 'dog-id-tags'); ?>
                                </label>
                                <input type="text"
                                       name="owner_first_name"
                                       id="owner_first_name"
                                       class="dog-id-input"
                                       value="<?php echo esc_attr($pref_owner_first_name); ?>">
                            </div>
                        </div>
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label for="email" class="dog-id-label">
                                    <?php _e('E-Mail-Adresse *', 'dog-id-tags'); ?>
                                </label>
                                <input type="email" 
                                       name="email" 
                                       id="email" 
                                       class="dog-id-input" 
                                       value="<?php echo esc_attr($pref_email); ?>"
                                       required>
                            </div>
                        </div>
                        
                        <!-- <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label for="address" class="dog-id-label">
                                    <?php _e('Adresse (optional)', 'dog-id-tags'); ?>
                                </label>
                                <textarea name="address" 
                                          id="address" 
                                          class="dog-id-textarea" 
                                          rows="3"
                                          placeholder="<?php esc_attr_e('Geben Sie Ihre Adresse ein...', 'dog-id-tags'); ?>"><?php echo esc_textarea($order->get_formatted_billing_address()); ?></textarea>
                            </div>
                        </div> -->

                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="owner_street" class="dog-id-label">
                                    <?php _e('Straße', 'dog-id-tags'); ?>
                                </label>
                                <input type="text"
                                       name="owner_street"
                                       id="owner_street"
                                       class="dog-id-input"
                                       value="<?php echo esc_attr($pref_street); ?>">
                            </div>

                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="owner_street_number" class="dog-id-label">
                                    <?php _e('Nr.', 'dog-id-tags'); ?>
                                </label>
                                <input type="text"
                                       name="owner_street_number"
                                       id="owner_street_number"
                                       class="dog-id-input"
                                       value="<?php echo esc_attr($pref_street_number); ?>">
                            </div>
                        </div>

                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="owner_city" class="dog-id-label">
                                    <?php _e('Stadt', 'dog-id-tags'); ?>
                                </label>
                                <input type="text"
                                       name="owner_city"
                                       id="owner_city"
                                       class="dog-id-input"
                                       value="<?php echo esc_attr($pref_city); ?>">
                            </div>

                            
                        </div>
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label class="dog-id-label">
                                    <?php _e('Telefonnummern', 'dog-id-tags'); ?>
                                </label>
                                <div id="phone-numbers-container" class="dog-id-phone-numbers">
                                    <?php if (!empty($phones)): ?>
                                        <?php foreach ($phones as $i => $ph): ?>
                                            <div class="dog-id-phone-number-item">
                                                <input type="tel" 
                                                       name="phone_numbers[]" 
                                                       class="dog-id-input dog-id-phone-input" 
                                                       value="<?php echo esc_attr($ph); ?>"
                                                       placeholder="<?php esc_attr_e('Telefonnummer', 'dog-id-tags'); ?>">
                                                <button type="button" class="dog-id-remove-phone dashicons dashicons-minus" style="<?php echo $i === 0 ? 'display:none;' : ''; ?>"></button>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="dog-id-phone-number-item">
                                            <input type="tel" 
                                                   name="phone_numbers[]" 
                                                   class="dog-id-input dog-id-phone-input" 
                                                   placeholder="<?php esc_attr_e('Telefonnummer', 'dog-id-tags'); ?>">
                                            <button type="button" class="dog-id-remove-phone dashicons dashicons-minus" style="display:none;"></button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <button type="button" id="add-phone-number" class="button dog-id-add-phone">
                                    <span class="dashicons dashicons-plus"></span>
                                    <?php _e('Telefonnummer hinzufügen', 'dog-id-tags'); ?>
                                </button>
                            </div>
                        </div>
                        
                       
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="language" class="dog-id-label">
                                    <?php _e('Sprache', 'dog-id-tags'); ?>
                                </label>
                                <select name="language" id="language" class="dog-id-select">
                                    <option value="en" <?php echo selected($pref_language, 'en', false); ?>><?php _e('Englisch', 'dog-id-tags'); ?></option>
                                    <option value="es" <?php echo selected($pref_language, 'es', false); ?>><?php _e('Spanisch', 'dog-id-tags'); ?></option>
                                    <option value="fr" <?php echo selected($pref_language, 'fr', false); ?>><?php _e('Französisch', 'dog-id-tags'); ?></option>
                                    <option value="de" <?php echo selected($pref_language, 'de', false); ?>><?php _e('Deutsch', 'dog-id-tags'); ?></option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Animal Information Section -->
                <div class="dog-id-form-section dog-id-animal-info">
                    <h3 class="dog-id-section-title">
                        <span class="dashicons dashicons-heart"></span>
                        <?php _e('Hundprofil', 'dog-id-tags'); ?>
                    </h3>
                    
                    <input type="hidden" name="product_id" value="<?php echo esc_attr(implode(',', $dog_id_products)); ?>">
                    
                    <div class="dog-id-section-content">
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="pet_name" class="dog-id-label">
                                    <?php _e('Tiername *', 'dog-id-tags'); ?>
                                </label>
                                <input type="text" 
                                       name="pet_name" 
                                       id="pet_name" 
                                       class="dog-id-input" 
                                       value="<?php echo esc_attr($pref_pet_name); ?>" 
                                       required>
                            </div>
                            
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="species" class="dog-id-label">
                                    <?php _e('Art *', 'dog-id-tags'); ?>
                                </label>
                                <select name="species" id="species" class="dog-id-select" required>
                                    <option value=""><?php _e('Art auswählen', 'dog-id-tags'); ?></option>
                                    <option value="dog" <?php echo selected($pref_species, 'dog', false); ?>><?php _e('Hund', 'dog-id-tags'); ?></option>
                                    <option value="cat" <?php echo selected($pref_species, 'cat', false); ?>><?php _e('Katze', 'dog-id-tags'); ?></option>
                                    <option value="bird" <?php echo selected($pref_species, 'bird', false); ?>><?php _e('Vogel', 'dog-id-tags'); ?></option>
                                    <option value="rabbit" <?php echo selected($pref_species, 'rabbit', false); ?>><?php _e('Kaninchen', 'dog-id-tags'); ?></option>
                                    <option value="other" <?php echo selected($pref_species, 'other', false); ?>><?php _e('Andere', 'dog-id-tags'); ?></option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="breed" class="dog-id-label">
                                    <?php _e('Rasse', 'dog-id-tags'); ?>
                                </label>
                                <input type="text" 
                                       name="breed" 
                                       id="breed" 
                                       class="dog-id-input" 
                                       value="<?php echo esc_attr($pref_breed); ?>"
                                       placeholder="<?php esc_attr_e('z. B. Golden Retriever', 'dog-id-tags'); ?>">
                            </div>
                        </div>

                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="date_of_birth" class="dog-id-label">
                                    <?php _e('Geburtsdatum', 'dog-id-tags'); ?>
                                </label>
                                <input type="date"
                                       name="date_of_birth"
                                       id="date_of_birth"
                                       class="dog-id-input"
                                       value="<?php echo esc_attr($pref_dob); ?>">
                            </div>

                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="gender" class="dog-id-label">
                                    <?php _e('Geschlecht', 'dog-id-tags'); ?>
                                </label>
                                <select name="gender" id="gender" class="dog-id-select">
                                    <option value=""><?php _e('Auswählen', 'dog-id-tags'); ?></option>
                                    <option value="male" <?php echo selected($pref_gender, 'male', false); ?>><?php _e('Männlich', 'dog-id-tags'); ?></option>
                                    <option value="female" <?php echo selected($pref_gender, 'female', false); ?>><?php _e('Weiblich', 'dog-id-tags'); ?></option>
                                    <option value="unknown" <?php echo selected($pref_gender, 'unknown', false); ?>><?php _e('Unbekannt', 'dog-id-tags'); ?></option>
                                </select>
                            </div>
                        </div>

                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="microchip_number" class="dog-id-label">
                                    <?php _e('Mikrochip-Nr', 'dog-id-tags'); ?>
                                </label>
                                <input type="text"
                                       name="microchip_number"
                                       id="microchip_number"
                                       class="dog-id-input"
                                       value="<?php echo esc_attr($pref_microchip); ?>"
                                       placeholder="<?php esc_attr_e('z. B. 978000001234567', 'dog-id-tags'); ?>">
                            </div>
                        </div>
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label for="special_notes" class="dog-id-label">
                                    <?php _e('Besondere Hinweise', 'dog-id-tags'); ?>
                                </label>
                                <textarea name="special_notes" 
                                          id="special_notes" 
                                          class="dog-id-textarea dog-id-rich-editor" 
                                          rows="4"
                                          placeholder="<?php esc_attr_e('Besondere Hinweise zu Ihrem Haustier...', 'dog-id-tags'); ?>"><?php echo esc_textarea($pref_special_notes); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label for="medical_notes" class="dog-id-label">
                                    <?php _e('Medizinische Hinweise', 'dog-id-tags'); ?>
                                </label>
                                <textarea name="medical_notes" 
                                          id="medical_notes" 
                                          class="dog-id-textarea dog-id-rich-editor" 
                                          rows="4"
                                          placeholder="<?php esc_attr_e('Medizinische Informationen, Allergien, Medikamente...', 'dog-id-tags'); ?>"><?php echo esc_textarea($pref_medical_notes); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label class="dog-id-label">
                                    <?php _e('Haustierbilder', 'dog-id-tags'); ?>
                                </label>
                                    <div id="image-upload-container" class="dog-id-image-upload">
                                    <div class="dog-id-image-preview" id="image-preview">
                                        <?php if (!empty($saved_images)): ?>
                                            <?php foreach ($saved_images as $img): ?>
                                                <?php $aid = attachment_url_to_postid($img); ?>
                                                <div class="dog-id-preview-item" data-url="<?php echo esc_attr($img); ?>" <?php echo $aid ? 'data-id="' . esc_attr($aid) . '"' : ''; ?> >
                                                    <?php $full_url = $aid ? (function_exists('wp_get_original_image_url') ? wp_get_original_image_url($aid) : wp_get_attachment_image_url($aid, 'full')) : $img; ?>
                                                    <img class="dog-id-preview-image" alt="Vorschau" src="<?php echo esc_url($img); ?>" data-full="<?php echo esc_url($full_url); ?>" />
                                                    <?php if ($aid): ?>
                                                        <button type="button" class="dog-id-remove-image dashicons dashicons-no"></button>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" id="upload-images" class="button dog-id-upload-button">
                                        <span class="dashicons dashicons-format-image"></span>
                                        <?php _e('Bilder hochladen', 'dog-id-tags'); ?>
                                    </button>
                                    <input type="file" id="image-input" multiple accept="image/*" style="display:none;">
                                    <div id="uploaded-images-data" style="display:none;">
                                        <?php if (!empty($saved_images)): ?>
                                            <?php foreach ($saved_images as $img): ?>
                                                <?php $aid = attachment_url_to_postid($img); ?>
                                                <input type="hidden" name="image_urls[]" value="<?php echo esc_attr($img); ?>" data-url="<?php echo esc_attr($img); ?>" />
                                                <?php if ($aid): ?>
                                                    <input type="hidden" name="image_ids[]" value="<?php echo esc_attr($aid); ?>" data-url="<?php echo esc_attr($img); ?>" />
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- In Case of Emergency Section -->
                <div class="dog-id-form-section dog-id-emergency-info">
                    <h3 class="dog-id-section-title">
                        <span class="dashicons dashicons-warning"></span>
                        <?php _e('Im Notfall', 'dog-id-tags'); ?>
                    </h3>
                    <div class="dog-id-section-content">
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-full">
                                <label for="emergency_message" class="dog-id-label">
                                    <?php _e('Ihre Nachricht', 'dog-id-tags'); ?>
                                </label>
                                <textarea name="emergency_message"
                                          id="emergency_message"
                                          class="dog-id-textarea"
                                          rows="3"
                                          placeholder="<?php esc_attr_e('Ihre Nachricht', 'dog-id-tags'); ?>"><?php echo esc_textarea($pref_emergency_message); ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ID Tag Information Section -->
                <div class="dog-id-form-section dog-id-idtag-info">
                    <h3 class="dog-id-section-title">
                        <span class="dashicons dashicons-tag"></span>
                        <?php _e('ID-Markeninformationen', 'dog-id-tags'); ?>
                    </h3>
                    
                    <div class="dog-id-section-content">
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="unique_token" class="dog-id-label">
                                    <?php _e('Einzigartiges Token *', 'dog-id-tags'); ?>
                                </label>
                                <div class="dog-id-token-container">
                                    <input type="text" 
                                           name="unique_token" 
                                           id="unique_token" 
                                           class="dog-id-input dog-id-token-input" 
                                           value="<?php echo esc_attr($pref_token); ?>"
                                           readonly
                                           required>
                                    <button type="button" id="regenerate-token" class="button dog-id-regenerate-token">
                                        <span class="dashicons dashicons-update"></span>
                                    </button>
                                    <button type="button" id="copy-token" class="button dog-id-copy-token">
                                        <span class="dashicons dashicons-admin-page"></span>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="status" class="dog-id-label">
                                    <?php _e('Status', 'dog-id-tags'); ?>
                                </label>
                                <select name="status" id="status" class="dog-id-select">
                                    <option value="active" <?php echo selected($pref_status, 'active', false); ?>><?php _e('Aktiv', 'dog-id-tags'); ?></option>
                                    <option value="deactivated" <?php echo selected($pref_status, 'deactivated', false); ?>><?php _e('Deaktiviert', 'dog-id-tags'); ?></option>
                                    <option value="lost" <?php echo selected($pref_status, 'lost', false); ?>><?php _e('Verloren', 'dog-id-tags'); ?></option>
                                    <option value="replaced" <?php echo selected($pref_status, 'replaced', false); ?>><?php _e('Ersetzt', 'dog-id-tags'); ?></option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="dog-id-form-row">
                            <div class="dog-id-form-field dog-id-field-half">
                                <label for="creation_date" class="dog-id-label">
                                    <?php _e('Erstellungsdatum', 'dog-id-tags'); ?>
                                </label>
                                <input type="text" 
                                       name="creation_date" 
                                       id="creation_date" 
                                       class="dog-id-input" 
                                       value="<?php echo esc_attr($pref_creation_date); ?>"
                                       readonly>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="dog-id-form-actions">
                    <button type="submit" class="button button-primary dog-id-submit-button">
                        <span class="dashicons dashicons-yes"></span>
                        <?php _e('Haustierprofil speichern', 'dog-id-tags'); ?>
                    </button>
                    
                    <button type="button" class="button button-secondary dog-id-cancel-button">
                        <?php _e('Für später überspringen', 'dog-id-tags'); ?>
                    </button>
                </div>
                
                <div id="dog-id-form-messages" class="dog-id-form-messages"></div>
            </form>
            <div id="dog-id-submission-result" class="dog-id-submission-result" style="display:none;"></div>
            
            <div class="dog-id-form-loading" style="display:none;">
                <div class="dog-id-spinner"></div>
                <p><?php _e('Ihr Haustierprofil wird gespeichert...', 'dog-id-tags'); ?></p>
            </div>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Get DOG ID products from order
     *
     * @param WC_Order $order Order object
     * @return array Array of product IDs
     */
    private function get_dog_id_products_from_order($order) {
        $product_ids = array();
        
        foreach ($order->get_items() as $item) {
            if ($this->is_dog_id_order_item($item)) {
                $product_ids[] = $item->get_product_id();
            }
        }
        
        return $product_ids;
    }
    
    /**
     * Generate unique token
     *
     * @return string Unique token
     */
    private function generate_unique_token() {
        $database = new DOG_ID_Tags_Database();
        
        do {
            $token = $this->generate_random_token();
        } while ($database->token_exists($token));
        
        return $token;
    }
    
    /**
     * Generate random token
     *
     * @return string Random token
     */
    private function generate_random_token() {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $token = '';
        
        for ($i = 0; $i < 16; $i++) {
            $token .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $token;
    }
    
    /**
     * Process completed order
     *
     * @param int $order_id Order ID
     */
    public function process_completed_order($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return;
        }
        
        // Check if order contains DOG ID products
        if (!$this->order_has_dog_id_products($order)) {
            return;
        }
        
        // Send notification email to customer
        $this->send_order_completion_email($order);
    }
    
    /**
     * Process processing order
     *
     * @param int $order_id Order ID
     */
    public function process_processing_order($order_id) {
        $order = wc_get_order($order_id);
        
        if (!$order) {
            return;
        }
        
        // Check if order contains DOG ID products
        if (!$this->order_has_dog_id_products($order)) {
            return;
        }
        
        // Add order note
        $note = __('This order contains DOG ID products. Please ensure customer has completed their pet profile information.', 'dog-id-tags');
        $order->add_order_note($note);
    }
    
    /**
     * Customer form shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string Form HTML
     */
    public function customer_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'order_id' => 0,
        ), $atts);
        
        if (empty($atts['order_id'])) {
            return '<p>' . __('No order ID specified.', 'dog-id-tags') . '</p>';
        }
        
        $order = wc_get_order($atts['order_id']);
        
        if (!$order) {
            return '<p>' . __('Invalid order ID.', 'dog-id-tags') . '</p>';
        }
        
        return $this->get_customer_form_html($order);
    }
    
    /**
     * Send order completion email
     *
     * @param WC_Order $order Order object
     */
    private function send_order_completion_email($order) {
        $email = $order->get_billing_email();
        $subject = __('Your DOG ID Order is Complete!', 'dog-id-tags');
        
        $message = sprintf(
            __('Hello!\n\nYour DOG ID order #%d has been completed.\n\nIf you haven\'t already, please complete your pet profile information to activate your DOG ID tag.\n\nThank you for choosing our service!', 'dog-id-tags'),
            $order->get_order_number()
        );
        
        wp_mail($email, $subject, $message);
    }
}
