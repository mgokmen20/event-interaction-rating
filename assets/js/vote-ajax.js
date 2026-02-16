// IIFE ile jQuery kapsülleme yapıyoruz ($)
jQuery.noConflict();
(function($) {
    // DOM hazır olduğunda çalışacak kod
    $(document).ready(function() {
        console.log('Vote AJAX handler initialized (noConflict mode)');
        
        // AJAX URL ve nonce tanımla (eğer eir_ajax tanımlı değilse)
        var ajax_url = (typeof eir_ajax !== 'undefined') ? eir_ajax.ajax_url : 
                      ((typeof EIR_DATA !== 'undefined') ? EIR_DATA.ajax_url : '');
        
        var security = (typeof eir_ajax !== 'undefined') ? eir_ajax.nonce : 
                     ((typeof EIR_DATA !== 'undefined') ? EIR_DATA.nonce : '');
        
        console.log('AJAX URL:', ajax_url);
        
        if (!ajax_url) {
            console.error('EIR: AJAX URL bulunamadı!');
            return;
        }
        
        // Like ve Dislike butonları
        $('.eir-like, .eir-dislike').on('click', function() {
            var $button = $(this);
            var postId = $button.data('post-id');
            var voteType = $button.data('vote-type');
            
            console.log('Sending vote: ' + voteType + ' for post ' + postId);
            
            $.ajax({
                url: ajax_url,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'eir_vote',
                    post_id: postId,
                    vote_type: voteType,
                    security: security
                },
                success: function(response) {
                    console.log('Vote success:', response);
                    if(response.success) {
                        // Butonları güncelle
                        $('.eir-like .eir-count').text(response.data.like || 0);
                        $('.eir-dislike .eir-count').text(response.data.dislike || 0);
                        
                        // Aktif sınıfı ekle
                        $('.eir-like, .eir-dislike').removeClass('active');
                        $button.addClass('active');
                    } else {
                        console.error('Vote error:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Vote AJAX error:', error);
                    console.error('Response:', xhr.responseText);
                }
            });
        });
        
        // Katılım butonları
        $('.eir-attend, .eir-not-attend').on('click', function() {
            if ($(this).hasClass('disabled')) {
                return;
            }
            
            var $button = $(this);
            var postId = $button.data('post-id');
            var voteType = $button.data('vote-type');
            
            console.log('Sending attendance: ' + voteType + ' for post ' + postId);
            
            $.ajax({
                url: ajax_url,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'eir_vote',
                    post_id: postId,
                    vote_type: voteType,
                    security: security
                },
                success: function(response) {
                    console.log('Attendance success:', response);
                    if(response.success) {
                        // Butonları güncelle
                        $('.eir-attend .eir-count').text(response.data.attend || 0);
                        $('.eir-not-attend .eir-count').text(response.data.not_attend || 0);
                        
                        // Aktif sınıfı ekle
                        $('.eir-attend, .eir-not-attend').removeClass('active');
                        $button.addClass('active');
                    } else {
                        console.error('Attendance error:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Attendance AJAX error:', error);
                    console.error('Response:', xhr.responseText);
                }
            });
        });
        
        // Yıldız derecelendirme
        $('.eir-star').on('click', function() {
            var $star = $(this);
            var rating = $star.data('rating');
            var postId = $star.closest('.eir-stars').data('post-id');
            
            console.log('Sending rating: ' + rating + ' for post ' + postId);
            
            $.ajax({
                url: ajax_url,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'eir_vote',
                    post_id: postId,
                    vote_type: 'rating',
                    rating: rating,
                    security: security
                },
                success: function(response) {
                    console.log('Rating success:', response);
                    if(response.success) {
                        // Yıldızları güncelle
                        var average = parseFloat(response.data.average) || 0;
                        $('.eir-stars[data-post-id="' + postId + '"] .eir-star').each(function(index) {
                            var star = index + 1;
                            var $icon = $(this).find('i');
                            if (star <= average) {
                                $icon.removeClass('far').addClass('fas text-warning');
                            } else {
                                $icon.removeClass('fas text-warning').addClass('far');
                            }
                        });
                        
                        // Yazıyı güncelle
                        var $ratingText = $('.eir-stars[data-post-id="' + postId + '"]').closest('div').find('small');
                        $ratingText.text(average.toFixed(1) + ' (' + (response.data.total || 0) + ')');
                    } else {
                        console.error('Rating error:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Rating AJAX error:', error);
                    console.error('Response:', xhr.responseText);
                }
            });
        });
    });
})(jQuery); 