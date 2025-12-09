<?php
/**
 * Plugin Name: DOG ID Tags - QR Code Pet Identification
 * Plugin URI: https://yourwebsite.com/dog-id-tags
 * Description: Custom WooCommerce plugin for DOG ID tags with QR code generation and pet profile management
 * Version: 1.0.3
 * Author: Your Company
 * Author URI: https://yourwebsite.com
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

// Load plugin text domain
add_action('init', 'dog_id_tags_load_textdomain');

/**
 * Load plugin text domain
 */
function dog_id_tags_load_textdomain() {
    load_plugin_textdomain(
        'dog-id-tags',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
}

/**
 * Get translated string
 * 
 * @param string $text Text to translate
 * @param string $domain Text domain
 * @return string Translated text
 */
function dog_id_tags__($text, $domain = 'dog-id-tags') {
    return __($text, $domain);
}

/**
 * Echo translated string
 * 
 * @param string $text Text to translate
 * @param string $domain Text domain
 */
function dog_id_tags_e($text, $domain = 'dog-id-tags') {
    echo esc_html(dog_id_tags__($text, $domain));
}

/**
 * Get translated string with context
 * 
 * @param string $text Text to translate
 * @param string $context Context
 * @param string $domain Text domain
 * @return string Translated text
 */
function dog_id_tags_x($text, $context, $domain = 'dog-id-tags') {
    return _x($text, $context, $domain);
}

/**
 * Get translated string with plural forms
 * 
 * @param string $single Single form
 * @param string $plural Plural form
 * @param int $count Count
 * @param string $domain Text domain
 * @return string Translated text
 */
function dog_id_tags_n($single, $plural, $count, $domain = 'dog-id-tags') {
    return _n($single, $plural, $count, $domain);
}

/**
 * Get translated string with sprintf
 * 
 * @param string $text Text to translate
 * @param mixed ...$args Arguments for sprintf
 * @return string Translated text
 */
function dog_id_tags_sprintf($text, ...$args) {
    return sprintf(dog_id_tags__($text), ...$args);
}

/**
 * Get translated string with date formatting
 * 
 * @param string $format Date format
 * @param int $timestamp Timestamp
 * @return string Formatted date
 */
function dog_id_tags_date_i18n($format, $timestamp = null) {
    return date_i18n($format, $timestamp);
}

/**
 * Get translated number with formatting
 * 
 * @param mixed $number Number to format
 * @param int $decimals Number of decimal places
 * @return string Formatted number
 */
function dog_id_tags_number_format_i18n($number, $decimals = 0) {
    return number_format_i18n($number, $decimals);
}

// Common translation strings
$dog_id_tags_strings = array(
    // General
    'plugin_name' => __('DOG ID Tags - QR Code Pet Identification', 'dog-id-tags'),
    'save_changes' => __('Save Changes', 'dog-id-tags'),
    'cancel' => __('Cancel', 'dog-id-tags'),
    'edit' => __('Edit', 'dog-id-tags'),
    'delete' => __('Delete', 'dog-id-tags'),
    'view' => __('View', 'dog-id-tags'),
    'download' => __('Download', 'dog-id-tags'),
    'print' => __('Print', 'dog-id-tags'),
    'share' => __('Share', 'dog-id-tags'),
    'copy' => __('Copy', 'dog-id-tags'),
    'copied' => __('Copied!', 'dog-id-tags'),
    'success' => __('Success', 'dog-id-tags'),
    'error' => __('Error', 'dog-id-tags'),
    'warning' => __('Warning', 'dog-id-tags'),
    'info' => __('Information', 'dog-id-tags'),
    'loading' => __('Loading...', 'dog-id-tags'),
    'please_wait' => __('Please wait...', 'dog-id-tags'),
    
    // Form Fields
    'required_field' => __('This field is required', 'dog-id-tags'),
    'invalid_email' => __('Please enter a valid email address', 'dog-id-tags'),
    'invalid_phone' => __('Please enter a valid phone number', 'dog-id-tags'),
    'invalid_number' => __('Please enter a valid number', 'dog-id-tags'),
    'password_mismatch' => __('Passwords do not match', 'dog-id-tags'),
    'file_too_large' => __('File is too large', 'dog-id-tags'),
    'invalid_file_type' => __('Invalid file type', 'dog-id-tags'),
    
    // Personal Information
    'personal_info' => __('Personal Information', 'dog-id-tags'),
    'full_name' => __('Full Name', 'dog-id-tags'),
    'email_address' => __('Email Address', 'dog-id-tags'),
    'phone_number' => __('Phone Number', 'dog-id-tags'),
    'address' => __('Address', 'dog-id-tags'),
    'language' => __('Language', 'dog-id-tags'),
    'add_phone' => __('Add Phone Number', 'dog-id-tags'),
    'remove_phone' => __('Remove Phone Number', 'dog-id-tags'),
    
    // Pet Information
    'pet_info' => __('Animal Information', 'dog-id-tags'),
    'pet_name' => __('Pet Name', 'dog-id-tags'),
    'species' => __('Species', 'dog-id-tags'),
    'breed' => __('Breed', 'dog-id-tags'),
    'special_notes' => __('Special Notes', 'dog-id-tags'),
    'medical_notes' => __('Medical Notes', 'dog-id-tags'),
    'pet_images' => __('Pet Images', 'dog-id-tags'),
    'upload_images' => __('Upload Images', 'dog-id-tags'),
    'drag_drop_images' => __('Drag and drop images here', 'dog-id-tags'),
    
    // ID Tag Information
    'id_tag_info' => __('ID Tag Information', 'dog-id-tags'),
    'unique_token' => __('Unique Token', 'dog-id-tags'),
    'status' => __('Status', 'dog-id-tags'),
    'creation_date' => __('Creation Date', 'dog-id-tags'),
    'regenerate_token' => __('Regenerate Token', 'dog-id-tags'),
    'copy_token' => __('Copy Token', 'dog-id-tags'),
    'token_copied' => __('Token copied to clipboard', 'dog-id-tags'),
    
    // Status Options
    'active' => __('Active', 'dog-id-tags'),
    'deactivated' => __('Deactivated', 'dog-id-tags'),
    'lost' => __('Lost', 'dog-id-tags'),
    'replaced' => __('Replaced', 'dog-id-tags'),
    
    // Form Actions
    'save_profile' => __('Save Pet Profile', 'dog-id-tags'),
    'skip_for_now' => __('Skip for Now', 'dog-id-tags'),
    'submit' => __('Submit', 'dog-id-tags'),
    'reset' => __('Reset', 'dog-id-tags'),
    'cancel' => __('Cancel', 'dog-id-tags'),
    
    // Messages
    'profile_created' => __('Pet profile created successfully!', 'dog-id-tags'),
    'profile_updated' => __('Pet profile updated successfully!', 'dog-id-tags'),
    'profile_deleted' => __('Pet profile deleted successfully!', 'dog-id-tags'),
    'profile_not_found' => __('Pet profile not found', 'dog-id-tags'),
    'form_submitted' => __('Form submitted successfully!', 'dog-id-tags'),
    'form_error' => __('There was an error submitting the form', 'dog-id-tags'),
    'validation_error' => __('Please correct the errors below', 'dog-id-tags'),
    'token_regenerated' => __('Token regenerated successfully', 'dog-id-tags'),
    'token_error' => __('Error regenerating token', 'dog-id-tags'),
    
    // QR Code
    'qr_code' => __('QR Code', 'dog-id-tags'),
    'download_qr' => __('Download QR Code', 'dog-id-tags'),
    'copy_profile_link' => __('Copy Profile Link', 'dog-id-tags'),
    'profile_link_copied' => __('Profile link copied to clipboard', 'dog-id-tags'),
    'qr_code_generated' => __('QR code generated successfully', 'dog-id-tags'),
    'qr_code_error' => __('Error generating QR code', 'dog-id-tags'),
    
    // Admin Settings
    'general_settings' => __('General Settings', 'dog-id-tags'),
    'product_categories' => __('Product Categories', 'dog-id-tags'),
    'form_appearance' => __('Form Appearance', 'dog-id-tags'),
    'qr_code_settings' => __('QR Code Settings', 'dog-id-tags'),
    'enabled_categories' => __('Enabled Categories', 'dog-id-tags'),
    'product_note' => __('Product Note', 'dog-id-tags'),
    'form_background_color' => __('Form Background Color', 'dog-id-tags'),
    'form_text_color' => __('Form Text Color', 'dog-id-tags'),
    'button_color' => __('Button Color', 'dog-id-tags'),
    'button_text_color' => __('Button Text Color', 'dog-id-tags'),
    'custom_css' => __('Custom CSS', 'dog-id-tags'),
    'qr_code_size' => __('QR Code Size', 'dog-id-tags'),
    'qr_code_format' => __('QR Code Format', 'dog-id-tags'),
    'select_all' => __('Select All', 'dog-id-tags'),
    'select_none' => __('Select None', 'dog-id-tags'),
    'search_categories' => __('Search categories...', 'dog-id-tags'),
    'reset_to_defaults' => __('Reset to Defaults', 'dog-id-tags'),
    'color_preview' => __('Live Preview', 'dog-id-tags'),
    'sample_label' => __('Sample Label', 'dog-id-tags'),
    'sample_input' => __('Sample input', 'dog-id-tags'),
    'sample_button' => __('Sample Button', 'dog-id-tags'),
    
    // WooCommerce Integration
    'dog_id_product' => __('DOG ID Product', 'dog-id-tags'),
    'personalized_qr_code' => __('Personalized with QR Code', 'dog-id-tags'),
    'order_contains_dog_id' => __('This order contains DOG ID products', 'dog-id-tags'),
    'complete_pet_profile' => __('Complete Your Pet Profile', 'dog-id-tags'),
    'pet_profile_instructions' => __('Please provide information about yourself and your pet to complete your DOG ID tag order.', 'dog-id-tags'),
    
    // Email Notifications
    'profile_created_subject' => __('Your Pet ID Profile Has Been Created', 'dog-id-tags'),
    'order_complete_subject' => __('Your DOG ID Order is Complete!', 'dog-id-tags'),
    'profile_url_message' => __('You can view your pet\'s profile at:', 'dog-id-tags'),
    'thank_you_message' => __('Thank you for choosing our service!', 'dog-id-tags'),
    
    // User Profiles
    'my_pet_profiles' => __('My Pet Profiles', 'dog-id-tags'),
    'no_pet_profiles' => __('You don\'t have any pet profiles yet.', 'dog-id-tags'),
    'please_login' => __('Please log in to view your pet profiles.', 'dog-id-tags'),
    
    // Species
    'dog' => __('Dog', 'dog-id-tags'),
    'cat' => __('Cat', 'dog-id-tags'),
    'bird' => __('Bird', 'dog-id-tags'),
    'rabbit' => __('Rabbit', 'dog-id-tags'),
    'other' => __('Other', 'dog-id-tags'),
    'select_species' => __('Select Species', 'dog-id-tags'),
    
    // Languages
    'english' => __('English', 'dog-id-tags'),
    'spanish' => __('Spanish', 'dog-id-tags'),
    'french' => __('French', 'dog-id-tags'),
    'german' => __('German', 'dog-id-tags'),
    
    // File Upload
    'no_image_uploaded' => __('No image file uploaded.', 'dog-id-tags'),
    'image_uploaded' => __('Image uploaded successfully!', 'dog-id-tags'),
    'file_upload_error' => __('File upload error.', 'dog-id-tags'),
    'invalid_file_type' => __('Invalid file type. Only JPG, PNG, and GIF images are allowed.', 'dog-id-tags'),
    'file_too_large' => __('File is too large.', 'dog-id-tags'),
    'security_check_failed' => __('Security check failed.', 'dog-id-tags'),
    
    // JavaScript Strings
    'skip_confirm' => __('Are you sure you want to skip this step?', 'dog-id-tags'),
    'regenerate_confirm' => __('Are you sure you want to regenerate the token?', 'dog-id-tags'),
    'copy_failed' => __('Failed to copy to clipboard', 'dog-id-tags'),
    'saving' => __('Saving...', 'dog-id-tags'),
    'error_message' => __('An error occurred. Please try again.', 'dog-id-tags'),
    'reset_confirm' => __('Are you sure you want to reset all settings to defaults?', 'dog-id-tags'),
    'reset_success' => __('Settings reset to defaults successfully!', 'dog-id-tags'),
    'reset_error' => __('Error resetting settings. Please try again.', 'dog-id-tags'),
    'resetting' => __('Resetting...', 'dog-id-tags'),
    'submit_button' => __('Save Pet Profile', 'dog-id-tags'),
    
    // Validation Messages
    'owner_name_required' => __('Owner name is required.', 'dog-id-tags'),
    'email_required' => __('Email address is required.', 'dog-id-tags'),
    'pet_name_required' => __('Pet name is required.', 'dog-id-tags'),
    'species_required' => __('Species is required.', 'dog-id-tags'),
    'unique_token_required' => __('Unique token is required.', 'dog-id-tags'),
    'phone_numbers_invalid' => __('Please enter valid phone numbers.', 'dog-id-tags'),
    
    // Character Counter
    'characters' => __('characters', 'dog-id-tags'),
    'character_limit_warning' => __('Approaching character limit', 'dog-id-tags'),
    
    // Search
    'no_categories_found' => __('No categories found.', 'dog-id-tags'),
    'found_categories' => __('Found %d categor%s matching "%s"', 'dog-id-tags'),
    'category' => __('category', 'dog-id-tags'),
    'categories' => __('categories', 'dog-id-tags'),
    
    // Plugin Information
    'plugin_information' => __('Plugin Information', 'dog-id-tags'),
    'need_help' => __('Need Help?', 'dog-id-tags'),
    'support_documentation' => __('For support and documentation, please contact our development team.', 'dog-id-tags'),
    'version' => __('Version %s', 'dog-id-tags'),
    'save_settings' => __('Save Settings', 'dog-id-tags'),
    
    // Features
    'customizable_categories' => __('Customizable product categories', 'dog-id-tags'),
    'qr_code_generation' => __('QR code generation', 'dog-id-tags'),
    'pet_profile_management' => __('Pet profile management', 'dog-id-tags'),
    'responsive_design' => __('Responsive form design', 'dog-id-tags'),
    'allows_custom_pet_profiles' => __('DOG ID Tags plugin allows you to create custom pet identification tags with QR codes that link to online profiles.', 'dog-id-tags'),
    
    // WooCommerce Requirements
    'wc_required' => __('DOG ID Tags plugin requires WooCommerce to be installed and activated.', 'dog-id-tags'),
    'woocommerce_dependency' => __('WooCommerce Dependency', 'dog-id-tags'),
);