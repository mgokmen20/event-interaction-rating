<?php
if (!defined('ABSPATH')) {
    exit;
}

$options = get_option('eir_settings', array());
$post_types = get_post_types(array('public' => true), 'objects');
?>

<div class="eir-admin-wrapper">
    <div class="eir-admin-header">
        <h1><?php _e('Event Interaction Rating Settings', 'event-interaction-rating'); ?></h1>
        <p class="eir-admin-description"><?php _e('Track votes and attendance statistics for your events.', 'event-interaction-rating'); ?></p>
    </div>

    <div class="eir-admin-content">
        <!-- WordPress Language Debug -->
        <div class="eir-settings-section">
            <h2><?php _e('WordPress Language Debug', 'event-interaction-rating'); ?></h2>
            <div class="eir-debug-info">
                <p><strong><?php _e('Current Locale:', 'event-interaction-rating'); ?></strong> <?php echo get_locale(); ?></p>
                <p><strong><?php _e('Language Code:', 'event-interaction-rating'); ?></strong> <?php echo substr(get_locale(), 0, 2); ?></p>
                <p><strong><?php _e('WPLANG Option:', 'event-interaction-rating'); ?></strong> <?php echo get_option('WPLANG', 'Not set'); ?></p>
                <p><strong><?php _e('Site Language:', 'event-interaction-rating'); ?></strong> <?php echo get_bloginfo('language'); ?></p>
                <p><strong><?php _e('Text Domain:', 'event-interaction-rating'); ?></strong> event-interaction-rating</p>
                <p><strong><?php _e('Plugin Language Files:', 'event-interaction-rating'); ?></strong></p>
                <ul>
                    <?php
                    $plugin_dir = plugin_dir_path(__FILE__) . '../../languages/';
                    $language_files = glob($plugin_dir . '*.mo');
                    if (!empty($language_files)) {
                        foreach ($language_files as $file) {
                            $filename = basename($file);
                            $file_size = filesize($file);
                            echo '<li>' . esc_html($filename) . ' (' . size_format($file_size) . ')</li>';
                        }
                    } else {
                        echo '<li>No .mo files found</li>';
                    }
                    ?>
                </ul>
                
                <div class="eir-language-fix">
                    <h3><?php _e('Quick Language Fix', 'event-interaction-rating'); ?></h3>
                    <p><?php _e('If you want to force a specific language for the plugin (ignoring WordPress settings):', 'event-interaction-rating'); ?></p>
                    <form method="post" action="">
                        <?php wp_nonce_field('eir_force_language', 'eir_language_nonce'); ?>
                        <select name="eir_force_language">
                            <option value=""><?php _e('Use WordPress Default', 'event-interaction-rating'); ?></option>
                            <option value="en" <?php selected(get_option('eir_force_language'), 'en'); ?>>English</option>
                            <option value="tr" <?php selected(get_option('eir_force_language'), 'tr'); ?>>Türkçe</option>
                            <option value="de" <?php selected(get_option('eir_force_language'), 'de'); ?>>Deutsch</option>
                            <option value="fr" <?php selected(get_option('eir_force_language'), 'fr'); ?>>Français</option>
                            <option value="es" <?php selected(get_option('eir_force_language'), 'es'); ?>>Español</option>
                        </select>
                        <input type="submit" name="eir_save_language" class="button button-primary" value="<?php _e('Save Language Setting', 'event-interaction-rating'); ?>">
                    </form>
                    <p class="description"><?php _e('This will override the WordPress language setting for this plugin only.', 'event-interaction-rating'); ?></p>
                </div>
            </div>
        </div>

        <!-- Özet İstatistikler -->
        <div class="eir-settings-section">
            <h2><?php _e('Summary Statistics', 'event-interaction-rating'); ?></h2>
            <div class="eir-stats-grid">
                <div class="eir-stat-box">
                    <h4><?php _e('Total Votes', 'event-interaction-rating'); ?></h4>
                    <p class="eir-stat-number"><?php echo $this->get_total_votes(); ?></p>
                </div>
                <div class="eir-stat-box">
                    <h4><?php _e('Active Events', 'event-interaction-rating'); ?></h4>
                    <p class="eir-stat-number"><?php echo $this->get_active_events(); ?></p>
                </div>
                <div class="eir-stat-box">
                    <h4><?php _e('Average Rating', 'event-interaction-rating'); ?></h4>
                    <p class="eir-stat-number"><?php echo $this->get_average_rating(); ?></p>
                </div>
            </div>
        </div>

        <!-- Detaylı İstatistikler -->
        <div class="eir-settings-section">
            <h2><?php _e('Detailed Statistics', 'event-interaction-rating'); ?></h2>
            <p class="eir-settings-description"><?php _e('Most voted content among recently added content (maximum 30 items shown)', 'event-interaction-rating'); ?></p>
            <div class="eir-table-container">
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Post Title', 'event-interaction-rating'); ?></th>
                            <th><?php _e('Attending', 'event-interaction-rating'); ?></th>
                            <th><?php _e('Not Attending', 'event-interaction-rating'); ?></th>
                            <th><?php _e('Likes', 'event-interaction-rating'); ?></th>
                            <th><?php _e('Dislikes', 'event-interaction-rating'); ?></th>
                            <th><?php _e('Star Average', 'event-interaction-rating'); ?></th>
                            <th><?php _e('Total Votes', 'event-interaction-rating'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $detailed_stats = $this->get_top_voted_posts(30);
                        foreach ($detailed_stats as $post) :
                            $total_votes = $post->attend_count + $post->not_attend_count + 
                                         $post->like_count + $post->dislike_count + 
                                         $post->rating_count;
                        ?>
                            <tr>
                                <td>
                                    <a href="<?php echo get_permalink($post->ID); ?>" target="_blank">
                                        <?php echo esc_html($post->post_title); ?>
                                    </a>
                                </td>
                                <td><?php echo intval($post->attend_count); ?></td>
                                <td><?php echo intval($post->not_attend_count); ?></td>
                                <td><?php echo intval($post->like_count); ?></td>
                                <td><?php echo intval($post->dislike_count); ?></td>
                                <td>
                                    <?php 
                                    if ($post->avg_rating) {
                                        echo number_format($post->avg_rating, 1) . ' ★';
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td><?php echo $total_votes; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($detailed_stats)) : ?>
                            <tr>
                                <td colspan="7" style="text-align: center;"><?php _e('No votes have been cast yet.', 'event-interaction-rating'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Ayarlar Formu -->
        <form method="post" action="options.php" id="eir-settings-form">
            <?php settings_fields('eir_options'); ?>

            <div class="eir-settings-section">
                <h2><?php _e('Content Type Settings', 'event-interaction-rating'); ?></h2>
                <p class="eir-settings-description"><?php _e('Select which content types can be voted on.', 'event-interaction-rating'); ?></p>
                <table class="eir-form-table">
                    <tr>
                        <th scope="row">
                            <label for="eir-post-types"><?php _e('Content Types:', 'event-interaction-rating'); ?></label>
                        </th>
                        <td>
                            <?php foreach ($post_types as $post_type): ?>
                                <label class="eir-checkbox-label">
                                    <input type="checkbox" 
                                           name="eir_settings[post_types][]" 
                                           value="<?php echo esc_attr($post_type->name); ?>"
                                           <?php checked(isset($options['post_types']) && in_array($post_type->name, $options['post_types'])); ?>>
                                    <?php echo esc_html($post_type->labels->singular_name); ?>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="eir-settings-section">
                <h2><?php _e('Export Data', 'event-interaction-rating'); ?></h2>
                <p class="eir-settings-description"><?php _e('Export your statistical data as a CSV file.', 'event-interaction-rating'); ?></p>
                <div class="eir-export-container">
                    <select name="eir_export_type" class="eir-select">
                        <option value="all"><?php _e('All Data', 'event-interaction-rating'); ?></option>
                        <option value="votes"><?php _e('Votes Only', 'event-interaction-rating'); ?></option>
                        <option value="events"><?php _e('Events Only', 'event-interaction-rating'); ?></option>
                    </select>
                    <?php wp_nonce_field('eir_export_data', 'eir_export_nonce'); ?>
                    <button type="button" class="button button-secondary eir-export-button"><?php _e('Export as CSV', 'event-interaction-rating'); ?></button>
                </div>
            </div>

            <div class="eir-settings-section">
                <h2><?php _e('Custom CSS', 'event-interaction-rating'); ?></h2>
                <p class="eir-settings-description"><?php _e('Add CSS code to customize the appearance of vote buttons.', 'event-interaction-rating'); ?></p>
                <textarea name="eir_settings[custom_css]" 
                          rows="10" 
                          class="eir-custom-css"><?php echo esc_textarea(isset($options['custom_css']) ? $options['custom_css'] : ''); ?></textarea>
            </div>

            <?php submit_button(__('Save Settings', 'event-interaction-rating'), 'primary', 'submit', true, array('class' => 'eir-submit-button')); ?>
        </form>
    </div>
</div>

<style>
.eir-table-container {
    margin-top: 20px;
    overflow-x: auto;
}

.eir-table-container table {
    width: 100%;
    border-collapse: collapse;
}

.eir-table-container th {
    background: #f8f9fa;
    padding: 12px;
    text-align: left;
    font-weight: 600;
}

.eir-table-container td {
    padding: 12px;
    vertical-align: middle;
}

.eir-table-container tr:hover {
    background-color: #f5f5f5;
}

.eir-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.eir-stat-box {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    text-align: center;
}

.eir-stat-box h4 {
    margin: 0 0 10px;
    color: #666;
    font-size: 14px;
}

.eir-stat-number {
    margin: 0;
    font-size: 24px;
    font-weight: bold;
    color: #333;
}
</style> 