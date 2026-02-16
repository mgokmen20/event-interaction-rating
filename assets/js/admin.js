jQuery(document).ready(function($) {
    // Handle export button click
    $('form[name="eir_export"]').on('submit', function(e) {
        e.preventDefault();
        
        const exportType = $(this).find('select[name="eir_export_type"]').val();
        
        $.ajax({
            url: eir_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'eir_export_data',
                nonce: eir_admin.nonce,
                export_type: exportType
            },
            success: function(response) {
                if (response.success) {
                    // Create download link
                    const link = document.createElement('a');
                    link.href = response.data.url;
                    link.download = response.data.filename;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                } else {
                    alert('Export failed: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Export error:', error);
                alert('Export failed. Please try again.');
            }
        });
    });

    // Handle custom CSS save
    $('form[name="eir_save_css"]').on('submit', function(e) {
        e.preventDefault();
        
        const css = $(this).find('textarea[name="eir_custom_css"]').val();
        
        $.ajax({
            url: eir_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'eir_save_css',
                nonce: eir_admin.nonce,
                css: css
            },
            success: function(response) {
                if (response.success) {
                    alert('CSS saved successfully!');
                } else {
                    alert('Failed to save CSS: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Save CSS error:', error);
                alert('Failed to save CSS. Please try again.');
            }
        });
    });

    // Handle post type checkboxes
    $('input[name^="eir_settings[post_types]"]').on('change', function() {
        const $checkbox = $(this);
        const postType = $checkbox.val();
        
        if ($checkbox.is(':checked')) {
            // Show meta box for this post type
            $('#' + postType + '_eir_event_settings').show();
        } else {
            // Hide meta box for this post type
            $('#' + postType + '_eir_event_settings').hide();
        }
    });

    // Initialize date picker for end date
    $('input[name="eir_end_date"]').datetimepicker({
        dateFormat: 'yy-mm-dd',
        timeFormat: 'HH:mm',
        stepMinute: 15
    });

    // Handle settings form submission
    $('form[name="eir_settings"]').on('submit', function(e) {
        const $form = $(this);
        const $submitButton = $form.find('input[type="submit"]');
        
        // Disable submit button
        $submitButton.prop('disabled', true);
        
        // Show loading indicator
        $submitButton.after('<span class="spinner is-active"></span>');
        
        // Submit form
        $.ajax({
            url: $form.attr('action'),
            type: 'POST',
            data: $form.serialize(),
            success: function(response) {
                if (response.success) {
                    alert('Settings saved successfully!');
                } else {
                    alert('Failed to save settings: ' + response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('Save settings error:', error);
                alert('Failed to save settings. Please try again.');
            },
            complete: function() {
                // Re-enable submit button
                $submitButton.prop('disabled', false);
                // Remove loading indicator
                $form.find('.spinner').remove();
            }
        });
        
        e.preventDefault();
    });

    // Update statistics periodically
    function updateStatistics() {
        $.ajax({
            url: eir_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'eir_get_stats',
                nonce: eir_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateStatsDisplay(response.data);
                }
            }
        });
    }

    function updateStatsDisplay(stats) {
        $('.eir-stat-box:nth-child(1) .eir-stat-number').text(stats.total_votes);
        $('.eir-stat-box:nth-child(2) .eir-stat-number').text(stats.active_events);
        $('.eir-stat-box:nth-child(3) .eir-stat-number').text(stats.average_rating);
    }

    // Update statistics every 30 seconds
    setInterval(updateStatistics, 30000);
    // Initial update
    updateStatistics();
}); 