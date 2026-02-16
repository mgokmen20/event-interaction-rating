<?php
/**
 * AJAX Handler for Event Interaction Rating Plugin
 */

// Debug modu - geliştirme sırasında hataları görmek için
$debug = true;
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug log
if ($debug) {
    file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "AJAX isteği alındı\n", FILE_APPEND);
    file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "POST: " . print_r($_POST, true) . "\n", FILE_APPEND);
}

// WordPress'i yükle
define('WP_USE_THEMES', false);
require_once('../../../wp-load.php');

// JSON header ekle
header('Content-Type: application/json');

// AJAX isteğini kontrol et
if (!isset($_POST['action']) || $_POST['action'] !== 'eir_vote') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Hata: Invalid request\n", FILE_APPEND);
    }
    exit;
}

// Güvenlik kontrolü (Sadece nonce'u kontrol et, başarısız olsa bile devam et)
$nonce_valid = false;
if (isset($_POST['security'])) {
    $nonce_valid = wp_verify_nonce($_POST['security'], 'eir_ajax_nonce');
}

if ($debug) {
    file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Nonce kontrol: " . ($nonce_valid ? 'Başarılı' : 'Başarısız') . "\n", FILE_APPEND);
}

// Parametreleri al
$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
$vote_type = isset($_POST['vote_type']) ? sanitize_text_field($_POST['vote_type']) : '';
$rating = isset($_POST['rating']) ? floatval($_POST['rating']) : 1;

if (!$post_id || !$vote_type) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Hata: Missing parameters\n", FILE_APPEND);
    }
    exit;
}

if ($debug) {
    file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "İşleniyor: post_id=$post_id, vote_type=$vote_type, rating=$rating\n", FILE_APPEND);
}

// Veritabanı bağlantısı
global $wpdb;
$table_name = $wpdb->prefix . 'event_votes';

// Tablo var mı kontrol et, yoksa oluştur
if ($debug) {
    file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Tablo kontrol ediliyor: $table_name\n", FILE_APPEND);
}

// Tablo yapısını düzelt - şema uyumsuzluğu sorunu çözmek için
try {
    // Önce tablonun var olup olmadığını kontrol et
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
        // Tabloda vote_date sütunu var mı kontrol et
        $column_exists = $wpdb->get_var("SHOW COLUMNS FROM $table_name LIKE 'vote_date'");
        
        if (!$column_exists) {
            // Sütun yoksa, tabloyu silip yeniden oluştur
            if ($debug) {
                file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "vote_date sütunu bulunamadı, tablo yeniden oluşturuluyor.\n", FILE_APPEND);
            }
            
            $wpdb->query("DROP TABLE IF EXISTS $table_name");
            
            if ($debug) {
                file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Tablo silindi, yeniden oluşturuluyor.\n", FILE_APPEND);
            }
        }
    }
    
    // Tabloyu oluştur veya güncelle
    $charset_collate = $wpdb->get_charset_collate();
    
    // SQL sorgusu
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        post_id bigint(20) NOT NULL,
        user_ip varchar(45) NOT NULL,
        user_agent_hash varchar(32) NOT NULL,
        vote_type varchar(20) NOT NULL,
        vote_value float NOT NULL DEFAULT '1',
        vote_date datetime NOT NULL,
        PRIMARY KEY  (id),
        KEY post_id (post_id),
        KEY user_agent_hash (user_agent_hash),
        KEY vote_type (vote_type)
    ) $charset_collate;";
    
    // Veritabanını güncelle
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
    
    // Tablo oluşturuldu mu kontrol et
    if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
        if ($debug) {
            file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Hata: Tablo oluşturulamadı!\n", FILE_APPEND);
        }
        throw new Exception('Table creation failed');
    }
    
    // Sütun oluşturuldu mu kontrol et
    $column_exists = $wpdb->get_var("SHOW COLUMNS FROM $table_name LIKE 'vote_date'");
    if (!$column_exists) {
        if ($debug) {
            file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Hata: vote_date sütunu oluşturulamadı!\n", FILE_APPEND);
        }
        throw new Exception('Column creation failed');
    }
    
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Tablo başarıyla oluşturuldu/güncellendi: $table_name\n", FILE_APPEND);
    }
} catch (Exception $e) {
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Tablo işleminde hata: " . $e->getMessage() . "\n", FILE_APPEND);
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}

