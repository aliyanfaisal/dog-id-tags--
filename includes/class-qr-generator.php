<?php
/**
 * DOG ID Tags QR Generator Class
 *
 * @package DOG_ID_Tags
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * QR Generator Class
 */
class DOG_ID_Tags_QR_Generator {
    
    /**
     * Constructor
     */
    public function __construct() {
        // QR code generation will be handled here
    }
    
    /**
     * Generate QR code
     *
     * @param int $profile_id Profile ID
     * @param string $token Unique token
     * @return array|bool QR code data on success, false on failure
     */
    public function generate_qr_code($profile_id, $token) {
        // Get profile URL
        $profile_url = $this->get_profile_url($token);
        
        // Generate QR code data
        $qr_data = $this->create_qr_code_data($profile_url);
        
        if (!$qr_data) {
            return false;
        }
        
        // Get QR code settings
        $format = get_option('dog_id_qr_code_format', 'png');
        $size = intval(get_option('dog_id_qr_code_size', 300));
        
        // Generate QR code image
        $qr_image = $this->create_qr_image($profile_url, $format, $size);
        
        if (!$qr_image) {
            return false;
        }
        
        return array(
            'data' => $qr_data,
            'image' => $qr_image,
            'format' => strtolower($format) === 'svg' ? 'svg' : 'png',
            'url' => $profile_url
        );
    }
    
    /**
     * Get profile URL
     *
     * @param string $token Unique token
     * @return string Profile URL
     */
    private function get_profile_url($token) {
        $page_id = intval(get_option('dog_id_pet_profile_page', 0));
        if ($page_id) {
            return add_query_arg('token', $token, get_permalink($page_id));
        }
        return home_url('/dog-profile/' . $token);
    }
    
    /**
     * Create QR code data
     *
     * @param string $url Profile URL
     * @return string QR code data
     */
    private function create_qr_code_data($url) {
        // Create a structured data format for the QR code
        $data = array(
            'type' => 'dog_id_profile',
            'version' => '1.0',
            'url' => $url,
            'timestamp' => current_time('timestamp'),
            'format' => get_option('dog_id_qr_code_format', 'png')
        );
        
        return json_encode($data);
    }
    
    /**
     * Create QR code image
     *
     * @param string $url Profile URL
     * @param string $format Image format (png or svg)
     * @param int $size Image size in pixels
     * @return string|bool Base64 encoded image data or false on failure
     */
    private function create_qr_image($url, $format = 'png', $size = 300) {
        // Use a simple QR code generation approach
        // In a real implementation, you might want to use a library like phpqrcode
        
        $qr_url = $this->generate_qr_api_url($url, $format, $size);
        
        if (!$qr_url) {
            return false;
        }
        
        // Fetch the QR code image
        $response = wp_remote_get($qr_url, array('timeout' => 10, 'redirection' => 5));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $content_type = wp_remote_retrieve_header($response, 'content-type');
        if (empty($content_type) || strpos($content_type, 'image/') !== 0) {
            return false;
        }
        $image_data = wp_remote_retrieve_body($response);
        
        if (empty($image_data)) {
            return false;
        }
        
        // Return base64 encoded image with correct MIME
        $is_svg = (strpos(strtolower($content_type), 'svg') !== false) || (strtolower($format) === 'svg');
        $mime = $is_svg ? 'image/svg+xml' : 'image/png';
        return 'data:' . $mime . ';base64,' . base64_encode($image_data);
    }
    
    /**
     * Generate QR code API URL
     *
     * @param string $url URL to encode
     * @param string $format Image format
     * @param int $size Image size
     * @return string API URL
     */
    private function generate_qr_api_url($url, $format = 'png', $size = 300) {
        $service = get_option('dog_id_qr_service', 'qrserver');
        if ($service === 'qrserver') {
            return 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query(array(
                'size' => $size . 'x' . $size,
                'data' => $url,
                'format' => strtolower($format) === 'svg' ? 'svg' : 'png',
                'qzone' => 1
            ));
        }
        return 'https://chart.googleapis.com/chart?' . http_build_query(array(
            'chs' => $size . 'x' . $size,
            'cht' => 'qr',
            'chl' => $url,
            'choe' => 'UTF-8'
        ));
    }
    
    public function generate_qr_for_url($url, $size = null) {
        $format = get_option('dog_id_qr_code_format', 'png');
        $size = $size ? intval($size) : intval(get_option('dog_id_qr_code_size', 300));
        $img = $this->create_qr_image($url, $format, $size);
        if (!$img) { return false; }
        return array('image' => $img, 'format' => strtolower($format) === 'svg' ? 'svg' : 'png');
    }
    
