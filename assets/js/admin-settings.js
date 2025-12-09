/**
 * DOG ID Tags Admin Settings JavaScript
 */

(function ($) {
    'use strict';

    $(document).ready(function () {
        // Initialize settings page functionality
        initializeSettingsPage();

        // Initialize category management
        initializeCategoryManagement();

        // Initialize color scheme preview
        initializeColorSchemePreview();

        // Initialize form validation
        initializeFormValidation();
    });

    /**
     * Initialize settings page
     */
    function initializeSettingsPage() {
        // Add loading states to save button
        var $saveButton = $('.dog-id-save-button');
        var $form = $('.dog-id-settings-form');

        if ($form.length > 0 && $saveButton.length > 0) {
            $form.on('submit', function () {
                var originalText = $saveButton.val();

                // Add loading state
                $saveButton.val('Saving...').prop('disabled', true);

                // Re-enable after a delay if page doesn't reload (fallback)
                // But normally the page reload will happen
                setTimeout(function () {
                    $saveButton.val(originalText).prop('disabled', false);
                }, 5000);
            });
        }

        // Initialize tooltips
        initializeTooltips();
    }

    /**
     * Initialize category management
     */
    function initializeCategoryManagement() {
        var $categoriesContainer = $('.dog-id-categories-container');

        if ($categoriesContainer.length === 0) {
            return;
        }

        // Initialize category selection with enhanced UI
        initializeCategorySelection();

        // Initialize category search (only if search field exists)
        if ($('.dog-id-category-search').length > 0) {
            initializeCategorySearch();
        }

        // Initialize bulk actions (buttons should already exist in HTML)
        initializeBulkActions();
    }

    /**
     * Initialize enhanced category selection
     */
    function initializeCategorySelection() {
        var $checkboxes = $('.dog-id-category-checkbox');

        // Add visual feedback for selections
        $checkboxes.on('change', function () {
            var $checkbox = $(this);
            var $item = $checkbox.closest('.dog-id-category-item');

            if ($checkbox.is(':checked')) {
                $item.addClass('dog-id-category-selected');
                animateSelection($item, true);
            } else {
                $item.removeClass('dog-id-category-selected');
                animateSelection($item, false);
            }

            updateSelectedCount();
        });

        // Initialize already checked items
        $('.dog-id-category-checkbox:checked').each(function () {
            $(this).closest('.dog-id-category-item').addClass('dog-id-category-selected');
        });

        // Update selected count on page load
        updateSelectedCount();

        // Add hover effects
        $('.dog-id-category-item').hover(
            function () {
                $(this).addClass('dog-id-category-hover');
            },
            function () {
                $(this).removeClass('dog-id-category-hover');
            }
        );
    }

    /**
     * Initialize category search
     */
    function initializeCategorySearch() {
        var $searchInput = $('.dog-id-category-search');

        if ($searchInput.length === 0) {
            return;
        }

        // Implement real-time search
        var searchTimeout;
        $searchInput.on('input', function () {
            clearTimeout(searchTimeout);

            var searchTerm = $(this).val().toLowerCase();

            searchTimeout = setTimeout(function () {
                filterCategories(searchTerm);
            }, 300);
        });

        // Add search icon functionality
        $('.dog-id-categories-search-container .dashicons-search').on('click', function () {
            $searchInput.focus();
        });
    }

    /**
     * Filter categories based on search term
     */
    function filterCategories(searchTerm) {
        var $items = $('.dog-id-category-item');
        var visibleCount = 0;

        $items.each(function () {
            var $item = $(this);
            var categoryName = $item.data('category-name') || '';
            var categoryDescription = $item.data('category-description') || '';

            if (categoryName.indexOf(searchTerm) !== -1 || categoryDescription.indexOf(searchTerm) !== -1) {
                $item.show();
                visibleCount++;
            } else {
                $item.hide();
            }
        });

        // Update search results message
        updateSearchResults(visibleCount, searchTerm);
    }

    /**
     * Update search results message
     */
    function updateSearchResults(visibleCount, searchTerm) {
        var $existingMessage = $('.dog-id-search-results');

        if (searchTerm === '') {
            $existingMessage.remove();
            return;
        }

        var message = visibleCount === 0
            ? 'No categories found matching "' + searchTerm + '"'
            : 'Found ' + visibleCount + ' categor' + (visibleCount === 1 ? 'y' : 'ies') + ' matching "' + searchTerm + '"';

        if ($existingMessage.length === 0) {
            var $message = $('<div class="dog-id-search-results"></div>').text(message);
            $('.dog-id-categories-search-container').append($message);
        } else {
            $existingMessage.text(message);
        }
    }

    /**
     * Initialize bulk actions
     */
    function initializeBulkActions() {
        // Bulk select functionality
        $('.dog-id-bulk-select').on('click', function (e) {
            e.preventDefault();
            $('.dog-id-category-checkbox:visible').prop('checked', true).trigger('change');
        });

        // Bulk deselect functionality
        $('.dog-id-bulk-deselect').on('click', function (e) {
            e.preventDefault();
            $('.dog-id-category-checkbox:visible').prop('checked', false).trigger('change');
        });
    }

    /**
     * Initialize color scheme preview
     */
    function initializeColorSchemePreview() {
        var $colorPickers = $('.dog-id-color-picker');

        if ($colorPickers.length === 0) {
            return;
        }

        // Create enhanced preview container
        var $previewContainer = $('<div class="dog-id-color-preview-enhanced"></div>');
        $previewContainer.html(
            '<h4>Live Preview</h4>' +
            '<div class="dog-id-preview-device">' +
            '<div class="dog-id-preview-screen">' +
            '<div class="dog-id-preview-form">' +
            '<div class="dog-id-preview-header">Pet Profile Form</div>' +
            '<div class="dog-id-preview-field">' +
            '<label>Pet Name</label>' +
            '<input type="text" placeholder="Enter pet name">' +
            '</div>' +
            '<div class="dog-id-preview-field">' +
            '<label>Species</label>' +
            '<select><option>Select species</option></select>' +
            '</div>' +
            '<button class="dog-id-preview-button">Save Profile</button>' +
            '</div>' +
            '</div>' +
            '</div>'
        );

        $('.dog-id-appearance-section').append($previewContainer);

        // Update preview in real-time
        $colorPickers.on('input change', function () {
            updateEnhancedColorPreview();
        });

        // Initial preview update
        updateEnhancedColorPreview();
    }

    /**
     * Update enhanced color preview
     */
    function updateEnhancedColorPreview() {
        var bgColor = $('#dog_id_form_background_color').val();
        var textColor = $('#dog_id_form_text_color').val();
        var buttonColor = $('#dog_id_form_button_color').val();
        var buttonTextColor = $('#dog_id_form_button_text_color').val();

        var $preview = $('.dog-id-preview-form');

        // Apply colors to preview
        $preview.css({
            'background-color': bgColor,
            'color': textColor
        });

        $preview.find('label').css('color', textColor);
        $preview.find('input, select').css({
            'color': textColor,
            'border-color': textColor + '40',
            'background-color': bgColor
        });

        $preview.find('button').css({
            'background-color': buttonColor,
            'color': buttonTextColor
        });

        // Add hover effects
        var hoverButtonColor = adjustBrightness(buttonColor, -20);
        $preview.find('button').hover(
            function () {
                $(this).css('background-color', hoverButtonColor);
            },
            function () {
                $(this).css('background-color', buttonColor);
            }
        );
    }

    /**
     * Initialize form validation
     */
    function initializeFormValidation() {
        var $form = $('.dog-id-settings-form');

        if ($form.length === 0) {
            return;
        }

        // Add real-time validation
        $form.find('input, textarea, select').on('blur change', function () {
            validateField($(this));
        });

        // Form submission validation
        $form.on('submit', function (e) {
            var isValid = true;

            $(this).find('input[required], textarea[required], select[required]').each(function () {
                if (!validateField($(this))) {
                    isValid = false;
                }
            });

            if (!isValid) {
                e.preventDefault();
                showValidationErrors();
            }
        });
    }

    /**
     * Validate individual field
     */
    function validateField($field) {
        var isValid = true;
        var value = $field.val().trim();
        var fieldName = $field.attr('name');

        // Remove previous validation state
        $field.removeClass('dog-id-valid dog-id-invalid');
        $field.siblings('.dog-id-validation-message').remove();

        // Required field validation
        if ($field.prop('required') && value === '') {
            isValid = false;
        }

        // Email validation
        if (fieldName === 'dog_id_admin_email' && value !== '') {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                isValid = false;
            }
        }

        // Number validation
        if ($field.attr('type') === 'number' && value !== '') {
            var min = parseInt($field.attr('min')) || 0;
            var max = parseInt($field.attr('max')) || 9999;
            var numValue = parseInt(value);

            if (isNaN(numValue) || numValue < min || numValue > max) {
                isValid = false;
            }
        }

        // Apply validation state
        if (isValid) {
            $field.addClass('dog-id-valid');
        } else {
            $field.addClass('dog-id-invalid');
            showFieldError($field, getValidationMessage($field, isValid));
        }

        return isValid;
    }

    /**
     * Show field error
     */
    function showFieldError($field, message) {
        var $error = $('<div class="dog-id-validation-message dog-id-validation-error"></div>').text(message);
        $field.after($error);
    }

    /**
     * Get validation message
     */
    function getValidationMessage($field, isValid) {
        if (isValid) return '';

        var fieldName = $field.attr('name');
        var fieldType = $field.attr('type');

        if ($field.prop('required') && $field.val().trim() === '') {
            return 'This field is required';
        }

        if (fieldType === 'email' && $field.val() !== '') {
            return 'Please enter a valid email address';
        }

        if (fieldType === 'number') {
            var min = $field.attr('min');
            var max = $field.attr('max');
            return 'Please enter a number between ' + min + ' and ' + max;
        }

        return 'Please enter a valid value';
    }

    /**
     * Show validation errors
     */
    function showValidationErrors() {
        var $firstError = $('.dog-id-invalid').first();
        if ($firstError.length > 0) {
            $firstError.focus();

            // Scroll to first error
            $('html, body').animate({
                scrollTop: $firstError.offset().top - 100
            }, 500);
        }
    }

    /**
     * Initialize tooltips
     */
    function initializeTooltips() {
        // Add tooltips to help icons
        $('.dog-id-help-icon').each(function () {
            var $icon = $(this);
            var tooltipText = $icon.attr('data-tooltip');

            $icon.attr('title', tooltipText);

            // Initialize tooltip plugin if available
            if (typeof $.fn.tooltip === 'function') {
                $icon.tooltip({
                    position: { my: 'left center', at: 'right center' },
                    tooltipClass: 'dog-id-tooltip'
                });
            }
        });
    }

    /**
     * Update selected count
     */
    function updateSelectedCount() {
        var selectedCount = $('.dog-id-category-checkbox:checked').length;
        var totalCount = $('.dog-id-category-checkbox').length;

        $('.dog-id-selected-count').text(selectedCount + ' of ' + totalCount + ' selected');
    }

    /**
     * Animate selection
     */
    function animateSelection($item, selected) {
        if (selected) {
            $item.css('transform', 'scale(1.02)');
            setTimeout(function () {
                $item.css('transform', 'scale(1)');
            }, 200);
        }
    }

    /**
     * Adjust color brightness
     */
    function adjustBrightness(hex, percent) {
        // Remove # if present
        hex = hex.replace(/^#/, '');

        // Parse to RGB
        var num = parseInt(hex, 16);
        var amt = Math.round(2.55 * percent);
        var R = (num >> 16) + amt;
        var G = (num >> 8 & 0x00FF) + amt;
        var B = (num & 0x0000FF) + amt;

        // Ensure values are within bounds
        R = R > 255 ? 255 : R < 0 ? 0 : R;
        G = G > 255 ? 255 : G < 0 ? 0 : G;
        B = B > 255 ? 255 : B < 0 ? 0 : B;

        // Convert back to hex
        return '#' + (0x1000000 + R * 0x10000 + G * 0x100 + B).toString(16).slice(1);
    }

})(jQuery);