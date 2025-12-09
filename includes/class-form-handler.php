<?php
/**
 * DOG ID Tags Form Handler Class
 *
 * @package DOG_ID_Tags
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Form Handler Class
 */
class DOG_ID_Tags_Form_Handler {
    
    /**
     * Constructor
     */
    public function __construct() {
        // Form submission handlers
        add_action('wp_ajax_dog_id_submit_form', array($this, 'handle_form_submission'));
        add_action('wp_ajax_nopriv_dog_id_submit_form', array($this, 'handle_form_submission'));
        
        // Image upload handlers
        add_action('wp_ajax_dog_id_upload_image', array($this, 'handle_image_upload'));
        add_action('wp_ajax_nopriv_dog_id_upload_image', array($this, 'handle_image_upload'));
        add_action('wp_ajax_dog_id_delete_image', array($this, 'handle_image_delete'));
        add_action('wp_ajax_nopriv_dog_id_delete_image', array($this, 'handle_image_delete'));

        // Token regeneration handler
        add_action('wp_ajax_dog_id_regenerate_token', array($this, 'regenerate_token_ajax'));
        add_action('wp_ajax_nopriv_dog_id_regenerate_token', array($this, 'regenerate_token_ajax'));
        add_action('wp_ajax_dog_id_delete_order', array($this, 'delete_order_ajax'));
        add_action('wp_ajax_nopriv_dog_id_delete_order', array($this, 'delete_order_ajax'));
        add_action('wp_ajax_dog_id_generate_qr_for_url', array($this, 'generate_qr_for_url_ajax'));
        add_action('wp_ajax_nopriv_dog_id_generate_qr_for_url', array($this, 'generate_qr_for_url_ajax'));
        
        // Add form shortcode handler
        add_shortcode('dog_id_form', array($this, 'render_form_shortcode'));

        add_action('admin_post_dog_id_send_admin_email', array($this, 'send_admin_email_post'));
    }

