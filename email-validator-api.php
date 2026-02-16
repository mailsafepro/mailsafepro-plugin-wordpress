<?php
/**
 * Plugin Name: MailSafePro
 * Plugin URI: https://github.com/mailsafepro/mailsafepro-wordpress
 * Description: Real-time email validation for WordPress via a secure REST proxy. Protects forms against disposable emails, typos, and invalid addresses without exposing API keys.
 * Version: 1.1.0
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Pablo Agudo
 * Author URI: https://mailsafepro.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mailsafepro
 * Domain Path: /languages
 *
 * @package MailSafePro
 */

// Prevent direct access
defined('ABSPATH') || exit;

// Plugin constants
define('MAILSAFEPRO_VERSION', '1.1.0');
define('MAILSAFEPRO_PLUGIN_FILE', __FILE__);
define('MAILSAFEPRO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MAILSAFEPRO_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('MAILSAFEPRO_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Minimum requirements check.
 *
 * @since 1.1.0
 * @return bool True if requirements are met.
 */
function mailsafepro_requirements_met() {
    return version_compare(PHP_VERSION, '7.4', '>=') && version_compare(get_bloginfo('version'), '5.8', '>=');
}

/**
 * Display admin notice if requirements not met.
 *
 * @since 1.1.0
 */
function mailsafepro_requirements_notice() {
    ?>
    <div class="notice notice-error">
        <p>
            <?php
            printf(
                /* translators: 1: PHP version, 2: WordPress version */
                esc_html__('MailSafePro requires PHP %1$s and WordPress %2$s or higher.', 'mailsafepro'),
                '7.4',
                '5.8'
            );
            ?>
        </p>
    </div>
    <?php
}

// Check requirements before loading
if (!mailsafepro_requirements_met()) {
    add_action('admin_notices', 'mailsafepro_requirements_notice');
    return;
}

/**
 * Translations are automatically loaded by WordPress since 4.6+
 * when the plugin is hosted on WordPress.org.
 * No need to call load_plugin_textdomain() manually.
 *
 * @since 1.0.0
 */

/**
 * Migrate legacy options on plugin load.
 *
 * @since 1.0.0
 */
function mailsafepro_migrate_options() {
    // Migrate api_token to api_key
    $old_token = get_option('mailsafepro_api_token', '');
    $new_key = get_option('mailsafepro_api_key', '');
    
    if (!$new_key && $old_token) {
        update_option('mailsafepro_api_key', $old_token);
        delete_option('mailsafepro_api_token');
    }

    // Migrate validate_path to validation_path
    $old_path = get_option('mailsafepro_validate_path', '');
    $new_path = get_option('mailsafepro_validation_path', '');
    
    if (!$new_path && $old_path) {
        update_option('mailsafepro_validation_path', $old_path);
        delete_option('mailsafepro_validate_path');
    }
}
add_action('plugins_loaded', 'mailsafepro_migrate_options', 5);

/**
 * Include required files.
 *
 * @since 1.0.0
 */
function mailsafepro_includes() {
    // Core functionality
    require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/admin-settings.php';
    require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/rest-proxy.php';
    
    // Integrations (each file checks if the plugin is active)
    require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/integration-contactform7.php';
    require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/integration-gravityforms.php';
    require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/integration-woocommerce.php';
}
add_action('plugins_loaded', 'mailsafepro_includes', 10);

/**
 * Enqueue frontend assets.
 *
 * @since 1.0.0
 */
function mailsafepro_enqueue_frontend_assets() {
    // Skip admin pages
    if (is_admin()) {
        return;
    }

    // CSS
    wp_enqueue_style(
        'mailsafepro-frontend',
        MAILSAFEPRO_PLUGIN_URL . 'assets/css/mev-frontend.css',
        [],
        MAILSAFEPRO_VERSION
    );

    // JavaScript
    wp_enqueue_script(
        'mailsafepro-frontend',
        MAILSAFEPRO_PLUGIN_URL . 'assets/js/mev-frontend-advanced.js',
        ['jquery'],
        MAILSAFEPRO_VERSION,
        true
    );

    // Localized data (no API key exposed)
    wp_localize_script('mailsafepro-frontend', 'mailsafeproApiSettings', [
        'validateUrl' => esc_url_raw(rest_url('mailsafepro/v1/validate')),
        'nonce'       => wp_create_nonce('wp_rest'),
        'i18n'        => [
            'validating'    => __('Validating...', 'mailsafepro'),
            'invalidFormat' => __('Invalid email format', 'mailsafepro'),
            'valid'         => __('Valid email', 'mailsafepro'),
            'invalid'       => __('Invalid email', 'mailsafepro'),
            'error'         => __('Could not validate. Please try again.', 'mailsafepro'),
            'tooMany'       => __('Too many requests. Please wait.', 'mailsafepro'),
            'useSuggestion' => __('Use suggestion:', 'mailsafepro'),
        ],
    ]);
}
add_action('wp_enqueue_scripts', 'mailsafepro_enqueue_frontend_assets');

/**
 * Enqueue admin assets.
 *
 * @since 1.0.0
 * @param string $hook Current admin page hook.
 */
function mailsafepro_enqueue_admin_assets($hook) {
    // Only load on plugin settings page
    if ($hook !== 'settings_page_mailsafepro-settings') {
        return;
    }

    // CSS
    wp_enqueue_style(
        'mailsafepro-admin',
        MAILSAFEPRO_PLUGIN_URL . 'assets/css/mev-admin.css',
        [],
        MAILSAFEPRO_VERSION
    );

    // JavaScript
    wp_enqueue_script(
        'mailsafepro-admin',
        MAILSAFEPRO_PLUGIN_URL . 'assets/js/mev-admin.js',
        ['jquery'],
        MAILSAFEPRO_VERSION,
        true
    );

    // Localized data
    wp_localize_script('mailsafepro-admin', 'mailsafeproAdminSettings', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce'   => wp_create_nonce('mailsafepro_test_connection'),
        'strings' => [
            'testing' => __('Testing...', 'mailsafepro'),
            'success' => __('Connection successful!', 'mailsafepro'),
            'error'   => __('Connection failed.', 'mailsafepro'),
        ],
    ]);
}
add_action('admin_enqueue_scripts', 'mailsafepro_enqueue_admin_assets');

