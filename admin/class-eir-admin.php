<?php
/**
 * The admin-specific functionality of the plugin.
 */

// Prevent direct file access
if (!defined('WPINC')) {
    die;
}

class EIR_Admin {
    /**
     * The ID of this plugin.
     */
    private $plugin_name;

    /**
     * The version of this plugin.
     */
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @param string $plugin_name The name of this plugin.
     * @param string $version    The version of this plugin.
     */
    public function __construct($plugin_name, $version) {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Register the stylesheets for the admin area.
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            plugin_dir_url(__FILE__) . 'css/eir-admin.css',
            array(),
            $this->version,
            'all'
        );
    }

    /**
     * Register the JavaScript for the admin area.
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name,
            plugin_dir_url(__FILE__) . 'js/eir-admin.js',
            array('jquery'),
            $this->version,
            false
        );
    }

    /**
     * Add admin menu items
     */
    public function add_admin_menu() {
        add_menu_page(
            'Event Interaction Rating',
            'Event Rating',
            'manage_options',
            'event-interaction-rating',
            array($this, 'display_plugin_admin_page'),
            'dashicons-star-filled',
            30
        );
    }

    /**
     * Display the admin page content
     */
    public function display_plugin_admin_page() {
        // Handle language setting form submission
        if (isset($_POST['eir_save_language']) && wp_verify_nonce($_POST['eir_language_nonce'], 'eir_force_language')) {
            $force_language = sanitize_text_field($_POST['eir_force_language']);
            update_option('eir_force_language', $force_language);
            
            if ($force_language) {
                echo '<div class="notice notice-success"><p>Plugin language forced to: <strong>' . esc_html($force_language) . '</strong></p></div>';
            } else {
                echo '<div class="notice notice-success"><p>Plugin will now use WordPress default language.</p></div>';
            }
        }
        
        include_once 'partials/eir-admin-display.php';
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting(
            'eir_options',
            'eir_settings',
            array($this, 'validate_settings')
        );
    }

    /**
     * Validate settings
     *
     * @param array $input The settings array.
     * @return array
     */
    public function validate_settings($input) {
        // Add validation logic here
        return $input;
    }

    public function add_meta_boxes() {
        $post_types = get_post_types(['public' => true]);
        
        foreach ($post_types as $post_type) {
            add_meta_box(
                'eir_interaction_settings',
                __('Interaction Settings', 'event-interaction-rating'),
                array($this, 'render_meta_box'),
                $post_type,
                'side',
                'high'
            );
        }
    }

    public function render_meta_box($post) {
        wp_nonce_field('eir_meta_box', 'eir_meta_box_nonce');
        
        $show_likes = get_post_meta($post->ID, '_eir_show_likes', true);
        $show_attendance = get_post_meta($post->ID, '_eir_show_attendance', true);
        $show_rating = get_post_meta($post->ID, '_eir_show_rating', true);
        $end_date = get_post_meta($post->ID, '_eir_end_date', true);
        
        // Varsayılan değerler
        if ($show_likes === '') $show_likes = '1';
        if ($show_attendance === '') $show_attendance = '1';
        if ($show_rating === '') $show_rating = '1';
        
        ?>
        <div class="eir-meta-box-content" style="margin-bottom: 10px;">
            <p>
                <label>
                    <input type="checkbox" name="eir_show_likes" value="1" <?php checked($show_likes, '1'); ?>>
                    <?php _e('Show Like/Dislike', 'event-interaction-rating'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="eir_show_attendance" value="1" <?php checked($show_attendance, '1'); ?>>
                    <?php _e('Show Attendance Buttons', 'event-interaction-rating'); ?>
                </label>
            </p>
            <p>
                <label>
                    <input type="checkbox" name="eir_show_rating" value="1" <?php checked($show_rating, '1'); ?>>
                    <?php _e('Show Star Rating', 'event-interaction-rating'); ?>
                </label>
            </p>
            <p>
                <label><?php _e('Attendance End Date:', 'event-interaction-rating'); ?></label><br>
                <input type="datetime-local" name="eir_end_date" value="<?php echo esc_attr($end_date); ?>" style="width: 100%;">
            </p>
        </div>
        <?php
    }

    public function save_meta_box_data($post_id) {
        if (!isset($_POST['eir_meta_box_nonce']) || !wp_verify_nonce($_POST['eir_meta_box_nonce'], 'eir_meta_box')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $show_likes = isset($_POST['eir_show_likes']) ? '1' : '0';
        $show_attendance = isset($_POST['eir_show_attendance']) ? '1' : '0';
        $show_rating = isset($_POST['eir_show_rating']) ? '1' : '0';
        $end_date = sanitize_text_field($_POST['eir_end_date']);

        update_post_meta($post_id, '_eir_show_likes', $show_likes);
        update_post_meta($post_id, '_eir_show_attendance', $show_attendance);
        update_post_meta($post_id, '_eir_show_rating', $show_rating);
        update_post_meta($post_id, '_eir_end_date', $end_date);
    }

    public function get_total_votes() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        $total = $wpdb->get_var("
            SELECT COUNT(*) 
            FROM $table_name 
            WHERE vote_type IN ('attendance', 'like', 'rating')
        ");
        
        return $total ? $total : 0;
    }

    public function get_active_events() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        $active = $wpdb->get_var("
            SELECT COUNT(DISTINCT post_id) 
            FROM $table_name 
            WHERE vote_type IN ('attendance', 'like', 'rating')
        ");
        
        return $active ? $active : 0;
    }

    public function get_average_rating() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        $avg = $wpdb->get_var("
            SELECT ROUND(AVG(vote_value), 1) 
            FROM $table_name 
            WHERE vote_type = 'rating'
        ");
        
        return $avg ? $avg : 0;
    }

    public function get_stats_data() {
        return array(
            'total_votes' => $this->get_total_votes(),
            'active_events' => $this->get_active_events(),
            'average_rating' => $this->get_average_rating()
        );
    }

    /**
     * Get detailed statistics for all posts
     */
    public function get_detailed_stats() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        // Get all posts that have votes
        $posts = $wpdb->get_results("
            SELECT DISTINCT p.ID, p.post_title,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'attend') as attend_count,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'not_attend') as not_attend_count,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'like') as like_count,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'dislike') as dislike_count,
                (SELECT ROUND(AVG(vote_value), 1) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'rating') as avg_rating,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'rating') as rating_count
            FROM {$wpdb->posts} p
            INNER JOIN {$table_name} v ON p.ID = v.post_id
            WHERE p.post_status = 'publish'
            GROUP BY p.ID
            ORDER BY p.post_date DESC
        ");
        
        return $posts;
    }
    
    /**
     * Get top voted posts (limit to specific number)
     * 
     * @param int $limit Number of posts to return
     * @return array Array of posts with vote statistics
     */
    public function get_top_voted_posts($limit = 30) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        // Get recent posts with votes, ordered by total votes
        $posts = $wpdb->get_results($wpdb->prepare("
            SELECT DISTINCT p.ID, p.post_title, p.post_date,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'attend') as attend_count,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'not_attend') as not_attend_count,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'like') as like_count,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'dislike') as dislike_count,
                (SELECT ROUND(AVG(vote_value), 1) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'rating') as avg_rating,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID AND v.vote_type = 'rating') as rating_count,
                (SELECT COUNT(*) FROM {$table_name} v WHERE v.post_id = p.ID) as total_votes
            FROM {$wpdb->posts} p
            INNER JOIN {$table_name} v ON p.ID = v.post_id
            WHERE p.post_status = 'publish'
            GROUP BY p.ID
            ORDER BY total_votes DESC, p.post_date DESC
            LIMIT %d
        ", $limit));
        
        return $posts;
    }
} 