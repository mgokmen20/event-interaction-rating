<?php

class EIR_Public {
    private $plugin_name;
    private $version;

    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;

        // AJAX işleyicilerini ekle
        add_action('wp_ajax_eir_handle_vote', array($this, 'handle_vote_submission'));
        add_action('wp_ajax_nopriv_eir_handle_vote', array($this, 'handle_vote_submission'));
    }

    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            EIR_PLUGIN_URL . 'assets/css/public.css',
            array(),
            $this->version,
            'all'
        );
    }

    public function enqueue_scripts() {
        // Ana JavaScript dosyasını yükle
        wp_enqueue_script(
            $this->plugin_name, 
            EIR_PLUGIN_URL . 'assets/js/public.js', 
            array('jquery'), 
            $this->version, 
            true
        );
        
        // jQuery kapsüllenmiş AJAX işleyici
        wp_enqueue_script(
            $this->plugin_name . '-ajax', 
            EIR_PLUGIN_URL . 'assets/js/vote-ajax.js', 
            array('jquery'), 
            $this->version, 
            true
        );
        
        // jQuery bağımsız direkt AJAX işleyici - jQuery'den sonra yüklendiğinden emin oluyoruz
        wp_enqueue_script(
            $this->plugin_name . '-direct', 
            EIR_PLUGIN_URL . 'assets/js/direct-handler.js', 
            array('jquery', $this->plugin_name, $this->plugin_name . '-ajax'), // jQuery ve diğer scriptlerden sonra yüklensin
            $this->version, 
            true
        );
        
        // WordPress'in mevcut dil ayarını JavaScript'e gönder
        $current_locale = get_locale();
        $language_code = substr($current_locale, 0, 2);
        
        // Zorla dil ayarı kontrol et
        $force_language = get_option('eir_force_language', '');
        if (!empty($force_language)) {
            $language_code = $force_language;
            error_log('EIR Debug - Using forced language: ' . $force_language);
        }
        
        // Debug için detaylı log ekle
        error_log('EIR Debug - WordPress Locale: ' . $current_locale);
        error_log('EIR Debug - Language Code: ' . $language_code);
        error_log('EIR Debug - WPLANG constant: ' . (defined('WPLANG') ? WPLANG : 'Not defined'));
        error_log('EIR Debug - get_option WPLANG: ' . get_option('WPLANG'));
        
        // Desteklenen dilleri kontrol et
        $supported_languages = array('en', 'tr', 'de', 'fr', 'es');
        if (!in_array($language_code, $supported_languages)) {
            $language_code = 'en'; // Desteklenmeyen diller için İngilizce
            error_log('EIR Debug - Unsupported language, using English');
        }
        
        error_log('EIR Debug - Final Language: ' . $language_code);
        
        // AJAX bilgilerini jQuery kapsüllenmiş handler için gönder
        wp_localize_script(
            $this->plugin_name . '-ajax',
            'eir_ajax',
            array(
                'ajax_url' => EIR_PLUGIN_URL . 'ajax-handler.php',
                'nonce' => wp_create_nonce('eir_ajax_nonce'),
                'language' => $language_code
            )
        );
        
        // AJAX bilgilerini direct handler için de ayrıca gönder
        wp_localize_script(
            $this->plugin_name . '-direct',
            'eir_direct_data',
            array(
                'ajax_url' => EIR_PLUGIN_URL . 'ajax-handler.php',
                'nonce' => wp_create_nonce('eir_ajax_nonce'),
                'language' => $language_code
            )
        );
        
        // Ana script için dil bilgisini gönder
        wp_localize_script(
            $this->plugin_name,
            'eir_language',
            array(
                'current' => $language_code
            )
        );
    }

    public function add_voting_interface($content = '') {
        if (!is_single()) {
            return '';
        }

        $post_id = get_the_ID();
        
        // Meta değerlerini al
        $show_likes = get_post_meta($post_id, '_eir_show_likes', true);
        $show_attendance = get_post_meta($post_id, '_eir_show_attendance', true);
        $show_rating = get_post_meta($post_id, '_eir_show_rating', true);
        
        // Varsayılan olarak göster
        if ($show_likes === '') $show_likes = '1';
        if ($show_attendance === '') $show_attendance = '1';
        if ($show_rating === '') $show_rating = '1';
        
        // Hiçbir özellik seçili değilse boş string döndür
        if ($show_likes !== '1' && $show_attendance !== '1' && $show_rating !== '1') {
            return '';
        }

        // Kullanıcının mevcut oylarını al
        $user_votes = $this->get_user_current_votes($post_id);

        // AJAX URL ve nonce'u doğrudan sayfaya ekle
        $ajax_url = EIR_PLUGIN_URL . 'ajax-handler.php';
        $nonce = wp_create_nonce('eir_ajax_nonce');
        
        // jQuery çakışmasını önlemek için ek koruma
        $voting_html = '<script>
            // Tema scriptlerinin jQuery kullanımından korunmak için global değişkeni saklayalım
            var EIR_DATA = {
                ajax_url: "' . $ajax_url . '",
                nonce: "' . $nonce . '"
            };
            console.log("EIR_DATA initialized", EIR_DATA);
            
            // jQuery çakışmalarını önlemek için
            function eirInitialize() {
                // Sayfa tam olarak yüklendiğinde çalışır
                if (document.readyState === "complete") {
                    console.log("EIR: Sayfa yüklendi, butonlar etkinleştiriliyor");
                    // Tüm butonlara doğrudan tıklama olayı dinleyicileri ekle
                    document.querySelectorAll(".eir-like, .eir-dislike, .eir-attend, .eir-not-attend, .eir-star").forEach(function(elem) {
                        // Zaten bir olay dinleyicisi varsa ekleme
                        if (!elem.getAttribute("data-eir-initialized")) {
                            elem.setAttribute("data-eir-initialized", "true");
                        }
                    });
                }
            }
            
            // DOMContentLoaded ve load olaylarını dinle
            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", eirInitialize);
            } else {
                eirInitialize();
            }
            window.addEventListener("load", eirInitialize);
        </script>';
        
        $voting_html .= '<div class="eir-voting-container">';

        // Like/Dislike bölümü
        if ($show_likes === '1') {
            $stats = $this->get_vote_stats($post_id, 'like');
            $like_count = isset($stats['like']) ? $stats['like'] : 0;
            $dislike_count = isset($stats['dislike']) ? $stats['dislike'] : 0;
            
            // Kullanıcının seçimlerini belirle
            $like_class = $user_votes['like'] ? ' active' : '';
            $dislike_class = $user_votes['dislike'] ? ' active' : '';

            $voting_html .= '<div class="btn-group btn-group-sm" role="group">';
            $voting_html .= '<button type="button" class="btn btn-outline-success eir-like' . $like_class . '" data-post-id="' . $post_id . '" data-vote-type="like" title="' . esc_attr__('Like', 'event-interaction-rating') . '">';
            $voting_html .= '<i class="fas fa-thumbs-up"></i> ';
            // Add language-specific text elements for Like button
            $voting_html .= '<span lang-text="en">Like</span>';
            $voting_html .= '<span lang-text="tr">Beğen</span>';
            $voting_html .= '<span lang-text="de">Gefällt mir</span>';
            $voting_html .= '<span lang-text="fr">J\'aime</span>';
            $voting_html .= '<span lang-text="es">Me Gusta</span>';
            $voting_html .= ' <span class="eir-count">' . $like_count . '</span>';
            $voting_html .= '</button>';
            
            $voting_html .= '<button type="button" class="btn btn-outline-danger eir-dislike' . $dislike_class . '" data-post-id="' . $post_id . '" data-vote-type="dislike" title="' . esc_attr__('Dislike', 'event-interaction-rating') . '">';
            $voting_html .= '<i class="fas fa-thumbs-down"></i> ';
            // Add language-specific text elements for Dislike button
            $voting_html .= '<span lang-text="en">Dislike</span>';
            $voting_html .= '<span lang-text="tr">Beğenme</span>';
            $voting_html .= '<span lang-text="de">Gefällt mir nicht</span>';
            $voting_html .= '<span lang-text="fr">Je n\'aime pas</span>';
            $voting_html .= '<span lang-text="es">No Me Gusta</span>';
            $voting_html .= ' <span class="eir-count">' . $dislike_count . '</span>';
            $voting_html .= '</button>';
            $voting_html .= '</div>';
        }

        // Katılım bölümü
        if ($show_attendance === '1') {
            $end_date = get_post_meta($post_id, '_eir_end_date', true);
            $is_expired = $end_date && strtotime($end_date) < time();
            
            $stats = $this->get_vote_stats($post_id, 'attend');
            $attend_count = isset($stats['attend']) ? $stats['attend'] : 0;
            $not_attend_count = isset($stats['not_attend']) ? $stats['not_attend'] : 0;
            
            // Kullanıcının seçimlerini belirle
            $attend_class = $user_votes['attend'] ? ' active' : '';
            $not_attend_class = $user_votes['not_attend'] ? ' active' : '';

            $voting_html .= '<div class="btn-group btn-group-sm ms-2" role="group">';
            $voting_html .= '<button type="button" class="btn btn-outline-success eir-attend' . $attend_class . ($is_expired ? ' disabled' : '') . '" data-post-id="' . $post_id . '" data-vote-type="attend" title="' . esc_attr__('I Will Attend', 'event-interaction-rating') . '">';
            $voting_html .= '<i class="fas fa-check"></i> ';
            // Add language-specific text elements for Attending button
            $voting_html .= '<span lang-text="en">Interested</span>';
            $voting_html .= '<span lang-text="tr">İlgileniyorum</span>';
            $voting_html .= '<span lang-text="de">Interessiert mich</span>';
            $voting_html .= '<span lang-text="fr">Ça m&apos;intéresse</span>';
            $voting_html .= '<span lang-text="es">Me interesa</span>';
            $voting_html .= ' <span class="eir-count">' . $attend_count . '</span>';
            $voting_html .= '</button>';
            
            $voting_html .= '<button type="button" class="btn btn-outline-danger eir-not-attend' . $not_attend_class . ($is_expired ? ' disabled' : '') . '" data-post-id="' . $post_id . '" data-vote-type="not_attend" title="' . esc_attr__('I Will Not Attend', 'event-interaction-rating') . '">';
            $voting_html .= '<i class="fas fa-times"></i> ';
            // Add language-specific text elements for Not Attending button
            $voting_html .= '<span lang-text="en">Not Interested</span>';
            $voting_html .= '<span lang-text="tr">İlgilenmiyorum</span>';
            $voting_html .= '<span lang-text="de">Kein Interesse</span>';
            $voting_html .= '<span lang-text="fr">Ne m&apos;intéresse pas</span>';
            $voting_html .= '<span lang-text="es">No me interesa</span>';
            $voting_html .= ' <span class="eir-count">' . $not_attend_count . '</span>';
            $voting_html .= '</button>';
            $voting_html .= '</div>';
        }

        // Yıldız derecelendirme bölümü
        if ($show_rating === '1') {
            $stats = $this->get_vote_stats($post_id, 'rating');
            $average_rating = isset($stats['average']) ? $stats['average'] : 0;
            $total_ratings = isset($stats['total']) ? $stats['total'] : 0;
            
            // Kullanıcının derecelendirme seçimini al
            $user_rating = $user_votes['rating'];

            $voting_html .= '<div class="ms-2 d-flex align-items-center gap-1">';
            $voting_html .= '<div class="eir-stars" data-post-id="' . $post_id . '">';
            for ($i = 1; $i <= 5; $i++) {
                // Yıldızların görsel durumunu belirle
                $star_class = '';
                if ($user_rating >= $i) {
                    // Kullanıcı bu yıldızı seçmiş
                    $star_class = 'fas fa-star text-warning';
                } elseif ($i <= $average_rating) {
                    // Kullanıcı seçmemiş ama ortalamada aktif
                    $star_class = 'fas fa-star text-warning';
                } else {
                    // Aktif değil
                    $star_class = 'far fa-star';
                }
                
                $voting_html .= '<span class="eir-star" data-rating="' . $i . '" title="' . sprintf(esc_attr__('%d Star', 'event-interaction-rating'), $i) . '">';
                $voting_html .= '<i class="' . $star_class . '"></i>';
                $voting_html .= '</span>';
            }
            $voting_html .= '</div>';
            $voting_html .= '<small class="text-muted ms-1">';
            // Add language-specific text for star label
            $voting_html .= number_format($average_rating, 1) . ' ';
            $voting_html .= '<span lang-text="en">stars</span>';
            $voting_html .= '<span lang-text="tr">yıldız</span>';
            $voting_html .= '<span lang-text="de">Sterne</span>';
            $voting_html .= '<span lang-text="fr">étoiles</span>';
            $voting_html .= '<span lang-text="es">estrellas</span>';
            $voting_html .= ' (' . $total_ratings . ')';
            $voting_html .= '</small>';
            $voting_html .= '</div>';
        }

        $voting_html .= '</div>';

        // Sadece rating alanını döndür
        return $voting_html;
    }

    private function get_vote_stats($post_id, $vote_type) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';

        if ($vote_type === 'rating') {
            $stats = $wpdb->get_row($wpdb->prepare(
                "SELECT ROUND(AVG(vote_value), 1) as average, COUNT(*) as total 
                FROM $table_name 
                WHERE post_id = %d AND vote_type = 'rating'",
                $post_id
            ));

            return array(
                'average' => floatval($stats->average),
                'total' => intval($stats->total)
            );
        } else {
            $stats = $wpdb->get_results($wpdb->prepare(
                "SELECT vote_type, COUNT(*) as count 
                FROM $table_name 
                WHERE post_id = %d AND vote_type IN ('like', 'dislike', 'attend', 'not_attend')
                GROUP BY vote_type",
                $post_id
            ));

            $result = array(
                'like' => 0,
                'dislike' => 0,
                'attend' => 0,
                'not_attend' => 0
            );

            foreach ($stats as $stat) {
                $result[$stat->vote_type] = intval($stat->count);
            }

            return $result;
        }
    }

    /**
     * Kullanıcının mevcut oyunu belirler ve görsel olarak göstermek için kullanılır
     */
    private function get_user_current_votes($post_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        // Kullanıcı bilgilerini al
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        $user_hash = md5($user_ip . $user_agent);
        
        // Kullanıcının tüm oylarını al
        $votes = $wpdb->get_results($wpdb->prepare(
            "SELECT vote_type 
            FROM $table_name 
            WHERE post_id = %d 
            AND user_agent_hash = %s",
            $post_id,
            $user_hash
        ));
        
        $result = array(
            'like' => false,
            'dislike' => false,
            'attend' => false,
            'not_attend' => false,
            'rating' => 0
        );
        
        foreach ($votes as $vote) {
            if ($vote->vote_type === 'like') {
                $result['like'] = true;
            } else if ($vote->vote_type === 'dislike') {
                $result['dislike'] = true;
            } else if ($vote->vote_type === 'attend') {
                $result['attend'] = true;
            } else if ($vote->vote_type === 'not_attend') {
                $result['not_attend'] = true;
            } else if ($vote->vote_type === 'rating') {
                // Kullanıcının derecelendirme puanını al
                $rating = $wpdb->get_var($wpdb->prepare(
                    "SELECT vote_value 
                    FROM $table_name 
                    WHERE post_id = %d 
                    AND user_agent_hash = %s 
                    AND vote_type = 'rating'",
                    $post_id,
                    $user_hash
                ));
                $result['rating'] = intval($rating);
            }
        }
        
        return $result;
    }

    public function handle_vote_submission() {
        check_ajax_referer('eir_public_nonce', 'nonce');

        $post_id = intval($_POST['post_id']);
        $vote_type = sanitize_text_field($_POST['vote_type']);
        $vote_value = isset($_POST['vote_value']) ? floatval($_POST['vote_value']) : 1;

        // Oy verme işlemini gerçekleştir
        $result = $this->save_vote($post_id, $vote_type, $vote_value);
        
        if ($result === false) {
            wp_send_json_error('Vote could not be saved');
            return;
        }

        // Güncel istatistikleri al ve gönder
        $stats = $this->get_vote_stats($post_id, $vote_type);
        wp_send_json_success(array('stats' => $stats));
    }

    private function save_vote($post_id, $vote_type, $vote_value) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';

        // Kullanıcı bilgilerini al
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $user_hash = md5($user_ip . $user_agent);

        // Önce eski oyu sil
        $wpdb->delete(
            $table_name,
            array(
                'post_id' => $post_id,
                'user_agent_hash' => $user_hash,
                'vote_type' => $vote_type
            )
        );

        // Yeni oyu ekle
        return $wpdb->insert(
            $table_name,
            array(
                'post_id' => $post_id,
                'user_ip' => $user_ip,
                'user_agent_hash' => $user_hash,
                'vote_type' => $vote_type,
                'vote_value' => $vote_value,
                'vote_date' => current_time('mysql')
            )
        );
    }

    private function create_votes_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) NOT NULL,
            user_ip varchar(45) NOT NULL,
            user_agent_hash varchar(32) NOT NULL,
            vote_type varchar(20) NOT NULL,
            vote_value float NOT NULL DEFAULT '1',
            vote_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY post_id (post_id),
            KEY user_agent_hash (user_agent_hash),
            KEY vote_type (vote_type)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    private function get_user_hash() {
        return md5($_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT']);
    }

    private function get_existing_vote($post_id, $user_hash, $vote_type) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name 
            WHERE post_id = %d 
            AND user_agent_hash = %s 
            AND vote_type = %s",
            $post_id,
            $user_hash,
            $vote_type
        ));
    }
} 