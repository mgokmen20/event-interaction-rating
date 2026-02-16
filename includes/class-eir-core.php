<?php

/**
 * The core plugin class.
 */
class EIR_Core {

    /**
     * The loader that's responsible for maintaining and registering all hooks that power
     * the plugin.
     */
    protected $loader;

    /**
     * Define the core functionality of the plugin.
     */
    public function __construct() {
        $this->load_dependencies();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Load the required dependencies for this plugin.
     */
    private function load_dependencies() {
        require_once EIR_PLUGIN_DIR . 'includes/class-eir-loader.php';
        require_once EIR_PLUGIN_DIR . 'includes/class-eir-activator.php';
        require_once EIR_PLUGIN_DIR . 'includes/class-eir-deactivator.php';
        require_once EIR_PLUGIN_DIR . 'admin/class-eir-admin.php';
        require_once EIR_PLUGIN_DIR . 'includes/class-eir-public.php';
        require_once EIR_PLUGIN_DIR . 'includes/class-eir-rest-api.php';

        $this->loader = new EIR_Loader();
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     */
    private function define_admin_hooks() {
        $plugin_admin = new EIR_Admin('event-interaction-rating', EIR_VERSION);
        
        // Admin scripts and styles
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_styles');
        $this->loader->add_action('admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts');
        
        // Admin menu and settings
        $this->loader->add_action('admin_menu', $plugin_admin, 'add_admin_menu');
        $this->loader->add_action('admin_init', $plugin_admin, 'register_settings');
        
        // Meta boxes
        $this->loader->add_action('add_meta_boxes', $plugin_admin, 'add_meta_boxes');
        $this->loader->add_action('save_post', $plugin_admin, 'save_meta_box_data');
    }

    /**
     * Register all of the hooks related to the public-facing functionality
     * of the plugin.
     */
    private function define_public_hooks() {
        $plugin_public = new EIR_Public('event-interaction-rating', EIR_VERSION);
        
        // Public scripts and styles
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_styles');
        $this->loader->add_action('wp_enqueue_scripts', $plugin_public, 'enqueue_scripts');
        
        // Content filters - Disabled for manual placement
        // $this->loader->add_filter('the_content', $plugin_public, 'add_voting_interface');
        
        // AJAX handlers
        $this->loader->add_action('wp_ajax_eir_handle_vote', $plugin_public, 'handle_vote_submission');
        $this->loader->add_action('wp_ajax_nopriv_eir_handle_vote', $plugin_public, 'handle_vote_submission');
    }

    /**
     * Run the loader to execute all of the hooks with WordPress.
     */
    public function run() {
        $this->loader->run();
    }
} 