/**
 * Add settings link to plugins page.
 *
 * @since 1.0.0
 * @param array $links Plugin action links.
 * @return array Modified links.
 */
function mailsafepro_plugin_action_links($links) {
    $settings_link = sprintf(
        '<a href="%s">%s</a>',
        admin_url('options-general.php?page=mailsafepro-settings'),
        __('Settings', 'mailsafepro')
    );
    
    array_unshift($links, $settings_link);
    return $links;
}
add_filter('plugin_action_links_' . MAILSAFEPRO_PLUGIN_BASENAME, 'mailsafepro_plugin_action_links');

/**
 * Add meta links to plugins page.
 *
 * @since 1.1.0
 * @param array  $links Plugin meta links.
 * @param string $file  Plugin file.
 * @return array Modified links.
 */
function mailsafepro_plugin_row_meta($links, $file) {
    if ($file !== MAILSAFEPRO_PLUGIN_BASENAME) {
        return $links;
    }

    $links[] = sprintf(
        '<a href="%s" target="_blank">%s</a>',
        'https://mailsafepro.com/docs',
        __('Documentation', 'mailsafepro')
    );

    return $links;
}
add_filter('plugin_row_meta', 'mailsafepro_plugin_row_meta', 10, 2);

/**
 * Plugin activation hook.
 *
 * @since 1.0.0
 */
function mailsafepro_activate() {
    // Set default options
    add_option('mailsafepro_validation_path', '/validate/email');
    add_option('mailsafepro_strict_mode', 0);
    add_option('mailsafepro_cache_ttl', 30);
    add_option('mailsafepro_timeout', 15);

    // Flush rewrite rules for REST API
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'mailsafepro_activate');

/**
 * Plugin deactivation hook.
 *
 * @since 1.0.0
 */
function mailsafepro_deactivate() {
    // Clear plugin transients using WordPress API
    // Note: We use delete_transient for known keys, but for pattern-based cleanup
    // we need direct queries which is acceptable for cleanup operations.
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
    // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
    global $wpdb;
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like('_transient_mailsafepro_') . '%'
        )
    );
    $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like('_transient_timeout_mailsafepro_') . '%'
        )
    );
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.NoCaching

    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'mailsafepro_deactivate');
