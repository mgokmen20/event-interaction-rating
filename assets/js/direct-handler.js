/**
 * Doğrudan AJAX işlemleri için yardımcı fonksiyonlar
 * jQuery bağımlılığı olmayan basit bir AJAX işleyici
 */

// jQuery çakışmalarından kaçınmak için güvenlik kontrolü
if (typeof jQuery !== 'undefined') {
    jQuery.noConflict();
}

// Sayfa yüklendiğinde çalışacak kod
document.addEventListener('DOMContentLoaded', function() {
    console.log('Direct AJAX handler initialized');
    
    // AJAX URL'si
    var ajax_url = '';
    var security = '';
    
    // Öncelikle eir_direct_data değişkenini kontrol et (wp_localize_script ile aktarılan)
    if (typeof eir_direct_data !== 'undefined') {
        ajax_url = eir_direct_data.ajax_url;
        security = eir_direct_data.nonce;
        console.log('Using eir_direct_data for AJAX configuration');
    }
    // Eğer bulunamazsa EIR_DATA objesini kontrol et (sayfa içine gömülen)
    else if (typeof EIR_DATA !== 'undefined') {
        ajax_url = EIR_DATA.ajax_url;
        security = EIR_DATA.nonce;
        console.log('Using EIR_DATA for AJAX configuration');
    }
    
    if (!ajax_url) {
        console.error('EIR: AJAX URL bulunamadı!');
        return;
    }
    
    console.log('AJAX URL:', ajax_url);
    
    // Like/Dislike butonları
    var likeButtons = document.querySelectorAll('.eir-like, .eir-dislike');
    for(var i = 0; i < likeButtons.length; i++) {
        likeButtons[i].addEventListener('click', function(e) {
            var button = this;
            var postId = button.getAttribute('data-post-id');
            var voteType = button.getAttribute('data-vote-type');
            
            console.log('Sending vote: ' + voteType + ' for post ' + postId);
            
            // AJAX isteği gönder
            var data = {
                action: 'eir_vote',
                post_id: postId,
                vote_type: voteType,
                security: security
            };
            
            sendAjaxRequest(ajax_url, data, function(response) {
                console.log('Vote success:', response);
                if(response.success) {
                    // Butonları güncelle
                    updateCounters(response.data);
                    
                    // Aktif sınıfı ekle
                    removeActiveClass('.eir-like, .eir-dislike');
                    button.classList.add('active');
                } else {
                    console.error('Vote error:', response.message);
                }
            });
        });
    }
    
    // Katılım butonları
    var attendButtons = document.querySelectorAll('.eir-attend, .eir-not-attend');
    for(var i = 0; i < attendButtons.length; i++) {
        attendButtons[i].addEventListener('click', function(e) {
            if (this.classList.contains('disabled')) {
                return;
            }
            
            var button = this;
            var postId = button.getAttribute('data-post-id');
            var voteType = button.getAttribute('data-vote-type');
            
            console.log('Sending attendance: ' + voteType + ' for post ' + postId);
            
            // AJAX isteği gönder
            var data = {
                action: 'eir_vote',
                post_id: postId,
                vote_type: voteType,
                security: security
            };
            
            sendAjaxRequest(ajax_url, data, function(response) {
                console.log('Attendance success:', response);
                if(response.success) {
                    // Butonları güncelle
                    updateCounters(response.data);
                    
                    // Aktif sınıfı ekle
                    removeActiveClass('.eir-attend, .eir-not-attend');
                    button.classList.add('active');
                } else {
                    console.error('Attendance error:', response.message);
                }
            });
        });
    }
    
    // Yıldız derecelendirme
    var stars = document.querySelectorAll('.eir-star');
    for(var i = 0; i < stars.length; i++) {
        stars[i].addEventListener('click', function(e) {
            var star = this;
            var rating = star.getAttribute('data-rating');
            var starsContainer = findParentWithClass(star, 'eir-stars');
            var postId = starsContainer.getAttribute('data-post-id');
            
            console.log('Sending rating: ' + rating + ' for post ' + postId);
            
            // AJAX isteği gönder
            var data = {
                action: 'eir_vote',
                post_id: postId,
                vote_type: 'rating',
                rating: rating,
                security: security
            };
            
            sendAjaxRequest(ajax_url, data, function(response) {
                console.log('Rating success:', response);
                if(response.success) {
                    // Yıldızları güncelle
                    updateStars(postId, response.data.average);
                    
                    // Yazıyı güncelle
                    var average = parseFloat(response.data.average) || 0;
                    var ratingText = starsContainer.parentNode.querySelector('small');
                    if (ratingText) {
                        ratingText.textContent = average.toFixed(1) + ' (' + (response.data.total || 0) + ')';
                    }
                } else {
                    console.error('Rating error:', response.message);
                }
            });
        });
    }
    
    // AJAX isteği gönderme fonksiyonu
    function sendAjaxRequest(url, data, callback) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        callback(response);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        console.log('Response text:', xhr.responseText);
                    }
                } else {
                    console.error('AJAX error:', xhr.status);
                }
            }
        };
        
        // Verileri URL formatına dönüştür
        var params = Object.keys(data).map(function(key) {
            return encodeURIComponent(key) + '=' + encodeURIComponent(data[key]);
        }).join('&');
        
        xhr.send(params);
    }
    
    // Sayaçları güncelleme fonksiyonu
    function updateCounters(data) {
        // Like/Dislike sayaçları
        var likeCounters = document.querySelectorAll('.eir-like .eir-count');
        var dislikeCounters = document.querySelectorAll('.eir-dislike .eir-count');
        
        for(var i = 0; i < likeCounters.length; i++) {
            likeCounters[i].textContent = data.like || 0;
        }
        
        for(var i = 0; i < dislikeCounters.length; i++) {
            dislikeCounters[i].textContent = data.dislike || 0;
        }
        
        // Katılım sayaçları
        var attendCounters = document.querySelectorAll('.eir-attend .eir-count');
        var notAttendCounters = document.querySelectorAll('.eir-not-attend .eir-count');
        
        for(var i = 0; i < attendCounters.length; i++) {
            attendCounters[i].textContent = data.attend || 0;
        }
        
        for(var i = 0; i < notAttendCounters.length; i++) {
            notAttendCounters[i].textContent = data.not_attend || 0;
        }
    }
    
    // Yıldızları güncelleme fonksiyonu
    function updateStars(postId, average) {
        var starsContainer = document.querySelector('.eir-stars[data-post-id="' + postId + '"]');
        if (starsContainer) {
            var stars = starsContainer.querySelectorAll('.eir-star');
            for(var i = 0; i < stars.length; i++) {
                var star = i + 1;
                var icon = stars[i].querySelector('i');
                if (star <= average) {
                    icon.classList.remove('far');
                    icon.classList.add('fas', 'text-warning');
                } else {
                    icon.classList.remove('fas', 'text-warning');
                    icon.classList.add('far');
                }
            }
        }
    }
    
    // Aktif sınıfı kaldırma fonksiyonu
    function removeActiveClass(selector) {
        var elements = document.querySelectorAll(selector);
        for(var i = 0; i < elements.length; i++) {
            elements[i].classList.remove('active');
        }
    }
    
    // Parent elementi bulma fonksiyonu
    function findParentWithClass(element, className) {
        while (element) {
            if (element.classList && element.classList.contains(className)) {
                return element;
            }
            element = element.parentNode;
        }
        return null;
    }
}); 