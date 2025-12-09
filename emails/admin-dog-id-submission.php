<?php
$order_number = $order ? $order->get_order_number() : '';
$owner_name = '';
if (is_array($owner)) {
    $owner_name = ($owner['owner_name'] ?? '') ?: trim(($owner['first_name'] ?? '') . ' ' . ($owner['last_name'] ?? ''));
} elseif (is_object($owner)) {
    $owner_name = ($owner->owner_name ?? '') ?: trim(($owner->first_name ?? '') . ' ' . ($owner->last_name ?? ''));
}
$email_addr = is_array($owner) ? ($owner['email'] ?? '') : ($owner->email ?? '');
$street = is_array($owner) ? ($owner['street'] ?? '') : ($owner->street ?? '');
$street_number = is_array($owner) ? ($owner['street_number'] ?? '') : ($owner->street_number ?? '');
$city = is_array($owner) ? ($owner['city'] ?? '') : ($owner->city ?? '');
$phone = is_array($owner) ? ($owner['phone'] ?? '') : ($owner->phone ?? '');
$language = is_array($owner) ? ($owner['language'] ?? '') : ($owner->language ?? '');
$pet_name = is_array($pet) ? ($pet['pet_name'] ?? '') : ($pet->pet_name ?? '');
$species = is_array($pet) ? ($pet['species'] ?? '') : ($pet->species ?? '');
$breed = is_array($pet) ? ($pet['breed'] ?? '') : ($pet->breed ?? '');
$dob = is_array($pet) ? ($pet['date_of_birth'] ?? '') : ($pet->date_of_birth ?? '');
$gender = is_array($pet) ? ($pet['gender'] ?? '') : ($pet->gender ?? '');
$microchip = is_array($pet) ? ($pet['microchip_number'] ?? '') : ($pet->microchip_number ?? '');
$special = is_array($pet) ? ($pet['special_notes'] ?? '') : ($pet->special_notes ?? '');
$medical = is_array($pet) ? ($pet['medical_notes'] ?? '') : ($pet->medical_notes ?? '');
$emergency = is_array($pet) ? ($pet['emergency_message'] ?? '') : ($pet->emergency_message ?? '');
$qr_url = isset($attach) && is_array($attach) ? ($attach['url'] ?? '') : '';
?>
<html>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, 'Noto Sans', 'Liberation Sans', sans-serif; color:#222;">
    <h2><?php echo esc_html(sprintf(__('DOG ID Submission Received for Order #%s', 'dog-id-tags'), $order_number)); ?></h2>
    <p><?php echo esc_html(__('A customer has submitted their DOG ID information. Details are below.', 'dog-id-tags')); ?></p>

    <h3><?php echo esc_html(__('Personal Information', 'dog-id-tags')); ?></h3>
    <table cellspacing="0" cellpadding="6" border="0" style="border-collapse: collapse;">
        <tr><td><strong><?php echo esc_html(__('Name', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($owner_name); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Email', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($email_addr); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Street', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($street); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('No.', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($street_number); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('City', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($city); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Phone', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($phone); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Language', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($language); ?></td></tr>
    </table>

    <h3><?php echo esc_html(__('Dog Profile', 'dog-id-tags')); ?></h3>
    <table cellspacing="0" cellpadding="6" border="0" style="border-collapse: collapse;">
        <tr><td><strong><?php echo esc_html(__('Pet Name', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($pet_name); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Species', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($species); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Breed', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($breed); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Date of Birth', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($dob); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Gender', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($gender); ?></td></tr>
        <tr><td><strong><?php echo esc_html(__('Microchip No', 'dog-id-tags')); ?></strong></td><td><?php echo esc_html($microchip); ?></td></tr>
    </table>

    <?php if (!empty($special)) : ?>
        <h4><?php echo esc_html(__('Special Notes', 'dog-id-tags')); ?></h4>
        <p><?php echo nl2br(esc_html($special)); ?></p>
    <?php endif; ?>
    <?php if (!empty($medical)) : ?>
        <h4><?php echo esc_html(__('Medical Notes', 'dog-id-tags')); ?></h4>
        <p><?php echo nl2br(esc_html($medical)); ?></p>
    <?php endif; ?>
    <?php if (!empty($emergency)) : ?>
        <h4><?php echo esc_html(__('In Case of Emergency', 'dog-id-tags')); ?></h4>
        <p><?php echo nl2br(esc_html($emergency)); ?></p>
    <?php endif; ?>

    <?php if (!empty($profile_url)) : ?>
        <p><strong><?php echo esc_html(__('Profile URL', 'dog-id-tags')); ?>:</strong> <a href="<?php echo esc_url($profile_url); ?>" target="_blank"><?php echo esc_html($profile_url); ?></a></p>
    <?php endif; ?>

    <?php if (!empty($qr_url)) : ?>
        <p><strong><?php echo esc_html(__('QR Code', 'dog-id-tags')); ?>:</strong> <a href="<?php echo esc_url($qr_url); ?>" target="_blank"><?php echo esc_html(__('Download', 'dog-id-tags')); ?></a></p>
    <?php endif; ?>

    <p><?php echo esc_html(__('QR code image is attached to this email.', 'dog-id-tags')); ?></p>
</body>
</html>