    public function generate_qr_for_url_ajax() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dog_id_tags_nonce')) {
            wp_send_json_error(array('message' => __('Sicherheitsprüfung fehlgeschlagen.', 'dog-id-tags')));
            wp_die();
        }
        $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : '';
        if (empty($url)) {
            wp_send_json_error(array('message' => __('Ungültige URL.', 'dog-id-tags')));
            wp_die();
        }
        $qr = new DOG_ID_Tags_QR_Generator();
        $res = $qr->generate_qr_for_url($url);
        if (!$res) {
            wp_send_json_error(array('message' => __('QR-Code konnte nicht erzeugt werden.', 'dog-id-tags')));
            wp_die();
        }
        wp_send_json_success($res);
        wp_die();
    }

    public function delete_order_ajax() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dog_id_tags_nonce')) {
            wp_send_json_error(array('message' => __('Sicherheitsprüfung fehlgeschlagen.', 'dog-id-tags')));
            wp_die();
        }
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Bitte melden Sie sich zuerst an.', 'dog-id-tags')));
            wp_die();
        }
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        if ($order_id <= 0) {
            wp_send_json_error(array('message' => __('Ungültige Bestell-ID.', 'dog-id-tags')));
            wp_die();
        }
        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error(array('message' => __('Bestellung nicht gefunden.', 'dog-id-tags')));
            wp_die();
        }
        if ((int)$order->get_user_id() !== (int)get_current_user_id()) {
            wp_send_json_error(array('message' => __('Nicht berechtigt, diese Bestellung zu löschen.', 'dog-id-tags')));
            wp_die();
        }
        $db = new DOG_ID_Tags_Database();
        $profiles = method_exists($db, 'get_profiles_by_order_id') ? $db->get_profiles_by_order_id($order_id) : array();
        if (empty($profiles)) {
            $meta_id = intval(get_post_meta($order_id, '_dog_id_profile_id', true));
            if ($meta_id > 0) {
                $profiles = array((object)array('id' => $meta_id));
            }
        }
        foreach ((array)$profiles as $p) {
            if (!empty($p) && isset($p->id)) {
                if (method_exists($db, 'delete_profile_cascade')) {
                    $db->delete_profile_cascade(intval($p->id));
                }
            }
        }
        delete_post_meta($order_id, '_dog_id_profile_id');
        wp_trash_post($order_id);
        update_post_meta($order_id, '_dog_id_deleted', 1);
        wp_send_json_success(array('deleted' => true));
        wp_die();
    }
    
    /**
     * Handle form submission
     */
    public function handle_form_submission() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dog_id_tags_nonce')) {
            wp_send_json_error(array('message' => __('Sicherheitsprüfung fehlgeschlagen.', 'dog-id-tags')));
            wp_die();
        }
        
        // Get form data
        $form_data = isset($_POST['form_data']) ? $_POST['form_data'] : array();
        
        if (empty($form_data)) {
            wp_send_json_error(array('message' => __('Keine Formulardaten empfangen.', 'dog-id-tags')));
            wp_die();
        }
        
        // Parse form data
        parse_str($form_data, $data);
        
        // Validate required fields
        $validation_result = $this->validate_form_data($data);
        
        if (!$validation_result['valid']) {
            wp_send_json_error(array(
                'message' => __('Bitte füllen Sie alle Pflichtfelder aus.', 'dog-id-tags'),
                'errors' => $validation_result['errors']
            ));
            wp_die();
        }
        
        // Process form data
        $result = $this->process_form_data($data);
        
        if ($result['success']) {
            wp_send_json_success(array(
                'message' => __('Formular erfolgreich übermittelt!', 'dog-id-tags'),
                'profile_id' => $result['profile_id'],
                'redirect_url' => $result['redirect_url'],
                'qr_code_image' => isset($result['qr_code_image']) ? $result['qr_code_image'] : ''
            ));
        } else {
            wp_send_json_error(array('message' => $result['message']));
        }
        
        wp_die();
    }
    
    /**
     * Validate form data
     *
     * @param array $data Form data
     * @return array Validation result
     */
    private function validate_form_data($data) {
        $errors = array();
        $valid = true;
        
        // Validate personal information
        if (empty($data['owner_first_name'])) {
            $errors['owner_first_name'] = __('First name is required.', 'dog-id-tags');
            $valid = false;
        }
        if (empty($data['owner_last_name'])) {
            $errors['owner_last_name'] = __('Last name is required.', 'dog-id-tags');
            $valid = false;
        }
        
        if (empty($data['email'])) {
            $errors['email'] = __('Email address is required.', 'dog-id-tags');
            $valid = false;
        } elseif (!is_email($data['email'])) {
            $errors['email'] = __('Please enter a valid email address.', 'dog-id-tags');
            $valid = false;
        }
        
        if (!empty($data['owner_phone'])) {
            if (!$this->validate_phone_number($data['owner_phone'])) {
                $errors['owner_phone'] = __('Please enter a valid phone number.', 'dog-id-tags');
                $valid = false;
            }
        }

        if (!empty($data['phone_numbers'])) {
            $phone_numbers = is_array($data['phone_numbers']) ? $data['phone_numbers'] : array($data['phone_numbers']);
            foreach ($phone_numbers as $phone) {
                if (!empty($phone) && !$this->validate_phone_number($phone)) {
                    $errors['phone_numbers'] = __('Please enter valid phone numbers.', 'dog-id-tags');
                    $valid = false;
                    break;
                }
            }
        }
        
        // Validate animal information
        if (empty($data['pet_name'])) {
            $errors['pet_name'] = __('Pet name is required.', 'dog-id-tags');
            $valid = false;
        }
        
        if (empty($data['species'])) {
            $errors['species'] = __('Species is required.', 'dog-id-tags');
            $valid = false;
        }
        
        // Validate ID tag information
        if (empty($data['unique_token'])) {
            $errors['unique_token'] = __('Unique token is required.', 'dog-id-tags');
            $valid = false;
        }
        
        return array(
            'valid' => $valid,
            'errors' => $errors
        );
    }
    
    /**
     * Validate phone number
     *
     * @param string $phone Phone number
     * @return bool True if valid, false otherwise
     */
    private function validate_phone_number($phone) {
        // Remove all non-digit characters
        $phone = preg_replace('/\D/', '', $phone);
        
        // Check if phone number has at least 10 digits
        return strlen($phone) >= 10;
    }

    /**
     * AJAX: Regenerate unique token
     */
    public function regenerate_token_ajax() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dog_id_tags_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'dog-id-tags')));
        }

        try {
            $database = new DOG_ID_Tags_Database();

            $token = '';
            $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            do {
                $token = '';
                for ($i = 0; $i < 16; $i++) {
                    $token .= $characters[rand(0, strlen($characters) - 1)];
                }
            } while ($database->token_exists($token));

            wp_send_json_success(array('token' => $token));
        } catch (Exception $e) {
            wp_send_json_error(array('message' => __('Fehler beim Neugenerieren des Tokens', 'dog-id-tags')));
        }
    }
    
    /**
     * Process form data
     *
     * @param array $data Form data
     * @return array Processing result
     */
    private function process_form_data($data) {
        global $wpdb;
        
        try {
            $database = new DOG_ID_Tags_Database();
            
            // Start transaction
            $wpdb->query('START TRANSACTION');
            
            $order_id = isset($data['order_id']) ? intval($data['order_id']) : 0;
            $user_id = isset($data['user_id']) ? intval($data['user_id']) : get_current_user_id();
            $product_id = isset($data['product_id']) ? intval($data['product_id']) : 0;
            $submitted_token = sanitize_text_field($data['unique_token']);
            $status_val = isset($data['status']) ? sanitize_text_field($data['status']) : 'active';

            $existing_profile = null;
            $saved_profile_id = $order_id ? intval(get_post_meta($order_id, '_dog_id_profile_id', true)) : 0;
            if ($saved_profile_id) {
                $existing_profile = $database->get_pet_profile($saved_profile_id);
            }
            if (!$existing_profile && $order_id) {
                $by_order = $database->get_profiles_by_order_id($order_id);
                if (!empty($by_order)) { $existing_profile = $by_order[0]; }
            }
            if (!$existing_profile && !empty($submitted_token)) {
                $existing_profile = $database->get_pet_profile_by_token($submitted_token);
            }

            if ($existing_profile) {
                $profile_id = intval($existing_profile->id);
                $new_token = $submitted_token;
                if (!empty($new_token) && $new_token !== $existing_profile->unique_token) {
                    if ($database->token_exists($new_token)) {
                        $new_token = $database->generate_unique_token();
                    }
                } else {
                    $new_token = $existing_profile->unique_token;
                }
                $database->update_pet_profile($profile_id, array(
                    'order_id' => $order_id,
                    'user_id' => $user_id,
                    'product_id' => $product_id,
                    'unique_token' => $new_token,
                    'status' => $status_val,
                ));
            } else {
                $profile_data = array(
                    'order_id' => $order_id,
                    'user_id' => $user_id,
                    'product_id' => $product_id,
                    'unique_token' => $submitted_token,
                    'status' => $status_val,
                );
                $profile_id = $database->insert_pet_profile($profile_data);
                if (!$profile_id) {
                    throw new Exception(__('Failed to create pet profile.', 'dog-id-tags'));
                }
            }

            // Prepare owner data
            // Compute full name from first/last if not provided
            $computed_full_name = trim(
                (isset($data['owner_first_name']) ? sanitize_text_field($data['owner_first_name']) : '') . ' ' .
                (isset($data['owner_last_name']) ? sanitize_text_field($data['owner_last_name']) : '')
            );

            $owner_data = array(
                'profile_id' => $profile_id,
                'owner_name' => isset($data['owner_name']) && $data['owner_name'] !== '' ? sanitize_text_field($data['owner_name']) : $computed_full_name,
                'first_name' => isset($data['owner_first_name']) ? sanitize_text_field($data['owner_first_name']) : '',
                'last_name' => isset($data['owner_last_name']) ? sanitize_text_field($data['owner_last_name']) : '',
                'street' => isset($data['owner_street']) ? sanitize_text_field($data['owner_street']) : '',
                'street_number' => isset($data['owner_street_number']) ? sanitize_text_field($data['owner_street_number']) : '',
                'city' => isset($data['owner_city']) ? sanitize_text_field($data['owner_city']) : '',
                'phone' => isset($data['owner_phone']) ? sanitize_text_field($data['owner_phone']) : '',
                'address' => isset($data['address']) ? sanitize_textarea_field($data['address']) : '',
                'phone_numbers' => isset($data['phone_numbers']) ? (array)$data['phone_numbers'] : array(),
                'email' => sanitize_email($data['email']),
                'language' => isset($data['language']) ? sanitize_text_field($data['language']) : 'en',
            );
            

//             print_r( $owner_data );
// exit;
            $database->update_owner_info($profile_id, $owner_data);

             
            // Prepare pet data
            $pet_data = array(
                'profile_id' => $profile_id,
                'pet_name' => sanitize_text_field($data['pet_name']),
                'species' => sanitize_text_field($data['species']),
                'breed' => isset($data['breed']) ? sanitize_text_field($data['breed']) : '',
                'date_of_birth' => isset($data['date_of_birth']) ? sanitize_text_field($data['date_of_birth']) : '',
                'gender' => isset($data['gender']) ? sanitize_text_field($data['gender']) : '',
                'microchip_number' => isset($data['microchip_number']) ? sanitize_text_field($data['microchip_number']) : '',
                'emergency_message' => isset($data['emergency_message']) ? sanitize_textarea_field($data['emergency_message']) : '',
                'special_notes' => isset($data['special_notes']) ? sanitize_textarea_field($data['special_notes']) : '',
                'medical_notes' => isset($data['medical_notes']) ? sanitize_textarea_field($data['medical_notes']) : '',
                'image_urls' => isset($data['image_urls']) ? (array)$data['image_urls'] : array(),
            );


            
            
            $database->update_pet_info($profile_id, $pet_data);

            // Generate QR code
            $qr_generator = new DOG_ID_Tags_QR_Generator();
            $qr_generator->regenerate_qr_code($profile_id);
            $qr_image = $qr_generator->get_qr_image($profile_id);

            // Commit transaction
            $wpdb->query('COMMIT');
            
            // Send confirmation email
            $this->send_confirmation_email($data['email'], $profile_id, $data['unique_token'], $order_id);

            $this->send_admin_submission_email($order_id, $profile_id, $owner_data, $pet_data);
            
            // Determine redirect URL
            $redirect_url = $this->get_redirect_url($profile_id);
            
            if ($order_id) {
                $order_obj = function_exists('wc_get_order') ? wc_get_order($order_id) : null;
                if ($order_obj) {
                    $order_obj->update_meta_data('_dog_id_profile_id', $profile_id);
                    if (method_exists($order_obj, 'save')) { $order_obj->save(); }
                } else {
                    update_post_meta($order_id, '_dog_id_profile_id', $profile_id);
                }
            }
            
            return array(
                'success' => true,
                'profile_id' => $profile_id,
                'redirect_url' => $redirect_url,
                'qr_code_image' => $qr_image ? $qr_image : ''
            );
            
        } catch (Exception $e) {
            // Rollback transaction
            $wpdb->query('ROLLBACK');
            
            return array(
                'success' => false,
                'message' => $e->getMessage()
            );
        }
    }

    private function send_admin_submission_email($order_id, $profile_id, $owner_data = null, $pet_data = null) {
        $admin_email = get_option('dog_id_admin_email', get_option('admin_email'));
        if (!$admin_email) { return; }
        $order = $order_id ? wc_get_order($order_id) : null;
        $db = new DOG_ID_Tags_Database();
        $profile = $db->get_pet_profile($profile_id);
        $owner = $owner_data ?: $db->get_owner_info($profile_id);
        $pet = $pet_data ?: $db->get_pet_info($profile_id);
        $qr = new DOG_ID_Tags_QR_Generator();
        $attach = $qr->save_qr_attachment($profile_id);
        $page_id = intval(get_option('dog_id_pet_profile_page', 0));
        $profile_url = ($profile && !empty($profile->unique_token)) ? ($page_id ? add_query_arg('token', $profile->unique_token, get_permalink($page_id)) : home_url('/dog-profile/' . $profile->unique_token)) : '';
        $template = DOG_ID_TAGS_PLUGIN_DIR . 'emails/admin-dog-id-submission.php';
        ob_start();
        include $template;
        $html = ob_get_clean();
        $headers = array('Content-Type: text/html; charset=UTF-8');
        $subject = sprintf(__('DOG ID Submission Received for Order #%d', 'dog-id-tags'), $order ? $order->get_order_number() : 0);
        $attachments = array();
        if (is_array($attach) && isset($attach['path']) && file_exists($attach['path'])) { $attachments[] = $attach['path']; }
        wp_mail($admin_email, $subject, $html, $headers, $attachments);
    }

    public function send_admin_email_post() {
        if (!current_user_can('manage_woocommerce')) { wp_die(__('Access denied', 'dog-id-tags')); }
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'dog_id_tags_admin_nonce')) { wp_die(__('Security check failed.', 'dog-id-tags')); }
        $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
        $profile_id = $order_id ? intval(get_post_meta($order_id, '_dog_id_profile_id', true)) : 0;
        if ($order_id && $profile_id) {
            $this->send_admin_submission_email($order_id, $profile_id);
        }
        $redirect = wp_get_referer() ?: admin_url('edit.php?post_type=shop_order');
        wp_safe_redirect($redirect);
        exit;
    }
    
    /**
     * Handle image upload
     */
    public function handle_image_upload() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dog_id_tags_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'dog-id-tags')));
            wp_die();
        }
        
        // Check if file was uploaded
        if (empty($_FILES['image'])) {
            wp_send_json_error(array('message' => __('No image file uploaded.', 'dog-id-tags')));
            wp_die();
        }
        
        $uploaded_file = $_FILES['image'];
        
        // Check for upload errors
        if ($uploaded_file['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(array('message' => __('File upload error.', 'dog-id-tags')));
            wp_die();
        }
        
        // Validate file type
        $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif');
        $file_info = wp_check_filetype($uploaded_file['name']);
        
        if (!in_array($file_info['type'], $allowed_types)) {
            wp_send_json_error(array('message' => __('Invalid file type. Only JPG, PNG, and GIF images are allowed.', 'dog-id-tags')));
            wp_die();
        }
        
        // Handle the upload
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        
        // Set upload directory
        add_filter('upload_dir', array($this, 'custom_upload_dir'));
        
        // Handle the upload
        $attachment_id = media_handle_upload('image', 0);
        
        // Remove custom upload directory filter
        remove_filter('upload_dir', array($this, 'custom_upload_dir'));
        
        if (is_wp_error($attachment_id)) {
            wp_send_json_error(array('message' => $attachment_id->get_error_message()));
            wp_die();
        }
        
        // Get attachment URL
        $image_url = wp_get_attachment_url($attachment_id);
        
        wp_send_json_success(array(
            'attachment_id' => $attachment_id,
            'image_url' => $image_url,
            'message' => __('Bild erfolgreich hochgeladen!', 'dog-id-tags')
        ));
        
        wp_die();
    }

    /**
     * Handle image delete
     */
    public function handle_image_delete() {
        // Verify nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'dog_id_tags_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed.', 'dog-id-tags')));
            wp_die();
        }

        $attachment_id = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : 0;
        if ($attachment_id <= 0) {
            wp_send_json_error(array('message' => __('Invalid attachment ID.', 'dog-id-tags')));
            wp_die();
        }

        // Ensure this is in our plugin uploads directory for safety
        $url = wp_get_attachment_url($attachment_id);
        if (!$url || strpos($url, '/dog-id-tags/') === false) {
            wp_send_json_error(array('message' => __('Not allowed to delete this image.', 'dog-id-tags')));
            wp_die();
        }

        $deleted = wp_delete_attachment($attachment_id, true);
        if ($deleted) {
            wp_send_json_success(array('deleted' => true));
        } else {
            wp_send_json_error(array('message' => __('Failed to delete image.', 'dog-id-tags')));
        }

        wp_die();
    }
    
    /**
     * Custom upload directory for pet images
     *
     * @param array $uploads Upload directory data
     * @return array Modified upload directory data
     */
    public function custom_upload_dir($uploads) {
        $uploads['subdir'] = '/dog-id-tags' . $uploads['subdir'];
        $uploads['path'] = $uploads['basedir'] . $uploads['subdir'];
        $uploads['url'] = $uploads['baseurl'] . $uploads['subdir'];
        
        return $uploads;
    }
    
    /**
     * Send confirmation email
     *
     * @param string $email Recipient email
     * @param int $profile_id Profile ID
     * @param string $token Unique token
     */
    private function send_confirmation_email($email, $profile_id, $token, $order_id = 0) {
        $subject = __('Your Pet ID Profile Has Been Created', 'dog-id-tags');
        $profile_url = $this->build_profile_url($token);
        $db = new DOG_ID_Tags_Database();
        $pet = $db->get_pet_info($profile_id);
        $order = ($order_id && function_exists('wc_get_order')) ? wc_get_order($order_id) : null;
        $update_url = '';
        if ($order) {
            if (method_exists($order, 'get_checkout_order_received_url')) {
                $update_url = $order->get_checkout_order_received_url();
            } else {
                if (function_exists('wc_get_endpoint_url') && function_exists('wc_get_page_permalink')) {
                    $update_url = add_query_arg('key', $order->get_order_key(), wc_get_endpoint_url('order-received', $order_id, wc_get_page_permalink('checkout')));
                }
            }
        }
        $headers = array('Content-Type: text/html; charset=UTF-8');
        $message =
            '<html>' .
            '<body style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Arial, sans-serif; color:#2d3748; line-height:1.6;">' .
            '<div style="max-width:600px;margin:0 auto;padding:24px;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;">' .
            '<h2 style="margin:0 0 12px;color:#1a202c;font-size:20px;">' . esc_html($subject) . '</h2>' .
            '<p style="margin:0 0 16px;">' . esc_html(__('Hello!', 'dog-id-tags')) . '</p>' .
            '<p style="margin:0 0 20px;">' . esc_html(__('Your pet ID profile has been successfully created.', 'dog-id-tags')) . '</p>' .
            '<table style="width:100%;border-collapse:collapse;">' .
            '<tbody>' .
            '<tr>' .
            '<th style="text-align:left;padding:10px;border:1px solid #e2e8f0;background:#f8fafc;">' . esc_html(__('Profile URL', 'dog-id-tags')) . '</th>' .
            '<td style="padding:10px;border:1px solid #e2e8f0;"><a href="' . esc_url($profile_url) . '" style="color:#2563eb;text-decoration:none;">' . esc_html($profile_url) . '</a></td>' .
            '</tr>' .
            '<tr>' .
            '<th style="text-align:left;padding:10px;border:1px solid #e2e8f0;background:#f8fafc;">' . esc_html(__('Pet Name', 'dog-id-tags')) . '</th>' .
            '<td style="padding:10px;border:1px solid #e2e8f0;">' . esc_html(isset($pet->pet_name) ? $pet->pet_name : '') . '</td>' .
            '</tr>' .
            '<tr>' .
            '<th style="text-align:left;padding:10px;border:1px solid #e2e8f0;background:#f8fafc;">' . esc_html(__('Species', 'dog-id-tags')) . '</th>' .
            '<td style="padding:10px;border:1px solid #e2e8f0;">' . esc_html(isset($pet->species) ? ucfirst($pet->species) : '') . '</td>' .
            '</tr>' .
            '<tr>' .
            '<th style="text-align:left;padding:10px;border:1px solid #e2e8f0;background:#f8fafc;">' . esc_html(__('Breed', 'dog-id-tags')) . '</th>' .
            '<td style="padding:10px;border:1px solid #e2e8f0;">' . esc_html(isset($pet->breed) ? $pet->breed : '') . '</td>' .
            '</tr>' .
            '<tr>' .
            '<th style="text-align:left;padding:10px;border:1px solid #e2e8f0;background:#f8fafc;">' . esc_html(__('Gender', 'dog-id-tags')) . '</th>' .
            '<td style="padding:10px;border:1px solid #e2e8f0;">' . esc_html(isset($pet->gender) ? ucfirst($pet->gender) : '') . '</td>' .
            '</tr>' .
            '<tr>' .
            '<th style="text-align:left;padding:10px;border:1px solid #e2e8f0;background:#f8fafc;">' . esc_html(__('Microchip No', 'dog-id-tags')) . '</th>' .
            '<td style="padding:10px;border:1px solid #e2e8f0;">' . esc_html(isset($pet->microchip_number) ? $pet->microchip_number : '') . '</td>' .
            '</tr>' .
            '<tr>' .
            '<th style="text-align:left;padding:10px;border:1px solid #e2e8f0;background:#f8fafc;">' . esc_html(__('Date of Birth', 'dog-id-tags')) . '</th>' .
            '<td style="padding:10px;border:1px solid #e2e8f0;">' . esc_html(isset($pet->date_of_birth) ? $pet->date_of_birth : '') . '</td>' .
            '</tr>' .
            '</tbody>' .
            '</table>' .
            ($update_url ? ('<div style="margin-top:16px;">' .
                '<a href="' . esc_url($update_url) . '" style="display:inline-block;padding:10px 16px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:6px;">' . esc_html(__('Edit Details', 'dog-id-tags')) . '</a>' .
            '</div>') : '') .
            '<p style="margin:20px 0 0;">' . esc_html(__('Thank you for choosing our service!', 'dog-id-tags')) . '</p>' .
            '</div>' .
            '</body>' .
            '</html>';
        wp_mail($email, $subject, $message, $headers);
    }
    
    /**
     * Get redirect URL after form submission
     *
     * @param int $profile_id Profile ID
     * @return string Redirect URL
     */
    private function get_redirect_url($profile_id) {
        $database = new DOG_ID_Tags_Database();
        $profile = $database->get_pet_profile($profile_id);
        
        if ($profile) {
            return $this->build_profile_url($profile->unique_token);
        }
        
        return home_url('/my-account/');
    }

    private function build_profile_url($token) {
        $page_id = intval(get_option('dog_id_pet_profile_page', 0));
        if ($page_id) {
            return add_query_arg('token', $token, get_permalink($page_id));
        }
        return home_url('/dog-profile/' . $token);
    }
    
    /**
     * Render form shortcode
     */
    public function render_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'order_id' => 0,
        ), $atts);
        
        if (empty($atts['order_id'])) {
            return '<p>' . __('No order ID provided.', 'dog-id-tags') . '</p>';
        }
        
        $order = wc_get_order($atts['order_id']);
        
        if (!$order) {
            return '<p>' . __('Invalid order ID.', 'dog-id-tags') . '</p>';
        }
        
        if (!$this->order_has_dog_id_products($order)) {
            return '<p>' . __('This order does not contain DOG ID products.', 'dog-id-tags') . '</p>';
        }
        
        return $this->get_customer_form_html($order);
    }
}