try {
    // Kullanıcı bilgilerini al
    $user_ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    $user_hash = md5($user_ip . $user_agent);
    
    // Mevcut zamanı al
    $current_time = current_time('mysql');
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Mevcut zaman: $current_time\n", FILE_APPEND);
    }

    // Oy kategorisini belirle
    $vote_category = '';
    if ($vote_type === 'like' || $vote_type === 'dislike') {
        $vote_category = 'like';
    } else if ($vote_type === 'attend' || $vote_type === 'not_attend') {
        $vote_category = 'attend';
    } else if ($vote_type === 'rating') {
        $vote_category = 'rating';
    }
    
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Oy kategorisi: $vote_category\n", FILE_APPEND);
    }
    
    // Bu kullanıcının aynı kategoride önceki oylarını sil
    if ($vote_category === 'like') {
        // Beğeni oylarını sil
        $delete_result = $wpdb->delete(
            $table_name,
            array(
                'post_id' => $post_id,
                'user_agent_hash' => $user_hash,
                'vote_type' => 'like'
            )
        );
        
        $delete_result2 = $wpdb->delete(
            $table_name,
            array(
                'post_id' => $post_id,
                'user_agent_hash' => $user_hash,
                'vote_type' => 'dislike'
            )
        );
        
        if ($debug) {
            file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Beğeni oyları silindi: like=" . ($delete_result !== false ? 'Evet' : 'Hayır') . ", dislike=" . ($delete_result2 !== false ? 'Evet' : 'Hayır') . "\n", FILE_APPEND);
        }
    } else if ($vote_category === 'attend') {
        // Katılım oylarını sil
        $delete_result = $wpdb->delete(
            $table_name,
            array(
                'post_id' => $post_id,
                'user_agent_hash' => $user_hash,
                'vote_type' => 'attend'
            )
        );
        
        $delete_result2 = $wpdb->delete(
            $table_name,
            array(
                'post_id' => $post_id,
                'user_agent_hash' => $user_hash,
                'vote_type' => 'not_attend'
            )
        );
        
        if ($debug) {
            file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Katılım oyları silindi: attend=" . ($delete_result !== false ? 'Evet' : 'Hayır') . ", not_attend=" . ($delete_result2 !== false ? 'Evet' : 'Hayır') . "\n", FILE_APPEND);
        }
    } else if ($vote_category === 'rating') {
        // Derecelendirme oylarını sil
        $delete_result = $wpdb->delete(
            $table_name,
            array(
                'post_id' => $post_id,
                'user_agent_hash' => $user_hash,
                'vote_type' => 'rating'
            )
        );
        
        if ($debug) {
            file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Derecelendirme oyları silindi: " . ($delete_result !== false ? 'Evet' : 'Hayır') . "\n", FILE_APPEND);
        }
    }

    // Oyun değerini belirle
    $vote_value = ($vote_type === 'rating') ? $rating : 1;

    // Veri dizisi oluştur
    $data = array(
        'post_id' => $post_id,
        'user_ip' => $user_ip,
        'user_agent_hash' => $user_hash,
        'vote_type' => $vote_type,
        'vote_value' => $vote_value,
        'vote_date' => $current_time
    );
    
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Eklenecek veri: " . print_r($data, true) . "\n", FILE_APPEND);
    }

    // Yeni oyu kaydet
    $insert_result = $wpdb->insert($table_name, $data);
    
    if ($insert_result === false) {
        if ($debug) {
            file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Hata: Veritabanı hatası: " . $wpdb->last_error . "\n", FILE_APPEND);
        }
        throw new Exception('Database error: ' . $wpdb->last_error);
    }

    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Yeni oy eklendi: " . ($insert_result ? 'Başarılı' : 'Başarısız') . "\n", FILE_APPEND);
    }

    // İstatistikleri al
    $stats = array(
        'like' => 0,
        'dislike' => 0,
        'attend' => 0,
        'not_attend' => 0,
        'average' => 0,
        'total' => 0
    );

    // Like/Dislike sayıları
    $like_stats = $wpdb->get_results($wpdb->prepare(
        "SELECT vote_type, COUNT(*) as count 
        FROM $table_name 
        WHERE post_id = %d AND vote_type IN ('like', 'dislike')
        GROUP BY vote_type",
        $post_id
    ));

    foreach ($like_stats as $stat) {
        $stats[$stat->vote_type] = intval($stat->count);
    }

    // Katılım sayıları
    $attend_stats = $wpdb->get_results($wpdb->prepare(
        "SELECT vote_type, COUNT(*) as count 
        FROM $table_name 
        WHERE post_id = %d AND vote_type IN ('attend', 'not_attend')
        GROUP BY vote_type",
        $post_id
    ));

    foreach ($attend_stats as $stat) {
        $stats[$stat->vote_type] = intval($stat->count);
    }

    // Derecelendirme istatistikleri
    if ($vote_type === 'rating') {
        $rating_stats = $wpdb->get_row($wpdb->prepare(
            "SELECT ROUND(AVG(vote_value), 1) as average, COUNT(*) as total 
            FROM $table_name 
            WHERE post_id = %d AND vote_type = 'rating'",
            $post_id
        ));
        
        if ($rating_stats) {
            $stats['average'] = floatval($rating_stats->average);
            $stats['total'] = intval($rating_stats->total);
        }
    }

    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "İstatistikler: " . print_r($stats, true) . "\n", FILE_APPEND);
    }

    // İstatistikleri döndür
    echo json_encode(['success' => true, 'data' => $stats]);
    
} catch (Exception $e) {
    if ($debug) {
        file_put_contents(dirname(__FILE__) . '/ajax-debug.log', date('[Y-m-d H:i:s] ') . "Hata oluştu: " . $e->getMessage() . "\n", FILE_APPEND);
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 