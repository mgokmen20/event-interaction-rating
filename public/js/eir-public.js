jQuery(document).ready(function($) {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();

    // Handle attendance and like buttons
    $('.eir-button').on('click', function(e) {
        e.preventDefault();
        var $button = $(this);
        var action = $button.data('action');
        var postId = $button.data('post-id');
        
        // Disable button temporarily
        $button.prop('disabled', true);

        $.ajax({
            url: eirAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'eir_handle_' + action,
                post_id: postId,
                nonce: eirAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Update count
                    $button.find('.count').text(response.data.count);
                    
                    // Toggle active state
                    if (action === 'like' || action === 'attendance') {
                        $button.toggleClass('active');
                    }
                    
                    // Update tooltip
                    var newTitle = response.data.active ? 
                        'Kaldır' : 
                        (action === 'like' ? 'Beğen' : 'Katılıyorum');
                    
                    $button.attr('title', newTitle)
                           .tooltip('dispose')
                           .tooltip();
                } else {
                    alert(response.data.message || 'Bir hata oluştu.');
                }
            },
            error: function() {
                alert('Sunucu hatası oluştu. Lütfen tekrar deneyin.');
            },
            complete: function() {
                $button.prop('disabled', false);
            }
        });
    });

    // Handle star rating
    $('.eir-star').on('click', function() {
        var $star = $(this);
        var rating = $star.data('rating');
        var postId = $star.closest('.eir-voting-container').data('post-id');

        $.ajax({
            url: eirAjax.ajaxurl,
            type: 'POST',
            data: {
                action: 'eir_handle_rating',
                rating: rating,
                post_id: postId,
                nonce: eirAjax.nonce
            },
            success: function(response) {
                if (response.success) {
                    // Update stars
                    $('.eir-star').each(function() {
                        var $this = $(this);
                        if ($this.data('rating') <= rating) {
                            $this.find('i').removeClass('far').addClass('fas');
                        } else {
                            $this.find('i').removeClass('fas').addClass('far');
                        }
                    });
                    
                    // Update average rating
                    $('.eir-average-rating').text(response.data.average.toFixed(1));
                    $('.eir-total-ratings').text(response.data.total);
                } else {
                    alert(response.data.message || 'Derecelendirme kaydedilemedi.');
                }
            },
            error: function() {
                alert('Sunucu hatası oluştu. Lütfen tekrar deneyin.');
            }
        });
    });
}); 