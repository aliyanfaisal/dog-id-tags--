<?php
/**
 * DOG ID Tags Database Class
 *
 * @package DOG_ID_Tags
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Database Class
 */
class DOG_ID_Tags_Database {
    
    /**
     * Database version
     *
     * @var string
     */
    private $db_version = '1.2.0';
    
    public function __construct() {
        $this->maybe_upgrade();
    }

    private function maybe_upgrade() {
        $current = get_option('dog_id_tags_db_version', '1.0.0');
        if (version_compare($current, $this->db_version, '<')) {
            $this->create_tables();
        }
    }
    
    public function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Pet profiles table
        $table_pet_profiles = $wpdb->prefix . 'dog_id_pet_profiles';
        $sql_pet_profiles = "CREATE TABLE $table_pet_profiles (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            order_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            product_id bigint(20) NOT NULL,
            unique_token varchar(32) NOT NULL,
            status varchar(20) DEFAULT 'active',
            created_date datetime DEFAULT CURRENT_TIMESTAMP,
            updated_date datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_token (unique_token),
            KEY order_id (order_id),
            KEY user_id (user_id),
            KEY product_id (product_id)
        ) $charset_collate;";
        
        // Pet information table
        $table_pet_info = $wpdb->prefix . 'dog_id_pet_info';
        $sql_pet_info = "CREATE TABLE $table_pet_info (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            profile_id bigint(20) NOT NULL,
            pet_name varchar(100) NOT NULL,
            species varchar(50) NOT NULL,
            breed varchar(100),
            date_of_birth varchar(20),
            gender varchar(20),
            microchip_number varchar(100),
            special_notes text,
            medical_notes text,
            image_urls text,
            emergency_message text,
            PRIMARY KEY (id),
            KEY profile_id (profile_id)
        ) $charset_collate;";
        
        // Owner information table
        $table_owner_info = $wpdb->prefix . 'dog_id_owner_info';
        $sql_owner_info = "CREATE TABLE $table_owner_info (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            profile_id bigint(20) NOT NULL,
            owner_name varchar(100) NOT NULL,
            first_name varchar(100),
            last_name varchar(100),
            street varchar(200),
            street_number varchar(50),
            city varchar(100),
            phone varchar(50),
            address text,
            phone_numbers text,
            email varchar(100) NOT NULL,
            language varchar(10) DEFAULT 'en',
            PRIMARY KEY (id),
            KEY profile_id (profile_id)
        ) $charset_collate;";
        
        // QR codes table
        $table_qr_codes = $wpdb->prefix . 'dog_id_qr_codes';
        $sql_qr_codes = "CREATE TABLE $table_qr_codes (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            profile_id bigint(20) NOT NULL,
            qr_code_data text NOT NULL,
            qr_code_image text,
            qr_code_format varchar(10) DEFAULT 'png',
            generated_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY profile_id (profile_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        dbDelta($sql_pet_profiles);
        dbDelta($sql_pet_info);
        dbDelta($sql_owner_info);
        dbDelta($sql_qr_codes);
        
        // Store database version
        update_option('dog_id_tags_db_version', $this->db_version);
    }
    
    /**
     * Insert pet profile
     *
     * @param array $data Profile data
     * @return int|bool Profile ID on success, false on failure
     */
    public function insert_pet_profile($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        
        $insert_data = array(
            'order_id' => isset($data['order_id']) ? intval($data['order_id']) : 0,
            'user_id' => isset($data['user_id']) ? intval($data['user_id']) : 0,
            'product_id' => isset($data['product_id']) ? intval($data['product_id']) : 0,
            'unique_token' => isset($data['unique_token']) ? sanitize_text_field($data['unique_token']) : $this->generate_unique_token(),
            'status' => isset($data['status']) ? sanitize_text_field($data['status']) : 'active',
        );
        
        $result = $wpdb->insert($table, $insert_data);
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Insert pet information
     *
     * @param array $data Pet data
     * @return int|bool Pet info ID on success, false on failure
     */
    public function insert_pet_info($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_info';
        
        $insert_data = array(
            'profile_id' => isset($data['profile_id']) ? intval($data['profile_id']) : 0,
            'pet_name' => isset($data['pet_name']) ? sanitize_text_field($data['pet_name']) : '',
            'species' => isset($data['species']) ? sanitize_text_field($data['species']) : '',
            'breed' => isset($data['breed']) ? sanitize_text_field($data['breed']) : '',
            'date_of_birth' => isset($data['date_of_birth']) ? sanitize_text_field($data['date_of_birth']) : '',
            'gender' => isset($data['gender']) ? sanitize_text_field($data['gender']) : '',
            'microchip_number' => isset($data['microchip_number']) ? sanitize_text_field($data['microchip_number']) : '',
            'special_notes' => isset($data['special_notes']) ? sanitize_textarea_field($data['special_notes']) : '',
            'medical_notes' => isset($data['medical_notes']) ? sanitize_textarea_field($data['medical_notes']) : '',
            'image_urls' => isset($data['image_urls']) ? maybe_serialize($data['image_urls']) : '',
            'emergency_message' => isset($data['emergency_message']) ? sanitize_textarea_field($data['emergency_message']) : '',
        );
        
        $result = $wpdb->insert($table, $insert_data);
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Insert owner information
     *
     * @param array $data Owner data
     * @return int|bool Owner info ID on success, false on failure
     */
    public function insert_owner_info($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_owner_info';
        
        $insert_data = array(
            'profile_id' => isset($data['profile_id']) ? intval($data['profile_id']) : 0,
            'owner_name' => isset($data['owner_name']) ? sanitize_text_field($data['owner_name']) : '',
            'first_name' => isset($data['first_name']) ? sanitize_text_field($data['first_name']) : '',
            'last_name' => isset($data['last_name']) ? sanitize_text_field($data['last_name']) : '',
            'street' => isset($data['street']) ? sanitize_text_field($data['street']) : '',
            'street_number' => isset($data['street_number']) ? sanitize_text_field($data['street_number']) : '',
            'city' => isset($data['city']) ? sanitize_text_field($data['city']) : '',
            'phone' => isset($data['phone']) ? sanitize_text_field($data['phone']) : '',
            'address' => isset($data['address']) ? sanitize_textarea_field($data['address']) : '',
            'phone_numbers' => isset($data['phone_numbers']) ? maybe_serialize($data['phone_numbers']) : '',
            'email' => isset($data['email']) ? sanitize_email($data['email']) : '',
            'language' => isset($data['language']) ? sanitize_text_field($data['language']) : 'en',
        );
        
        $result = $wpdb->insert($table, $insert_data);
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Insert QR code data
     *
     * @param array $data QR code data
     * @return int|bool QR code ID on success, false on failure
     */
    public function insert_qr_code($data) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_qr_codes';
        
        $insert_data = array(
            'profile_id' => isset($data['profile_id']) ? intval($data['profile_id']) : 0,
            'qr_code_data' => isset($data['qr_code_data']) ? sanitize_textarea_field($data['qr_code_data']) : '',
            'qr_code_image' => isset($data['qr_code_image']) ? sanitize_textarea_field($data['qr_code_image']) : '',
            'qr_code_format' => isset($data['qr_code_format']) ? sanitize_text_field($data['qr_code_format']) : 'png',
        );
        
        $result = $wpdb->insert($table, $insert_data);
        
        if ($result) {
            return $wpdb->insert_id;
        }
        
        return false;
    }
    
    /**
     * Get pet profile by ID
     *
     * @param int $profile_id Profile ID
     * @return object|null Profile object or null
     */
    public function get_pet_profile($profile_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d",
            $profile_id
        ));
    }
    
    /**
     * Get pet profile by unique token
     *
     * @param string $token Unique token
     * @return object|null Profile object or null
     */
    public function get_pet_profile_by_token($token) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE unique_token = %s",
            $token
        ));
    }
    
    /**
     * Get pet information by profile ID
     *
     * @param int $profile_id Profile ID
     * @return object|null Pet info object or null
     */
    public function get_pet_info($profile_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_info';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE profile_id = %d",
            $profile_id
        ));
    }
    
    /**
     * Get owner information by profile ID
     *
     * @param int $profile_id Profile ID
     * @return object|null Owner info object or null
     */
    public function get_owner_info($profile_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_owner_info';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE profile_id = %d",
            $profile_id
        ));
    }
    
    /**
     * Get QR code by profile ID
     *
     * @param int $profile_id Profile ID
     * @return object|null QR code object or null
     */
    public function get_qr_code($profile_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_qr_codes';
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE profile_id = %d ORDER BY id DESC LIMIT 1",
            $profile_id
        ));
    }
    
    /**
     * Get all profiles for a user
     *
     * @param int $user_id User ID
     * @return array Array of profile objects
     */
    public function get_user_profiles($user_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d ORDER BY created_date DESC",
            $user_id
        ));
    }

    public function get_profiles_by_order_id($order_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE order_id = %d",
            $order_id
        ));
    }

    public function delete_profile_cascade($profile_id) {
        global $wpdb;
        $pid = intval($profile_id);
        $table_pet = $wpdb->prefix . 'dog_id_pet_info';
        $table_owner = $wpdb->prefix . 'dog_id_owner_info';
        $table_qr = $wpdb->prefix . 'dog_id_qr_codes';
        $table_profiles = $wpdb->prefix . 'dog_id_pet_profiles';
        $wpdb->delete($table_pet, array('profile_id' => $pid), array('%d'));
        $wpdb->delete($table_owner, array('profile_id' => $pid), array('%d'));
        $wpdb->delete($table_qr, array('profile_id' => $pid), array('%d'));
        $wpdb->delete($table_profiles, array('id' => $pid), array('%d'));
        return true;
    }

    public function update_pet_profile($profile_id, $fields) {
        global $wpdb;
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        $update = array();
        $formats = array();
        if (isset($fields['unique_token'])) {
            $update['unique_token'] = sanitize_text_field($fields['unique_token']);
            $formats[] = '%s';
        }
        if (isset($fields['status'])) {
            $update['status'] = sanitize_text_field($fields['status']);
            $formats[] = '%s';
        }
        if (isset($fields['product_id'])) {
            $update['product_id'] = intval($fields['product_id']);
            $formats[] = '%d';
        }
        if (isset($fields['order_id'])) {
            $update['order_id'] = intval($fields['order_id']);
            $formats[] = '%d';
        }
        if (isset($fields['user_id'])) {
            $update['user_id'] = intval($fields['user_id']);
            $formats[] = '%d';
        }
        if (empty($update)) {
            return true;
        }
        $result = $wpdb->update(
            $table,
            $update,
            array('id' => intval($profile_id)),
            $formats,
            array('%d')
        );
        return $result !== false;
    }

    public function update_owner_info($profile_id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'dog_id_owner_info';
        $existing = $wpdb->get_row($wpdb->prepare("SELECT id FROM $table WHERE profile_id = %d", intval($profile_id)));
        $update_data = array(
            'owner_name' => isset($data['owner_name']) ? sanitize_text_field($data['owner_name']) : '',
            'first_name' => isset($data['first_name']) ? sanitize_text_field($data['first_name']) : '',
            'last_name' => isset($data['last_name']) ? sanitize_text_field($data['last_name']) : '',
            'street' => isset($data['street']) ? sanitize_text_field($data['street']) : '',
            'street_number' => isset($data['street_number']) ? sanitize_text_field($data['street_number']) : '',
            'city' => isset($data['city']) ? sanitize_text_field($data['city']) : '',
            'phone' => isset($data['phone']) ? sanitize_text_field($data['phone']) : '',
            'address' => isset($data['address']) ? sanitize_textarea_field($data['address']) : '',
            'phone_numbers' => isset($data['phone_numbers']) ? maybe_serialize($data['phone_numbers']) : '',
            'email' => isset($data['email']) ? sanitize_email($data['email']) : '',
            'language' => isset($data['language']) ? sanitize_text_field($data['language']) : 'en',
        );
        if ($existing) {
            $result = $wpdb->update(
                $table,
                $update_data,
                array('profile_id' => intval($profile_id)),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
            return $result !== false;
        }
        $update_data['profile_id'] = intval($profile_id);
        return $wpdb->insert($table, $update_data) !== false;
    }

    public function update_pet_info($profile_id, $data) {
        global $wpdb;
        $table = $wpdb->prefix . 'dog_id_pet_info';
        $existing = $wpdb->get_row($wpdb->prepare("SELECT id FROM $table WHERE profile_id = %d", intval($profile_id)));
        $update_data = array(
            'pet_name' => isset($data['pet_name']) ? sanitize_text_field($data['pet_name']) : '',
            'species' => isset($data['species']) ? sanitize_text_field($data['species']) : '',
            'breed' => isset($data['breed']) ? sanitize_text_field($data['breed']) : '',
            'date_of_birth' => isset($data['date_of_birth']) ? sanitize_text_field($data['date_of_birth']) : '',
            'gender' => isset($data['gender']) ? sanitize_text_field($data['gender']) : '',
            'microchip_number' => isset($data['microchip_number']) ? sanitize_text_field($data['microchip_number']) : '',
            'special_notes' => isset($data['special_notes']) ? sanitize_textarea_field($data['special_notes']) : '',
            'medical_notes' => isset($data['medical_notes']) ? sanitize_textarea_field($data['medical_notes']) : '',
            'image_urls' => isset($data['image_urls']) ? maybe_serialize($data['image_urls']) : '',
            'emergency_message' => isset($data['emergency_message']) ? sanitize_textarea_field($data['emergency_message']) : '',
        );
        if ($existing) {
            $result = $wpdb->update(
                $table,
                $update_data,
                array('profile_id' => intval($profile_id)),
                array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s'),
                array('%d')
            );
            return $result !== false;
        }
        $update_data['profile_id'] = intval($profile_id);
        return $wpdb->insert($table, $update_data) !== false;
    }
    
    /**
     * Update pet profile status
     *
     * @param int $profile_id Profile ID
     * @param string $status New status
     * @return bool True on success, false on failure
     */
    public function update_profile_status($profile_id, $status) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        
        $result = $wpdb->update(
            $table,
            array('status' => sanitize_text_field($status)),
            array('id' => intval($profile_id)),
            array('%s'),
            array('%d')
        );
        
        return $result !== false;
    }
    
    /**
     * Generate unique token
     *
     * @return string Unique token
     */
    public function generate_unique_token() {
        $token = wp_generate_password(16, false);
        return strtoupper(str_replace(array('-', '_', '.'), '', $token));
    }
    
    /**
     * Check if unique token exists
     *
     * @param string $token Token to check
     * @return bool True if exists, false otherwise
     */
    public function token_exists($token) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'dog_id_pet_profiles';
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE unique_token = %s",
            $token
        ));
        
        return $count > 0;
    }
}