    /**
     * Display QR code
     *
     * @param int $profile_id Profile ID
     * @param array $args Display arguments
     * @return string HTML output
     */
    public function display_qr_code($profile_id, $args = array()) {
        $database = new DOG_ID_Tags_Database();
        $qr_code = $database->get_qr_code($profile_id);
        
        if (!$qr_code) {
            return '<p>' . __('QR code not found.', 'dog-id-tags') . '</p>';
        }
        
        $defaults = array(
            'size' => 'medium',
            'show_download' => true,
            'wrapper_class' => 'dog-id-qr-wrapper'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $size_classes = array(
            'small' => 'dog-id-qr-small',
            'medium' => 'dog-id-qr-medium',
            'large' => 'dog-id-qr-large'
        );
        
        $size_class = isset($size_classes[$args['size']]) ? $size_classes[$args['size']] : $size_classes['medium'];
        
        ob_start();
        ?>
        <div class="<?php echo esc_attr($args['wrapper_class']); ?>">
            <div class="dog-id-qr-code <?php echo esc_attr($size_class); ?>">
                <img src="<?php echo esc_attr($qr_code->qr_code_image); ?>" 
                     alt="<?php esc_attr_e('Pet ID QR Code', 'dog-id-tags'); ?>"
                     class="dog-id-qr-image">
            </div>
            
            <?php if ($args['show_download']): ?>
                <div class="dog-id-qr-actions">
                    <button type="button" class="button dog-id-download-qr" 
                            data-image="<?php echo esc_attr($qr_code->qr_code_image); ?>"
                            data-format="<?php echo esc_attr($qr_code->qr_code_format); ?>">
                        <?php _e('Download QR Code', 'dog-id-tags'); ?>
                    </button>
                    
                    <?php $profile = $database->get_pet_profile($profile_id); ?>
                    <button type="button" class="button dog-id-copy-link"
                            data-url="<?php echo esc_url($profile ? $this->get_profile_url($profile->unique_token) : ''); ?>">
                        <?php _e('Copy Profile Link', 'dog-id-tags'); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    /**
     * Get QR code image by profile ID
     *
     * @param int $profile_id Profile ID
     * @return string|bool Image data or false
     */
    public function get_qr_image($profile_id) {
        $database = new DOG_ID_Tags_Database();
        $qr_code = $database->get_qr_code($profile_id);
        
        if (!$qr_code) {
            return false;
        }
        
        return $qr_code->qr_code_image;
    }
    
    /**
     * Regenerate QR code
     *
     * @param int $profile_id Profile ID
     * @return bool True on success, false on failure
     */
    public function regenerate_qr_code($profile_id) {
        $database = new DOG_ID_Tags_Database();
        $profile = $database->get_pet_profile($profile_id);
        
        if (!$profile) {
            return false;
        }
        
        // Generate new QR code
        $qr_data = $this->generate_qr_code($profile_id, $profile->unique_token);
        
        if (!$qr_data) {
            return false;
        }
        
        // Upsert QR code in database
        $update_data = array(
            'qr_code_data' => $qr_data['data'],
            'qr_code_image' => $qr_data['image'],
            'qr_code_format' => $qr_data['format']
        );
        
        global $wpdb;
        $table = $wpdb->prefix . 'dog_id_qr_codes';
        
        $existing = $wpdb->get_row($wpdb->prepare("SELECT id FROM $table WHERE profile_id = %d", intval($profile_id)));
        if ($existing) {
            $result = $wpdb->update(
                $table,
                $update_data,
                array('profile_id' => $profile_id),
                array('%s', '%s', '%s'),
                array('%d')
            );
            return $result !== false;
        } else {
            $update_data['profile_id'] = intval($profile_id);
            return $wpdb->insert($table, $update_data) !== false;
        }
    }

    public function save_qr_attachment($profile_id) {
        $database = new DOG_ID_Tags_Database();
        $qr_code = $database->get_qr_code($profile_id);
        if (!$qr_code || empty($qr_code->qr_code_image)) { return false; }
        $data = $qr_code->qr_code_image;
        $ext = ($qr_code->qr_code_format === 'svg') ? 'svg' : 'png';
        $pos = strpos($data, ';base64,');
        if ($pos === false) { return false; }
        $b64 = substr($data, $pos + 8);
        $bin = base64_decode($b64);
        if ($bin === false) { return false; }
        $uploads = wp_upload_dir();
        $dir = trailingslashit($uploads['basedir']) . 'dog-id-tags/qr';
        if (!file_exists($dir)) { wp_mkdir_p($dir); }
        $file = $dir . '/dog-id-' . intval($profile_id) . '.' . $ext;
        file_put_contents($file, $bin);
        $url = trailingslashit($uploads['baseurl']) . 'dog-id-tags/qr/dog-id-' . intval($profile_id) . '.' . $ext;
        return array('path' => $file, 'url' => $url);
    }
}
