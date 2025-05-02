<?php
/**
 * Plugin Name: Devy SEO AI
 * Plugin URI: https://devyseoai.com
 * Description: AI-powered SEO content generation and optimization for WordPress.
 * Version: 2.3.5
 * Author: Devy SEO AI
 * Author URI: https://devyseoai.com
 * Text Domain: devy-seo-ai
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('DEVY_SEO_AI_VERSION', '2.3.5');
define('DEVY_SEO_AI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('DEVY_SEO_AI_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once DEVY_SEO_AI_PLUGIN_DIR . 'includes/class-devy-seo-ai.php';
require_once DEVY_SEO_AI_PLUGIN_DIR . 'includes/class-devy-seo-ai-admin.php';

/**
 * Initialize the plugin
 */
function devy_seo_ai_init() {
    // Initialize admin
    $admin = new Devy_SEO_AI_Admin();
    $admin->init();
}
add_action('plugins_loaded', 'devy_seo_ai_init');

/**
 * Activation hook
 */
function devy_seo_ai_activate() {
    // Add any activation tasks here
}
register_activation_hook(__FILE__, 'devy_seo_ai_activate');

/**
 * Deactivation hook
 */
function devy_seo_ai_deactivate() {
    // Add any deactivation tasks here
}
register_deactivation_hook(__FILE__, 'devy_seo_ai_deactivate');

// Add activation notice
add_action('admin_notices', 'devy_seo_ai_activation_notice');
function devy_seo_ai_activation_notice() {
    if (get_transient('devy_seo_ai_activation_notice')) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p>Thank you for installing Devy SEO AI! Please <a href="<?php echo esc_url(admin_url('admin.php?page=devy-seo-ai-settings')); ?>">enter your OpenRouter API key</a> to start using the plugin.</p>
        </div>
        <?php
        delete_transient('devy_seo_ai_activation_notice');
    }
}

// Add API key validation notice
add_action('admin_notices', 'devy_seo_ai_api_key_notice');
function devy_seo_ai_api_key_notice() {
    // Only show to users who can edit posts
    if (!current_user_can('edit_posts')) {
        return;
    }

    $api_key = get_option('devy_seo_ai_openrouter_api_key');
    if (empty($api_key)) {
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>Devy SEO AI requires an OpenRouter API key to function. Please <a href="<?php echo esc_url(admin_url('admin.php?page=devy-seo-ai-settings')); ?>">enter your API key</a>.</p>
        </div>
        <?php
    }
} 