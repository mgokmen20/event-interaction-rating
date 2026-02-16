(function($) {
    'use strict';

    /**
     * Admin JavaScript functionality
     */
    $(document).ready(function() {
        // Initialize rating preview
        initRatingPreview();
        
        // Initialize settings form
        initSettingsForm();
        
        // Initialize color picker if available
        if ($.fn.wpColorPicker) {
            $('.eir-color-picker').wpColorPicker();
        }

        // Handle settings form submission
        $('#eir-settings-form').on('submit', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $submitButton = $form.find('input[type="submit"]');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: $form.serialize() + '&action=eir_save_settings',
                beforeSend: function() {
                    $submitButton.attr('disabled', true);
                    $('.eir-message').remove();
                },
                success: function(response) {
                    const messageClass = response.success ? 'eir-success' : 'eir-error';
                    const message = response.data.message || (response.success ? 'Settings saved successfully.' : 'An error occurred.');
                    
                    $form.prepend(`<div class="eir-message ${messageClass}">${message}</div>`);
                },
                error: function() {
                    $form.prepend('<div class="eir-message eir-error">Server error occurred.</div>');
                },
                complete: function() {
                    $submitButton.attr('disabled', false);
                    
                    // Auto-hide message after 3 seconds
                    setTimeout(function() {
                        $('.eir-message').fadeOut(function() {
                            $(this).remove();
                        });
                    }, 3000);
                }
            });
        });

        // Handle event statistics refresh
        $('.eir-refresh-stats').on('click', function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const eventId = $button.data('event-id');
            
            if (!eventId) {
                return;
            }

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'eir_refresh_stats',
                    event_id: eventId,
                    nonce: eir_admin.nonce
                },
                beforeSend: function() {
                    $button.attr('disabled', true);
                },
                success: function(response) {
                    if (response.success) {
                        // Update statistics display
                        const stats = response.data.stats;
                        $button.closest('tr').find('.eir-attend-count').text(stats.attend);
                        $button.closest('tr').find('.eir-not-attend-count').text(stats.not_attend);
                        $button.closest('tr').find('.eir-like-count').text(stats.likes);
                    } else {
                        alert(response.data.message || 'Failed to refresh statistics.');
                    }
                },
                error: function() {
                    alert('Server error occurred');
                },
                complete: function() {
                    $button.attr('disabled', false);
                }
            });
        });

        // Initialize datepickers if any
        if (typeof $.fn.datepicker === 'function') {
            $('.eir-datepicker').datepicker({
                dateFormat: 'yy-mm-dd'
            });
        }
    });

    /**
     * Initialize rating preview functionality
     */
    function initRatingPreview() {
        const $ratingPreview = $('.eir-rating-preview');
        const $ratingInput = $('#eir-default-rating');
        const $starContainer = $ratingPreview.find('.eir-rating-stars');

        // Update preview when rating changes
        $ratingInput.on('change', function() {
            updateRatingPreview($(this).val());
        });

        // Initial preview update
        updateRatingPreview($ratingInput.val());

        function updateRatingPreview(rating) {
            $starContainer.empty();
            const maxRating = 5;
            rating = Math.min(Math.max(parseFloat(rating) || 0, 0), maxRating);

            for (let i = 1; i <= maxRating; i++) {
                const starClass = i <= rating ? 'fas fa-star' : 'far fa-star';
                $starContainer.append(`<i class="${starClass}"></i>`);
            }
        }
    }

    /**
     * Initialize settings form functionality
     */
    function initSettingsForm() {
        const $form = $('#eir-settings-form');
        const $submitButton = $form.find('.eir-submit-button');

        $form.on('submit', function(e) {
            e.preventDefault();
            
            $submitButton.prop('disabled', true);
            
            const formData = $(this).serialize();
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'eir_save_settings',
                    nonce: eirAdmin.nonce,
                    settings: formData
                },
                success: function(response) {
                    if (response.success) {
                        showMessage('success', eirAdmin.messages.settingsSaved);
                    } else {
                        showMessage('error', response.data.message || eirAdmin.messages.error);
                    }
                },
                error: function() {
                    showMessage('error', eirAdmin.messages.error);
                },
                complete: function() {
                    $submitButton.prop('disabled', false);
                }
            });
        });
    }

    /**
     * Show status message
     */
    function showMessage(type, message) {
        const $message = $('<div>')
            .addClass(`eir-${type}`)
            .text(message)
            .hide();

        $('.eir-admin-content').prepend($message);
        $message.slideDown();

        setTimeout(function() {
            $message.slideUp(function() {
                $(this).remove();
            });
        }, 3000);
    }

})(jQuery); 