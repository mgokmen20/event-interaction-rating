<?php
/**
 * Plugin Name: Event Interaction Rating
 * Plugin URI: http://gokmennet.blogspot.com
 * Description: Participation, liking and rating system for WordPress events.
 * Version: 1.0.0
 * Author: Mehmet Gökmen
 * Author URI: http://gokmennet.blogspot.com
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: event-interaction-rating
 * Domain Path: /languages
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('EIR_VERSION', '1.0.0');
define('EIR_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('EIR_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include the core plugin class
require_once plugin_dir_path(__FILE__) . 'includes/class-eir-core.php';

/**
 * Begins execution of the plugin.
 */
function run_event_interaction_rating() {
    // Load plugin text domain for internationalization
    load_plugin_textdomain('event-interaction-rating', false, dirname(plugin_basename(__FILE__)) . '/languages');
    
    // Set locale for better language detection
    $locale = get_locale();
    if (!empty($locale)) {
        setlocale(LC_ALL, $locale);
    }
    
    $plugin = new EIR_Core();
    $plugin->run();
}

// Start the plugin when WordPress is ready
add_action('plugins_loaded', 'run_event_interaction_rating'); 