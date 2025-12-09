/**
 * DOG ID Tags Frontend JavaScript
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Initialize customer form
        initializeCustomerForm();

        // Initialize image upload
        initializeImageUpload();

        // Initialize phone number repeater
        initializePhoneRepeater();

        // Initialize token generation
        initializeTokenGeneration();

        // Initialize form submission
        initializeFormSubmission();

        // Initialize profile actions
        initializeProfileActions();

        // Initialize QR code functionality
        initializeQRCodeFunctionality();

        initializeDashboardActions();

        initializeProfileGallery();

        initializeGlobalImageLightbox();
    });

    /**
     * Initialize customer form
     */
    function initializeCustomerForm() {
        var $form = $('#dog-id-customer-form');

        if ($form.length === 0) {
            return;
        }

        // Ensure loading state is hidden on load
        $('.dog-id-form-loading').attr('style', 'display: none !important');

        // Add form validation
        $form.on('submit', function (e) {
            e.preventDefault();

            if (validateForm($form)) {
                submitForm($form);
            }
        });

        // Initialize rich text editors for notes
        initializeRichTextEditors();

        // Initialize form styling
        applyFormStyling();
    }

    /**
     * Initialize image upload functionality
     */
    function initializeImageUpload() {
        var $uploadButton = $('#upload-images');
        var $imageInput = $('#image-input');
        var $preview = $('#image-preview');
        var $form = $('#dog-id-customer-form');
        window.dogIdPendingUploads = 0;

        if ($uploadButton.length === 0) {
            return;
        }

        $uploadButton.on('click', function (e) {
            e.preventDefault();
            $imageInput.val('');
            $imageInput.click();
        });

        $imageInput.on('change', function (e) {
            var files = e.target.files;
            if (files && files.length > 0) {
                handleImageFiles(files, $preview);
            }
        });

        var $saved = $('#uploaded-images-data input[name="image_urls[]"]');
        var idMap = {};
        $('#uploaded-images-data input[name="image_ids[]"]').each(function(){
            var du = $(this).data('url');
            var idVal = parseInt($(this).val(), 10);
            if (du && idVal) { idMap[du] = idVal; }
        });
        var existing = {};
        $preview.find('.dog-id-preview-item').each(function(){
            var du = $(this).data('url');
            if (du) { existing[du] = true; }
        });
        if ($saved.length > 0) {
            $saved.each(function () {
                var url = $(this).val();
                if (typeof url === 'string') { url = url.trim(); }
                if (!url) { return; }
                if (existing[url]) { return; }
                var $item = $('<div class="dog-id-preview-item"></div>');
                var $img = $('<img class="dog-id-preview-image" alt="Preview" />');
                $img.attr('src', url);
                $item.attr('data-url', url);
                var matchedId = idMap[url];
                if (matchedId) {
                    $item.attr('data-id', matchedId);
                    var $remove = $('<button type="button" class="dog-id-remove-image dashicons dashicons-no"></button>');
                    $item.append($remove);
                }
                $preview.append($item);
            });
        }

        $preview.on('click', '.dog-id-remove-image', function (e) {
            e.preventDefault();
            var $item = $(this).closest('.dog-id-preview-item');
            var url = $item.data('url');
            var id = $item.data('id');

            window.dogIdPendingDeletes = (window.dogIdPendingDeletes || 0) + 1;
            $('.dog-id-submit-button').prop('disabled', true);

            $.ajax({
                url: dog_id_tags_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dog_id_delete_image',
                    nonce: dog_id_tags_ajax.nonce,
                    attachment_id: id
                },
                success: function (response) {
                    if (response.success) {
                        $item.remove();
                        $('#uploaded-images-data input[name="image_urls[]"]').each(function(){
                            if ($(this).data('url') === url) {
                                $(this).remove();
                            }
                        });
                        $('#uploaded-images-data input[name="image_ids[]"]').each(function(){
                            if (parseInt($(this).val(), 10) === parseInt(id, 10)) {
                                $(this).remove();
                            }
                        });
                    } else {
                        displayFormMessage(dog_id_tags_ajax.error_message, 'error');
                    }
                },
                error: function () {
                    displayFormMessage(dog_id_tags_ajax.error_message, 'error');
                },
                complete: function () {
                    window.dogIdPendingDeletes = Math.max(0, (window.dogIdPendingDeletes || 0) - 1);
                    if (((window.dogIdPendingUploads || 0) + (window.dogIdPendingDeletes || 0)) <= 0) {
                        $('.dog-id-submit-button').prop('disabled', false);
                    }
                }
            });
        });

        initializeDragAndDrop($uploadButton, $preview);
    }

    /**
     * Initialize phone number repeater
     */
    function initializePhoneRepeater() {
        var $container = $('#phone-numbers-container');
        var $addButton = $('#add-phone-number');

        if ($container.length === 0) {
            return;
        }

        // Add phone number field
        $addButton.on('click', function (e) {
            e.preventDefault();
            addPhoneNumberField($container);
        });

        // Remove phone number field
        $container.on('click', '.dog-id-remove-phone', function (e) {
            e.preventDefault();
            removePhoneNumberField($(this).closest('.dog-id-phone-number-item'));
        });

        // Show/hide remove buttons based on field count
        updatePhoneRemoveButtons($container);
    }

    /**
     * Initialize token generation
     */
    function initializeTokenGeneration() {
        var $regenerateButton = $('#regenerate-token');
        var $copyButton = $('#copy-token');
        var $tokenInput = $('#unique_token');

        if ($regenerateButton.length === 0) {
            return;
        }

        // Regenerate token
        $regenerateButton.on('click', function (e) {
            e.preventDefault();
            regenerateToken($tokenInput);
        });

        // Copy token to clipboard
        $copyButton.on('click', function (e) {
            e.preventDefault();
            copyToClipboard($tokenInput.val(), $copyButton);
        });
    }

    /**
     * Initialize form submission
     */
    function initializeFormSubmission() {
        // Handle skip button
        $('.dog-id-cancel-button').on('click', function (e) {
            e.preventDefault();

            if (confirm(dog_id_tags_ajax.skip_confirm)) {
                window.location.href = dog_id_tags_ajax.my_account_url;
            }
        });
    }

    /**
     * Initialize profile actions
     */
    function initializeProfileActions() {
        // Print profile
        $('.dog-id-print-profile').on('click', function (e) {
            e.preventDefault();
            printProfile();
        });

        // Share profile
        $('.dog-id-share-profile').on('click', function (e) {
            e.preventDefault();
            shareProfile();
        });

        // Edit profile
        $('.dog-id-edit-profile').on('click', function (e) {
            e.preventDefault();
            editProfile();
        });
    }

    /**
     * Initialize QR code functionality
     */
    function initializeQRCodeFunctionality() {
        // Download QR code
        $('.dog-id-download-qr').on('click', function (e) {
            e.preventDefault();

            var $button = $(this);
            var imageData = $button.data('image');
            var format = $button.data('format') || 'png';

            downloadQRCode(imageData, format);
        });

        // Copy profile link
        $('.dog-id-copy-link').on('click', function (e) {
            e.preventDefault();

            var $button = $(this);
            var url = $button.data('url');

            copyToClipboard(url, $button);
        });
    }

    function initializeDashboardActions() {
        $(document).on('click', '.dog-id-delete-order', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var orderId = parseInt($btn.data('order-id'), 10);
            if (!orderId) { return; }
            if (!confirm(dog_id_tags_ajax.delete_confirm || 'Are you sure you want to delete this order?')) { return; }
            $btn.prop('disabled', true);
            $.ajax({
                url: dog_id_tags_ajax.ajax_url,
                type: 'POST',
                data: { action: 'dog_id_delete_order', nonce: dog_id_tags_ajax.nonce, order_id: orderId },
                success: function (response) {
                    if (response && response.success) {
                        var $item = $btn.closest('.dog-id-dashboard-item, .dog-id-profile-card');
                        if ($item.length) { $item.remove(); }
                        var $messages = $('#dog-id-dashboard-messages');
                        if ($messages.length) {
                            $messages.html('<div class="dog-id-message dog-id-message-success">' + (dog_id_tags_ajax.delete_success || 'Order deleted successfully') + '</div>');
                        }
                        setTimeout(function(){ window.location.reload(); }, 300);
                    } else {
                        var $messages2 = $('#dog-id-dashboard-messages');
                        if ($messages2.length) {
                            $messages2.html('<div class="dog-id-message dog-id-message-error">' + (dog_id_tags_ajax.error_message || 'An error occurred.') + '</div>');
                        }
                        $btn.prop('disabled', false);
                    }
                },
                error: function () {
                    var $messages3 = $('#dog-id-dashboard-messages');
                    if ($messages3.length) {
                        $messages3.html('<div class="dog-id-message dog-id-message-error">' + (dog_id_tags_ajax.error_message || 'An error occurred.') + '</div>');
                    }
                    $btn.prop('disabled', false);
                }
            });
        });
    }

    function initializeProfileGallery() {
        var $sliders = $('.dog-id-image-slider');
        if ($sliders.length === 0) { return; }
        $sliders.each(function(){
            var $s = $(this);
            var $slides = $s.find('.dog-id-slide');
            var $thumbs = $s.closest('.dog-id-images-card').find('.dog-id-thumbnail-strip .dog-id-thumb');
            var index = $slides.filter('.active').index();
            if (index < 0) { index = 0; $slides.removeClass('active').eq(0).addClass('active'); }
            function goTo(i) {
                var len = $slides.length;
                if (len === 0) { return; }
                if (i < 0) { i = len - 1; }
                if (i >= len) { i = 0; }
                $slides.removeClass('active').eq(i).addClass('active');
                $thumbs.removeClass('active').eq(i).addClass('active');
                index = i;
            }
            $s.on('click', '.dog-id-prev', function(e){ e.preventDefault(); goTo(index - 1); });
            $s.on('click', '.dog-id-next', function(e){ e.preventDefault(); goTo(index + 1); });
            $thumbs.on('click', function(e){ e.preventDefault(); var i = parseInt($(this).data('index'), 10); if (!isNaN(i)) { goTo(i); } });
            $s.on('click', '.dog-id-slide-image', function(e){ e.preventDefault(); var src = $(this).attr('data-full') || normalizeImageUrl($(this).attr('src')); openLightbox(src); });
        });
        $(document).on('click', '.dog-id-lightbox-close', function(e){ e.preventDefault(); closeLightbox(); });
        $(document).on('click', '.dog-id-lightbox', function(e){ if (e.target === this) { closeLightbox(); } });
    }

    function initializeGlobalImageLightbox() {
        $(document).on('click', '.dog-id-preview-image', function(e){
            e.preventDefault();
            var src = $(this).attr('data-full') || normalizeImageUrl($(this).attr('src'));
            openLightbox(src);
        });
    }

    function openLightbox(src) {
        var $lb = $('#dog-id-lightbox');
        if ($lb.length === 0) {
            $lb = $('<div id="dog-id-lightbox" class="dog-id-lightbox"><div class="dog-id-lightbox-content"><img class="dog-id-lightbox-image" alt=""><button type="button" class="dog-id-lightbox-close" aria-label="Close">&times;</button></div></div>');
            $('body').append($lb);
        }
        $lb.find('.dog-id-lightbox-image').attr('src', src);
        $lb.css('display', 'flex');
    }

    function closeLightbox() {
        var $lb = $('#dog-id-lightbox');
        $lb.css('display', 'none');
        $lb.find('.dog-id-lightbox-image').attr('src', '');
    }

    function normalizeImageUrl(url) {
        if (!url) { return url; }
        return url
            .replace(/-scaled(?=\.(jpe?g|png|gif)(\?.*)?$)/i, '')
            .replace(/-\d{2,4}x\d{2,4}(?=\.(jpe?g|png|gif)(\?.*)?$)/i, '');
    }

    /**
     * Validate form
     */
    function validateForm($form) {
        var isValid = true;
        var errors = [];

        // Clear previous errors
        $('.dog-id-error').removeClass('dog-id-error');
        $('.dog-id-error-message').remove();

        // Validate required fields
        $form.find('[required]').each(function () {
            var $field = $(this);
            var value = $field.val().trim();

            if (value === '') {
                isValid = false;
                $field.addClass('dog-id-error');

                var fieldName = $field.attr('name').replace(/_/g, ' ').replace(/\b\w/g, function (l) {
                    return l.toUpperCase();
                });

                errors.push(fieldName + ' is required');
            }
        });

        // Validate email
        var $email = $form.find('[name="email"]');
        if ($email.length > 0 && $email.val().trim() !== '') {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test($email.val().trim())) {
                isValid = false;
                $email.addClass('dog-id-error');
                errors.push('Please enter a valid email address');
            }
        }

        // Validate phone numbers
        var $phoneNumbers = $form.find('[name="phone_numbers[]"]');
        $phoneNumbers.each(function () {
            var $phone = $(this);
            var phoneValue = $phone.val().trim();

            if (phoneValue !== '' && !isValidPhoneNumber(phoneValue)) {
                isValid = false;
                $phone.addClass('dog-id-error');
                errors.push('Please enter a valid phone number');
            }
        });

        // Display errors
        if (errors.length > 0) {
            displayFormErrors(errors);
        }

        return isValid;
    }

    /**
     * Submit form via AJAX
     */
    function submitForm($form) {
        if (((window.dogIdPendingUploads || 0) + (window.dogIdPendingDeletes || 0)) > 0) {
            displayFormMessage(dog_id_tags_ajax.images_uploading, 'error');
            return;
        }
        var formData = $form.serialize();
        var $submitButton = $form.find('.dog-id-submit-button');
        var $loading = $('.dog-id-form-loading');

        // Disable submit button
        $submitButton.prop('disabled', true).text(dog_id_tags_ajax.saving);

        // Show loading state (override CSS !important)
        $loading.attr('style', 'display: flex !important');

        $.ajax({
            url: dog_id_tags_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'dog_id_submit_form',
                nonce: dog_id_tags_ajax.nonce,
                form_data: formData
            },
            success: function (response) {
                if (response.success) {
                    $loading.attr('style', 'display: none !important');
                    displayFormMessage(response.data.message, 'success');
                    var $qr = $('#dog-id-submission-result');
                    $qr.attr('style', 'display: flex !important');
                    $qr.empty();
                    /* QR image display disabled */
                    var $congrats = $('<div class="dog-id-congrats-message"></div>').text('Herzlichen Glückwunsch! Ihr Haustierprofil wurde erfolgreich erstellt.');
                    $qr.append($congrats);
                    if (response.data && response.data.redirect_url) {
                        var profileUrl = response.data.redirect_url;
                        var $row = $('<div class="dog-id-qr-link-row" style="margin: 12px 0; display: flex; gap: 12px; align-items: center;"></div>');
                        var $anchor = $('<a/>', { href: profileUrl, target: '_blank', class: 'dog-id-profile-url' }).text(profileUrl);
                        var $copy = $('<button type="button" class="button dog-id-copy-link dog-id-copy-token"></button>').html('<span class="dashicons dashicons-admin-page"></span> ' + (dog_id_tags_ajax.copy_link || 'Link kopieren')).attr('data-url', profileUrl);
                        $row.append($anchor).append($copy);
                        $qr.append($row);
                        $copy.on('click', function (e) { e.preventDefault(); copyToClipboard(profileUrl, $copy); });

                        var $actions = $('<div class="dog-id-profile-actions" style="margin-top: 12px; display: flex; gap: 12px; flex-wrap: wrap;"></div>');
                        var $dash = $('<a/>', { href: dog_id_tags_ajax.dashboard_url, class: 'button' }).text(dog_id_tags_ajax.dashboard_label || 'Dashboard');
                        var $view = $('<a/>', { href: profileUrl, target: '_blank', class: 'button' }).text(dog_id_tags_ajax.view_profile_label || 'Haustierprofil anzeigen');
                        $actions.append($dash).append($view);
                        $qr.append($actions);
                    }
                    $('#dog-id-customer-form').attr('style', 'display: none !important');
                    $('.dog-id-form-header').attr('style', 'display: none !important');
                    if ($qr.length && $qr.offset()) {
                        $('html, body').animate({ scrollTop: $qr.offset().top - 100 }, 300);
                    }
                } else {
                    displayFormMessage(response.data.message, 'error');
                    if (response.data.errors) {
                        displayFormErrors(response.data.errors);
                    }
                }
            },
            error: function () {
                displayFormMessage(dog_id_tags_ajax.error_message, 'error');
            },
            complete: function () {
                // Re-enable submit button
                $submitButton.prop('disabled', false).text(dog_id_tags_ajax.submit_button);

                // Hide loading state (override CSS !important)
                $loading.attr('style', 'display: none !important');
            }
        });
    }

    /**
     * Handle image files
     */
    function handleImageFiles(files, $preview) {
        var validFiles = [];
        var errors = [];

        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            if (!file.type.match('image.*')) {
                errors.push(file.name + ' ist keine Bilddatei');
                continue;
            }
            if (file.size > 5 * 1024 * 1024) {
                errors.push(file.name + ' ist zu groß (max. 5 MB)');
                continue;
            }
            validFiles.push(file);
        }

        if (errors.length > 0) {
            displayFormErrors(errors);
        }

        for (var j = 0; j < validFiles.length; j++) {
            uploadImageFile(validFiles[j], $preview);
        }
    }

    /**
     * Preview images
     */
    function previewItemPlaceholder(file) {
        var $item = $('<div class="dog-id-preview-item"></div>');
        var $img = $('<img class="dog-id-preview-image" alt="Preview" />');
        var reader = new FileReader();
        reader.onload = function (e) { $img.attr('src', e.target.result); };
        reader.readAsDataURL(file);
        var $spinner = $('<span class="dashicons dashicons-update dog-id-image-spinner"></span>');
        $item.append($img).append($spinner);
        return $item;
    }

    function finalizePreviewItem($item, url, id) {
        $item.attr('data-url', url);
        if (id) { $item.attr('data-id', id); }
        $item.find('.dog-id-image-spinner').remove();
        var $remove = $('<button type="button" class="dog-id-remove-image dashicons dashicons-no"></button>');
        $item.append($remove);
    }

    function uploadImageFile(file, $preview) {
        var $item = previewItemPlaceholder(file);
        $preview.append($item);
        window.dogIdPendingUploads++;
        $('.dog-id-submit-button').prop('disabled', true);

        var formData = new FormData();
        formData.append('action', 'dog_id_upload_image');
        formData.append('nonce', dog_id_tags_ajax.nonce);
        formData.append('image', file);

        $.ajax({
            url: dog_id_tags_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                if (response.success && response.data && response.data.image_url) {
                    finalizePreviewItem($item, response.data.image_url, response.data.attachment_id);
                    var $hiddenUrl = $('<input type="hidden" name="image_urls[]" />');
                    $hiddenUrl.val(response.data.image_url).attr('data-url', response.data.image_url);
                    $('#uploaded-images-data').append($hiddenUrl);
                    if (response.data.attachment_id) {
                        var $hiddenId = $('<input type="hidden" name="image_ids[]" />');
                        $hiddenId.val(response.data.attachment_id);
                        $('#uploaded-images-data').append($hiddenId);
                    }
                } else {
                    $item.remove();
                    displayFormMessage(dog_id_tags_ajax.error_message, 'error');
                }
            },
            error: function () {
                $item.remove();
                displayFormMessage(dog_id_tags_ajax.error_message, 'error');
            },
            complete: function () {
                window.dogIdPendingUploads--;
                if (((window.dogIdPendingUploads || 0) + (window.dogIdPendingDeletes || 0)) <= 0) {
                    $('.dog-id-submit-button').prop('disabled', false);
                }
            }
        });
    }

    /**
     * Initialize drag and drop
     */
    function initializeDragAndDrop($uploadButton, $preview) {
        var $dropZone = $uploadButton.closest('.dog-id-image-upload');

        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function (eventName) {
            $dropZone[0].addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });

        // Highlight drop zone when item is dragged over it
        ['dragenter', 'dragover'].forEach(function (eventName) {
            $dropZone[0].addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(function (eventName) {
            $dropZone[0].addEventListener(eventName, unhighlight, false);
        });

        // Handle dropped files
        $dropZone[0].addEventListener('drop', handleDrop, false);

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        function highlight(e) {
            $dropZone.addClass('dog-id-drop-highlight');
        }

        function unhighlight(e) {
            $dropZone.removeClass('dog-id-drop-highlight');
        }

        function handleDrop(e) {
            var dt = e.dataTransfer;
            var files = dt.files;
            if (files.length > 0) {
                handleImageFiles(files, $preview);
            }
        }
    }

    /**
     * Add phone number field
     */
    function addPhoneNumberField($container) {
        var $item = $('<div class="dog-id-phone-number-item"></div>');
        var $input = $('<input type="tel" name="phone_numbers[]" class="dog-id-input dog-id-phone-input" placeholder="Phone number">');
        var $removeButton = $('<button type="button" class="dog-id-remove-phone dashicons dashicons-minus"></button>');

        $item.append($input).append($removeButton);
        $container.append($item);

        updatePhoneRemoveButtons($container);
    }

    /**
     * Remove phone number field
     */
    function removePhoneNumberField($item) {
        $item.remove();
        updatePhoneRemoveButtons($('#phone-numbers-container'));
    }

    /**
     * Update phone remove buttons visibility
     */
    function updatePhoneRemoveButtons($container) {
        var $items = $container.find('.dog-id-phone-number-item');
        var $removeButtons = $container.find('.dog-id-remove-phone');

        if ($items.length <= 1) {
            $removeButtons.hide();
        } else {
            $removeButtons.show();
        }
    }

    /**
     * Regenerate token
     */
    function regenerateToken($tokenInput) {
        if (confirm(dog_id_tags_ajax.regenerate_confirm)) {
            $.ajax({
                url: dog_id_tags_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'dog_id_regenerate_token',
                    nonce: dog_id_tags_ajax.nonce
                },
                success: function (response) {
                    if (response.success) {
                        $tokenInput.val(response.data.token);
                    } else {
                        showTokenMessage(dog_id_tags_ajax.token_error, 'error');
                    }
                },
                error: function () {
                    showTokenMessage(dog_id_tags_ajax.token_error, 'error');
                }
            });
        }
    }

    /**
     * Copy to clipboard
     */
    function copyToClipboard(text, $button) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(function () {
                showCopySuccess($button);
            }).catch(function () {
                fallbackCopyTextToClipboard(text, $button);
            });
        } else {
            fallbackCopyTextToClipboard(text, $button);
        }
    }

    /**
     * Fallback copy to clipboard
     */
    function fallbackCopyTextToClipboard(text, $button) {
        var textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.position = "fixed";
        textArea.style.left = "-999999px";
        textArea.style.top = "-999999px";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();

        try {
            document.execCommand('copy');
            showCopySuccess($button);
        } catch (err) {
            showCopySuccess($button, false);
        }

        document.body.removeChild(textArea);
    }

    /**
     * Show copy success
     */
    function showCopySuccess($button, success) {
        if (success === false) {
            alert(dog_id_tags_ajax.copy_failed);
            return;
        }

        var originalText = $button.html();
        $button.html('<span class="dashicons dashicons-yes"></span> ' + dog_id_tags_ajax.copied);

        setTimeout(function () {
            $button.html(originalText);
        }, 2000);
    }

    /**
     * Validate phone number
     */
    function isValidPhoneNumber(phone) {
        // Remove all non-digit characters
        var digits = phone.replace(/\D/g, '');

        // Check if phone number has at least 10 digits
        return digits.length >= 10;
    }

    /**
     * Initialize rich text editors
     */
    function initializeRichTextEditors() {
        // For now, just add basic styling to textareas
        $('.dog-id-rich-editor').each(function () {
            var $textarea = $(this);

            // Add character counter
            var $counter = $('<div class="dog-id-character-counter"></div>');
            $textarea.after($counter);

            updateCharacterCounter($textarea, $counter);

            $textarea.on('input', function () {
                updateCharacterCounter($textarea, $counter);
            });
        });
    }

    /**
     * Update character counter
     */
    function updateCharacterCounter($textarea, $counter) {
        var maxLength = 1000;
        var currentLength = $textarea.val().length;
        var remaining = maxLength - currentLength;

        $counter.text(currentLength + ' / ' + maxLength + ' characters');

        if (remaining < 50) {
            $counter.addClass('dog-id-counter-warning');
        } else {
            $counter.removeClass('dog-id-counter-warning');
        }
    }

    /**
     * Apply form styling from settings
     */
    function applyFormStyling() {
        var $form = $('.dog-id-customer-form-container');

        if ($form.length === 0) {
            return;
        }

        // Apply custom CSS if available
        if (dog_id_tags_ajax.custom_css) {
            var $style = $('<style>' + dog_id_tags_ajax.custom_css + '</style>');
            $('head').append($style);
        }
    }

    /**
     * Display form message
     */
    function displayFormMessage(message, type) {
        var $messages = $('#dog-id-form-messages');
        var $message = $('<div class="dog-id-message dog-id-message-' + type + '">' + message + '</div>');

        $messages.html($message);

        // Auto-hide success messages
        if (type === 'success') {
            setTimeout(function () {
                $message.fadeOut(function () {
                    $(this).remove();
                });
            }, 5000);
        }

        // Scroll to message
        $messages[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    /**
     * Display form errors
     */
    function displayFormErrors(errors) {
        var errorMessage = '<ul>';
        for (var i = 0; i < errors.length; i++) {
            errorMessage += '<li>' + errors[i] + '</li>';
        }
        errorMessage += '</ul>';

        displayFormMessage(errorMessage, 'error');
    }

    /**
     * Print profile
     */
    function printProfile() {
        window.print();
    }

    /**
     * Share profile
     */
    function shareProfile() {
        if (navigator.share) {
            navigator.share({
                title: 'Haustierprofil',
                text: 'Sehen Sie sich dieses Haustierprofil an!',
                url: window.location.href
            }).catch(function (error) {
                console.log('Fehler beim Teilen:', error);
            });
        } else {
            // Fallback: copy URL to clipboard
            copyToClipboard(window.location.href, $('.dog-id-share-profile'));
        }
    }

    /**
     * Edit profile
     */
    function editProfile() {
        // This would typically open an edit form or redirect to edit page
        alert('Bearbeitungsfunktion würde hier implementiert werden');
    }

    /**
     * Download QR code
     */
    function downloadQRCode(imageData, format) {
        var link = document.createElement('a');
        link.download = 'dog-id-qr-code.' + format;
        link.href = imageData;
        link.click();
    }

    /**
     * Show token message
     */
    function showTokenMessage(message, type) {
        var $container = $('.dog-id-token-container');
        var $message = $('<div class="dog-id-token-message dog-id-token-message-' + type + '">' + message + '</div>');

        $container.append($message);

        setTimeout(function () {
            $message.fadeOut(function () {
                $(this).remove();
            });
        }, 3000);
    }
    
})(jQuery);
