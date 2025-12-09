<?php

/**
 * DOG ID Tags Shortcodes Class
 *
 * @package DOG_ID_Tags
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcodes Class
 */
class DOG_ID_Tags_Shortcodes
{

    /**
     * Constructor
     */
    public function __construct()
    {
        add_shortcode('dog_id_profile', array($this, 'profile_shortcode'));
        add_shortcode('dog_id_qr_code', array($this, 'qr_code_shortcode'));
        add_shortcode('dog_id_user_profiles', array($this, 'user_profiles_shortcode'));
        add_shortcode('user_dog_id_dashboard', array($this, 'user_dashboard_shortcode'));
    }

    /**
     * Profile shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function profile_shortcode($atts)
    {
        $atts = shortcode_atts(array(
            'token' => '',
            'id' => 0,
        ), $atts);

        // Get profile by token or ID
        $database = new DOG_ID_Tags_Database();

        if (!empty($atts['token'])) {
            $profile = $database->get_pet_profile_by_token($atts['token']);
        } elseif (!empty($atts['id'])) {
            $profile = $database->get_pet_profile($atts['id']);
        } else {
            $token = '';
            if (!empty($_GET['token'])) {
                $token = sanitize_text_field(wp_unslash($_GET['token']));
            } elseif (!empty($_GET['dog_profile_token'])) {
                $token = sanitize_text_field(wp_unslash($_GET['dog_profile_token']));
            } else {
                $token = get_query_var('dog_profile_token');
            }
            if ($token) {
                $profile = $database->get_pet_profile_by_token($token);
            } else {
                return '<div class="dog-id-error-container"><p class="dog-id-error-message">' . __('Kein Profil angegeben.', 'dog-id-tags') . '</p></div>';
            }
        }

        if (!$profile) {
            return '<p>' . __('Profil nicht gefunden.', 'dog-id-tags') . '</p>';
        }

        // Get additional data
        $pet_info = $database->get_pet_info($profile->id);
        $owner_info = $database->get_owner_info($profile->id);
        $qr_code = $database->get_qr_code($profile->id);

        return $this->render_profile_html($profile, $pet_info, $owner_info, $qr_code);
    }

    /**
     * QR code shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function qr_code_shortcode($atts)
    {
        $atts = shortcode_atts(array(
            'profile_id' => 0,
            'token' => '',
            'size' => 'medium',
            'show_download' => 'true',
        ), $atts);

        $profile_id = intval($atts['profile_id']);

        if (empty($profile_id) && !empty($atts['token'])) {
            $database = new DOG_ID_Tags_Database();
            $profile = $database->get_pet_profile_by_token($atts['token']);

            if ($profile) {
                $profile_id = $profile->id;
            }
        }

        if (empty($profile_id)) {
            return '<div class="dog-id-error-container"><p class="dog-id-error-message">' . __('Kein Profil angegeben.', 'dog-id-tags') . '</p></div>';
        }

        $qr_generator = new DOG_ID_Tags_QR_Generator();

        $args = array(
            'size' => $atts['size'],
            'show_download' => $atts['show_download'] === 'true',
        );

        return $qr_generator->display_qr_code($profile_id, $args);
    }

    /**
     * User profiles shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function user_profiles_shortcode($atts)
    {
        if (!is_user_logged_in()) {
            return '<p>' . __('Bitte melden Sie sich an, um Ihre Haustierprofile anzusehen.', 'dog-id-tags') . '</p>';
        }

        $current_user = wp_get_current_user();
        $database = new DOG_ID_Tags_Database();
        $profiles = $database->get_user_profiles($current_user->ID);

        if (empty($profiles)) {
            return '<p>' . __('Sie haben noch keine Haustierprofile.', 'dog-id-tags') . '</p>';
        }

        return $this->render_user_profiles_html($profiles);
    }

    /**
     * Render profile HTML
     *
     * @param object $profile Profile object
     * @param object $pet_info Pet info object
     * @param object $owner_info Owner info object
     * @param object $qr_code QR code object
     * @return string HTML output
     */
    private function render_profile_html($profile, $pet_info, $owner_info, $qr_code)
    {
        ob_start();
?>
<style> 
.footer-info{
    display: none !important;
}
</style>
        <div class="dog-id-profile-container dog-id-isolated" >
            <div class="dog-id-profile-header">
                <h2 class="dog-id-profile-title">
                    <span class="dashicons dashicons-pets"></span>
                    <?php printf(__('Haustierprofil: %s', 'dog-id-tags'), esc_html($pet_info->pet_name)); ?>
                </h2>
                <div class="dog-id-profile-status dog-id-status-<?php echo esc_attr($profile->status); ?>">
                    <?php 
                        $status_label = array(
                            'active' => __('Aktiv', 'dog-id-tags'),
                            'deactivated' => __('Deaktiviert', 'dog-id-tags'),
                            'lost' => __('Verloren', 'dog-id-tags'),
                            'replaced' => __('Ersetzt', 'dog-id-tags')
                        );
                        echo esc_html(isset($status_label[$profile->status]) ? $status_label[$profile->status] : ucfirst($profile->status));
                    ?>
                </div>
            </div>

            <div class="dog-id-profile-content">
                <?php
                $image_urls_top = array();
                if (!empty($pet_info->image_urls)) {
                    $tmp = maybe_unserialize($pet_info->image_urls);
                    if (is_array($tmp)) {
                        $image_urls_top = array_values(array_filter(array_map('trim', $tmp)));
                    }
                }
                ?>
                <?php if (!empty($image_urls_top)) : ?>
                    <div class="dog-id-profile-section dog-id-images-card">
                        <h3 class="dog-id-section-title">
                            <span class="dashicons dashicons-format-gallery"></span>
                            <?php _e('Haustierbilder', 'dog-id-tags'); ?>
                        </h3>
                        <div class="dog-id-section-content">
                            <div class="dog-id-image-slider" data-count="<?php echo esc_attr(count($image_urls_top)); ?>">
                                <?php foreach ($image_urls_top as $i => $image_url): ?>
                                    <?php
                                    $aid = attachment_url_to_postid($image_url);
                                    $full_url = $aid ? (function_exists('wp_get_original_image_url') ? wp_get_original_image_url($aid) : wp_get_attachment_image_url($aid, 'full')) : $image_url;
                                    ?>
                                    <div class="dog-id-slide<?php echo $i === 0 ? ' active' : ''; ?>">
                                        <img src="<?php echo esc_url($image_url); ?>" data-full="<?php echo esc_url($full_url); ?>" alt="<?php echo esc_attr($pet_info->pet_name); ?>" class="dog-id-slide-image" data-index="<?php echo esc_attr($i); ?>">
                                    </div>
                                <?php endforeach; ?>
                                <button type="button" class="dog-id-slider-control dog-id-prev" aria-label="Zurück">&#10094;</button>
                                <button type="button" class="dog-id-slider-control dog-id-next" aria-label="Weiter">&#10095;</button>
                            </div>
                            <div class="dog-id-thumbnail-strip">
                                <?php foreach ($image_urls_top as $i => $image_url): ?>
                                    <?php
                                    $aid = attachment_url_to_postid($image_url);
                                    $full_url = $aid ? (function_exists('wp_get_original_image_url') ? wp_get_original_image_url($aid) : wp_get_attachment_image_url($aid, 'full')) : $image_url;
                                    ?>
                                    <img src="<?php echo esc_url($image_url); ?>" data-full="<?php echo esc_url($full_url); ?>" alt="<?php echo esc_attr($pet_info->pet_name); ?>" class="dog-id-thumb<?php echo $i === 0 ? ' active' : ''; ?>" data-index="<?php echo esc_attr($i); ?>">
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div id="dog-id-lightbox" class="dog-id-lightbox" style="display:none;">
                        <div class="dog-id-lightbox-content">
                            <img class="dog-id-lightbox-image" alt="<?php echo esc_attr($pet_info->pet_name); ?>">
                            <button type="button" class="dog-id-lightbox-close" aria-label="Schließen">&times;</button>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="dog-id-profile-section dog-id-pet-info">
                    <h3 class="dog-id-section-title">
                        <span class="dashicons dashicons-heart"></span>
                        <?php _e('Haustierinformationen', 'dog-id-tags'); ?>
                    </h3>

                    <div class="dog-id-info-grid">
                        <div class="dog-id-info-item">
                            <span class="dog-id-info-label"><?php _e('Name:', 'dog-id-tags'); ?></span>
                            <span class="dog-id-info-value"><?php echo esc_html($pet_info->pet_name); ?></span>
                        </div>

                        <div class="dog-id-info-item">
                            <span class="dog-id-info-label"><?php _e('Art:', 'dog-id-tags'); ?></span>
                            <span class="dog-id-info-value"><?php echo esc_html(ucfirst($pet_info->species)); ?></span>
                        </div>

                        <?php if ($pet_info->breed): ?>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Rasse:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($pet_info->breed); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($pet_info->date_of_birth)): ?>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Geburtsdatum:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($pet_info->date_of_birth); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($pet_info->gender)): ?>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Geschlecht:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html(ucfirst($pet_info->gender)); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($pet_info->microchip_number)): ?>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Mikrochip-Nr.:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($pet_info->microchip_number); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="dog-id-info-item">
                            <span class="dog-id-info-label"><?php _e('Erstellt:', 'dog-id-tags'); ?></span>
                            <span class="dog-id-info-value"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($profile->created_date))); ?></span>
                        </div>
                    </div>

                    <?php if ($pet_info->special_notes): ?>
                        <div class="dog-id-info-block">
                            <h4 class="dog-id-block-title"><?php _e('Besondere Hinweise', 'dog-id-tags'); ?></h4>
                            <div class="dog-id-block-content">
                                <?php echo wpautop(esc_html($pet_info->special_notes)); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($pet_info->medical_notes): ?>
                        <div class="dog-id-info-block">
                            <h4 class="dog-id-block-title"><?php _e('Medizinische Hinweise', 'dog-id-tags'); ?></h4>
                            <div class="dog-id-block-content">
                                <?php echo wpautop(esc_html($pet_info->medical_notes)); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($pet_info->emergency_message)): ?>
                        <div class="dog-id-info-block">
                            <h4 class="dog-id-block-title"><?php _e('Im Notfall', 'dog-id-tags'); ?></h4>
                            <div class="dog-id-block-content">
                                <?php echo wpautop(esc_html($pet_info->emergency_message)); ?>
                            </div>
                        </div>
                    <?php endif; ?>


                </div>

                <div class="dog-id-profile-section dog-id-owner-info">
                    <h3 class="dog-id-section-title">
                        <span class="dashicons dashicons-admin-users"></span>
                        <?php _e('Besitzerinformationen', 'dog-id-tags'); ?>
                    </h3>

                    <div class="dog-id-info-grid">
                        <div class="dog-id-info-item">
                            <span class="dog-id-info-label"><?php _e('Name:', 'dog-id-tags'); ?></span>
                            <span class="dog-id-info-value"><?php echo esc_html($owner_info->owner_name); ?></span>
                        </div>
                        <?php if (!empty($owner_info->last_name) || !empty($owner_info->first_name)): ?>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Nachname:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($owner_info->last_name); ?></span>
                            </div>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Vorname:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($owner_info->first_name); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="dog-id-info-item">
                            <span class="dog-id-info-label"><?php _e('E-Mail:', 'dog-id-tags'); ?></span>
                            <span class="dog-id-info-value"><?php echo esc_html($owner_info->email); ?></span>
                        </div>
                        <?php if (!empty($owner_info->street) || !empty($owner_info->street_number) || !empty($owner_info->city)): ?>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Straße:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($owner_info->street); ?></span>
                            </div>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Nr.:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($owner_info->street_number); ?></span>
                            </div>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Stadt:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html($owner_info->city); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php
                        $phones = array();
                        if (!empty($owner_info->phone)) {
                            $phones[] = $owner_info->phone;
                        }
                        if (!empty($owner_info->phone_numbers)) {
                            $pn = maybe_unserialize($owner_info->phone_numbers);
                            if (is_array($pn)) {
                                $phones = array_merge($phones, array_filter($pn));
                            }
                        }
                        if (!empty($phones)) : ?>
                            <div class="dog-id-info-item">
                                <span class="dog-id-info-label"><?php _e('Telefon:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo esc_html(implode(', ', $phones)); ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($owner_info->address): ?>
                            <div class="dog-id-info-item dog-id-info-full">
                                <span class="dog-id-info-label"><?php _e('Adresse:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-info-value"><?php echo nl2br(esc_html($owner_info->address)); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

             
            </div>


        </div>
    <?php

        return ob_get_clean();
    }

    /**
     * Render user profiles HTML
     *
     * @param array $profiles Array of profile objects
     * @return string HTML output
     */
    private function render_user_profiles_html($profiles)
    {
        ob_start();
    ?>
        <div class="dog-id-user-profiles-container dog-id-isolated">
            <h2 class="dog-id-profiles-title">
                <span class="dashicons dashicons-pets"></span>
                <?php _e('Meine Haustierprofile', 'dog-id-tags'); ?>
            </h2>

            <div class="dog-id-profiles-grid">
                <?php foreach ($profiles as $profile): ?>

                    $database = new DOG_ID_Tags_Database();
                    $pet_info = $database->get_pet_info($profile->id);
                    $qr_code = $database->get_qr_code($profile->id);
                    ?>

                    <div class="dog-id-profile-card">
                        <div class="dog-id-card-header">
                            <h3 class="dog-id-card-title"><?php echo esc_html($pet_info->pet_name); ?></h3>
                            <div class="dog-id-card-status dog-id-status-<?php echo esc_attr($profile->status); ?>">
                                <?php 
                                    $status_label = array(
                                        'active' => __('Aktiv', 'dog-id-tags'),
                                        'deactivated' => __('Deaktiviert', 'dog-id-tags'),
                                        'lost' => __('Verloren', 'dog-id-tags'),
                                        'replaced' => __('Ersetzt', 'dog-id-tags')
                                    );
                                    echo esc_html(isset($status_label[$profile->status]) ? $status_label[$profile->status] : ucfirst($profile->status));
                                ?>
                            </div>
                        </div>

                        <div class="dog-id-card-content">
                            <div class="dog-id-card-info">
                                <span class="dog-id-card-label"><?php _e('Art:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-card-value"><?php echo esc_html(ucfirst($pet_info->species)); ?></span>
                            </div>

                            <?php if ($pet_info->breed): ?>
                                <div class="dog-id-card-info">
                                    <span class="dog-id-card-label"><?php _e('Rasse:', 'dog-id-tags'); ?></span>
                                    <span class="dog-id-card-value"><?php echo esc_html($pet_info->breed); ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="dog-id-card-info">
                                <span class="dog-id-card-label"><?php _e('Erstellt:', 'dog-id-tags'); ?></span>
                                <span class="dog-id-card-value"><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($profile->created_date))); ?></span>
                            </div>
                        </div>

                        <div class="dog-id-card-actions">
                            <?php $profile_url = $this->build_profile_url($profile->unique_token); ?>
                            <a href="<?php echo esc_url($profile_url); ?>"
                                class="button dog-id-view-profile">
                                <?php _e('Haustierprofil anzeigen', 'dog-id-tags'); ?>
                            </a>

                            <button type="button" class="button dog-id-download-qr"
                                data-profile-id="<?php echo esc_attr($profile->id); ?>">
                                <?php _e('QR‑Code herunterladen', 'dog-id-tags'); ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php

        return ob_get_clean();
    }

    private function build_profile_url($token)
    {
        $page_id = intval(get_option('dog_id_pet_profile_page', 0));
        if ($page_id) {
            return add_query_arg('token', $token, get_permalink($page_id));
        }
        return home_url('/dog-profile/' . $token);
    }

    public function user_dashboard_shortcode($atts)
    {
        if (!is_user_logged_in()) {
            return '<p>' . __('Bitte melden Sie sich an, um Ihre DOG‑ID‑Bestellungen anzusehen.', 'dog-id-tags') . '</p>';
        }

        $user_id = get_current_user_id();
        $orders = wc_get_orders(array(
            'customer_id' => $user_id,
            'limit' => -1,
            'orderby' => 'date',
            'order' => 'DESC',
            'status' => array_keys(wc_get_order_statuses()),
        ));

        $enabled_categories = get_option('dog_id_enabled_categories', array());
        $orders = array_filter($orders, function ($order) use ($enabled_categories) {
            if (get_post_meta($order->get_id(), '_dog_id_deleted', true)) {
                return false;
            }
            foreach ($order->get_items() as $item) {
                $product = $item->get_product();
                if ($product) {
                    $cats = wp_get_post_terms($product->get_id(), 'product_cat', array('fields' => 'ids'));
                    if (!empty(array_intersect((array)$cats, (array)$enabled_categories))) {
                        return true;
                    }
                }
            }
            return false;
        });

        if (empty($orders)) {
            return '<p>' . __('Keine DOG‑ID‑Bestellungen gefunden.', 'dog-id-tags') . '</p>';
        }

        ob_start();
    ?>
        <div class="dog-id-user-profiles-container dog-id-isolated">
            <div class="dog-id-profile-section">
                <h3 class="dog-id-section-title">
                    <span class="dashicons dashicons-pets"></span>
                    <?php _e('Meine DOG‑ID‑Bestellungen', 'dog-id-tags'); ?>
                </h3>
                <div class="dog-id-section-content" style="padding: 25px !important;">
                    <div class="dog-id-orders-grid">
                        <?php foreach ($orders as $order): ?>
                            <?php
                            $order_id = $order->get_id();
                            $order_date = $order->get_date_created() ? $order->get_date_created()->date_i18n(get_option('date_format')) : '';
                            $db = new DOG_ID_Tags_Database();
                            $profiles = $db->get_profiles_by_order_id($order_id);
                            $update_url = method_exists($order, 'get_checkout_order_received_url') ? $order->get_checkout_order_received_url() : add_query_arg('key', $order->get_order_key(), wc_get_endpoint_url('order-received', $order_id, wc_get_page_permalink('checkout')));

                            $pet_name = '';
                            $profile_url = '';
                            if (!empty($profiles)) {
                                $profile = $profiles[0];
                                $pet = $db->get_pet_info($profile->id);
                                $pet_name = ($pet && !empty($pet->pet_name)) ? $pet->pet_name : '';
                                $profile_url = $this->build_profile_url($profile->unique_token);
                            } else {
                                $saved_profile_id = intval(get_post_meta($order_id, '_dog_id_profile_id', true));
                                if ($saved_profile_id) {
                                    $profile = $db->get_pet_profile($saved_profile_id);
                                    if ($profile) {
                                        $pet = $db->get_pet_info($saved_profile_id);
                                        $pet_name = ($pet && !empty($pet->pet_name)) ? $pet->pet_name : '';
                                        $profile_url = $this->build_profile_url($profile->unique_token);
                                    }
                                }
                            }
                            ?>
                            <div class="dog-id-profile-card">
                                <div class="dog-id-card-header">
                                    <h3 class="dog-id-card-title"><?php echo esc_html(($pet_name ?: sprintf(__('Bestellung #%d', 'dog-id-tags'), $order_id)) . ($pet_name ? ' — #' . $order_id : '')); ?></h3>
                                    <div class="dog-id-card-status">
                                        <?php echo esc_html($order_date); ?>
                                    </div>
                                </div>
                                <div class="dog-id-card-content">
                                    <div class="dog-id-card-info">
                                        <span class="dog-id-card-label"><?php _e('Bestellstatus:', 'dog-id-tags'); ?></span>
                                        <span class="dog-id-card-value"><?php echo esc_html(wc_get_order_status_name($order->get_status())); ?></span>
                                    </div>
                                </div>
                                <div class="dog-id-card-actions">
                                    <a href="<?php echo esc_url($update_url); ?>" class="button dog-id-update-order"><?php _e('Aktualisieren', 'dog-id-tags'); ?></a>
                                    <?php if ($profile_url): ?>
                                        <a href="<?php echo esc_url($profile_url); ?>" class="button dog-id-view-profile"><?php _e('Haustierprofil anzeigen', 'dog-id-tags'); ?></a>
                                    <?php endif; ?>
                                    <button type="button" class="button dog-id-delete-order" data-order-id="<?php echo esc_attr($order_id); ?>"><?php _e('Löschen', 'dog-id-tags'); ?></button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="dog-id-dashboard-messages"></div>
                </div>
            </div>
        </div>
<?php
        return ob_get_clean();
    }
}
