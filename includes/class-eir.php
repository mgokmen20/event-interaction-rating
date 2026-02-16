class EIR {
    protected $loader;
    protected $plugin_name;
    protected $version;

    public function __construct() {
        if (defined('EIR_VERSION')) {
            $this->version = EIR_VERSION;
        } else {
            $this->version = '1.0.0';
        }
        $this->plugin_name = 'event-interaction-rating';

        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        
        // Check if votes table exists, if not create it
        $this->maybe_create_votes_table();
    }

    private function load_dependencies() {
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-eir-loader.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-eir-i18n.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-eir-admin.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-eir-public.php';

        $this->loader = new EIR_Loader();
    }

    private function set_locale() {
        $plugin_i18n = new EIR_i18n();
        $this->loader->add_action('plugins_loaded', $plugin_i18n, 'load_plugin_textdomain');
    }

    private function define_admin_hooks() {
        $plugin_admin = new EIR_Admin($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        $this->loader->add_action('admin_menu', $plugin_admin, 'add_admin_menu');
        $this->loader->add_action('admin_init', $plugin_admin, 'register_settings');
        
        // Meta box for individual post settings
        $this->loader->add_action('add_meta_boxes', $plugin_admin, 'add_meta_boxes');
        $this->loader->add_action('save_post', $plugin_admin, 'save_meta_box_data');
    }

    private function define_public_hooks() {
        $plugin_public = new EIR_Public($this->get_plugin_name(), $this->get_version());

        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
        
        // Add voting interface to content
        $this->loader->add_filter('the_content', $plugin_public, 'add_voting_interface');
        
        // AJAX handlers
        $this->loader->add_action('wp_ajax_eir_handle_vote', $plugin_public, 'handle_vote_submission');
        $this->loader->add_action('wp_ajax_nopriv_eir_handle_vote', $plugin_public, 'handle_vote_submission');
    }
    
    private function maybe_create_votes_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'event_votes';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            // Table doesn't exist, create it
            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE $table_name (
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
    }

    public function run() {
        $this->loader->run();
    }

    public function get_plugin_name() {
        return $this->plugin_name;
    }

    public function get_loader() {
        return $this->loader;
    }

    public function get_version() {
        return $this->version;
    }
} 