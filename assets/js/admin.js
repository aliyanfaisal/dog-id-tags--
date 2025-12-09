/**
 * DOG ID Tags Admin JavaScript
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        // Initialize color picker reset buttons
        initializeColorPickers();

        // Initialize settings form
        initializeSettingsForm();

        // Note: Category selection and search are handled by admin-settings.js
        // to avoid duplicate UI elements and conflicting behavior.
    });

    // Category selection UI is implemented in admin-settings.js
    // to keep all category-related controls in one place.

    /**
     * Initialize color picker reset functionality
     */
    function initializeColorPickers() {
        $('.dog-id-reset-color').on('click', function(e) {
            e.preventDefault();
            
            var $button = $(this);
            var $colorPicker = $button.siblings('.dog-id-color-picker');
            var defaultColor = $button.data('default');
            
            // Reset color picker
            $colorPicker.val(defaultColor);
            
            // Add visual feedback
            $button.addClass('dog-id-reset-success');
            setTimeout(function() {
                $button.removeClass('dog-id-reset-success');
            }, 1000);
        });
    }

    /**
     * Initialize settings form
     */
    function initializeSettingsForm() {
        var $form = $('.dog-id-settings-form');
        
        if ($form.length === 0) {
            return;
        }

        // Reset to defaults functionality
        $('.dog-id-reset-settings').on('click', function(e) {
            e.preventDefault();
            
            if (confirm(dog_id_tags_admin.reset_confirm)) {
                resetToDefaults();
            }
        });
    }

    // Category search UI is implemented in admin-settings.js
    // to avoid duplicate search inputs.

    /**
     * Reset all settings to defaults
     */
    function resetToDefaults() {
        var data = {
            action: 'dog_id_reset_settings',
            nonce: dog_id_tags_admin.nonce
        };

        $.ajax({
            url: dog_id_tags_admin.ajax_url,
            type: 'POST',
            data: data,
            beforeSend: function() {
                $('.dog-id-reset-settings').text(dog_id_tags_admin.resetting + '...').prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    // Reset form fields
                    $('.dog-id-color-picker').each(function() {
                        var $button = $(this).siblings('.dog-id-reset-color');
                        var defaultColor = $button.data('default');
                        $(this).val(defaultColor);
                    });
                    
                    // Reset textareas
                    $('.dog-id-textarea, .dog-id-css-editor').val('');
                    
                    // Reset checkboxes
                    $('.dog-id-category-checkbox').prop('checked', false);
                    $('.dog-id-category-item').removeClass('dog-id-category-selected');
                    
                    // Show success message
                    showAdminNotice(dog_id_tags_admin.reset_success, 'success');
                } else {
                    showAdminNotice(dog_id_tags_admin.reset_error, 'error');
                }
            },
            error: function() {
                showAdminNotice(dog_id_tags_admin.reset_error, 'error');
            },
            complete: function() {
                $('.dog-id-reset-settings').text(dog_id_tags_admin.reset_button).prop('disabled', false);
            }
        });
    }

    /**
     * Show admin notice
     */
    function showAdminNotice(message, type) {
        var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
        $('.dog-id-settings-header').after($notice);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $notice.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }

    /**
     * Initialize color scheme preview
     */
    function initializeColorSchemePreview() {
        var $colorPickers = $('.dog-id-color-picker');
        
        if ($colorPickers.length === 0) {
            return;
        }

        // Create preview container
        var $previewContainer = $('<div class="dog-id-color-preview"></div>');
        $previewContainer.html('<h4>' + dog_id_tags_admin.color_preview + '</h4>' +
                              '<div class="dog-id-preview-form">' +
                              '<div class="dog-id-preview-field">' +
                              '<label>' + dog_id_tags_admin.sample_label + '</label>' +
                              '<input type="text" placeholder="' + dog_id_tags_admin.sample_input + '">' +
                              '</div>' +
                              '<button class="dog-id-preview-button">' + dog_id_tags_admin.sample_button + '</button>' +
                              '</div>');
        
        $('.dog-id-appearance-section').append($previewContainer);

        // Update preview when colors change
        $colorPickers.on('change', function() {
            updateColorPreview();
        });

        // Initial preview update
        updateColorPreview();
    }

    /**
     * Update color scheme preview
     */
    function updateColorPreview() {
        var bgColor = $('#dog_id_form_background_color').val();
        var textColor = $('#dog_id_form_text_color').val();
        var buttonColor = $('#dog_id_form_button_color').val();
        var buttonTextColor = $('#dog_id_form_button_text_color').val();

        var $preview = $('.dog-id-preview-form');
        $preview.css('background-color', bgColor);
        $preview.find('label').css('color', textColor);
        $preview.find('input').css({
            'color': textColor,
            'border-color': textColor + '40'
        });
        $preview.find('button').css({
            'background-color': buttonColor,
            'color': buttonTextColor
        });
    }

    // Initialize color scheme preview if on appearance section
    if ($('.dog-id-appearance-section').length > 0) {
        initializeColorSchemePreview();
    }

    function openLightbox(src){
        var $lb = $('#dog-id-lightbox');
        if ($lb.length === 0) {
            $lb = $('<div id="dog-id-lightbox" class="dog-id-lightbox"><div class="dog-id-lightbox-content"><img class="dog-id-lightbox-image" alt=""><button type="button" class="dog-id-lightbox-close" aria-label="Close">&times;</button></div></div>');
            $('body').append($lb);
        }
        $lb.find('.dog-id-lightbox-image').attr('src', src);
        $lb.css('display', 'flex');
    }

    function closeLightbox(){
        var $lb = $('#dog-id-lightbox');
        $lb.css('display', 'none');
        $lb.find('.dog-id-lightbox-image').attr('src', '');
    }

    function normalizeImageUrl(url){
        if (!url) { return url; }
        return url
            .replace(/-scaled(?=\.(jpe?g|png|gif)(\?.*)?$)/i, '')
            .replace(/-\d{2,4}x\d{2,4}(?=\.(jpe?g|png|gif)(\?.*)?$)/i, '');
    }

    $(document).on('click', '.dog-id-admin-images img', function(e){
        e.preventDefault();
        var src = $(this).attr('data-full') || normalizeImageUrl($(this).attr('src'));
        openLightbox(src);
    });
    $(document).on('click', '.dog-id-lightbox-close', function(e){ e.preventDefault(); closeLightbox(); });
    $(document).on('click', '#dog-id-lightbox', function(e){ if (e.target === this) { closeLightbox(); } });

})(jQuery);
