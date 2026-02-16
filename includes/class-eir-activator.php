<?php

class EIR_Activator {
    public static function activate() {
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

        // Add default options
        add_option('eir_settings', array(
            'post_types' => array('post', 'page'),
            'show_attendance' => true,
            'show_likes' => true,
            'show_ratings' => true,
            'button_labels' => array(
                'attend' => 'Katılıyorum',
                'not_attend' => 'Katılamıyorum',
                'like' => 'Beğendim',
                'dislike' => 'Beğenmedim'
            ),
            'enable_notifications' => true,
            'enable_social_share' => true,
            'rate_limit' => 60, // seconds
            'custom_css' => ''
        ));
    }
} 