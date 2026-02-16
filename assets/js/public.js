jQuery.noConflict();
(function($) {
    $(document).ready(function() {
        console.log('EIR plugin main script loaded');
        
        // Detect browser language for frontend translations
        var detectBrowserLanguage = function() {
            // Önce tarayıcı dilini kontrol et (öncelikli)
            var userLang = navigator.language || navigator.userLanguage;
            console.log('Browser language detected: ' + userLang);
            
            if (userLang) {
                userLang = userLang.split('-')[0].toLowerCase();
                
                // Check if we support this language
                var supportedLanguages = ['en', 'tr', 'de', 'fr', 'es'];
                if (supportedLanguages.indexOf(userLang) !== -1) {
                    console.log('Using browser language: ' + userLang);
                    return userLang;
                }
            }
            
            // Tarayıcı dili desteklenmiyorsa WordPress'ten gelen dil bilgisini kullan
            if (typeof eir_language !== 'undefined' && eir_language.current) {
                console.log('Using WordPress language: ' + eir_language.current);
                return eir_language.current;
            }
            
            console.log('Using default language: en');
            return 'en'; // Default language is English
        };
        
        // Apply the language class to the voting container
        var userLanguage = detectBrowserLanguage();
        $('.eir-voting-container').addClass('eir-lang-' + userLanguage);
        console.log('EIR detected language: ' + userLanguage);
        
        // Test function to change language (for debugging)
        window.changeEIRLanguage = function(lang) {
            if (['en', 'tr', 'de', 'fr', 'es'].indexOf(lang) !== -1) {
                $('.eir-voting-container').removeClass('eir-lang-en eir-lang-tr eir-lang-de eir-lang-fr eir-lang-es');
                $('.eir-voting-container').addClass('eir-lang-' + lang);
                console.log('EIR language changed to: ' + lang);
            }
        };
        
        
        // Butonlara hover etkinliği
        $('.eir-like, .eir-dislike, .eir-attend, .eir-not-attend').hover(
            function() { $(this).css('opacity', '0.9'); },
            function() { $(this).css('opacity', '1'); }
        );
        
        // Yıldızların hover etkinlikleri
        $('.eir-star').hover(
            function() {
                var rating = $(this).data('rating');
                var $stars = $(this).parent().find('.eir-star');
                
                $stars.each(function(index) {
                    var star = index + 1;
                    var $icon = $(this).find('i');
                    
                    if (star <= rating) {
                        $icon.addClass('hover');
                    }
                });
            },
            function() {
                $('.eir-star i').removeClass('hover');
            }
        );
    });
})(jQuery); 