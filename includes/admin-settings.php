<?php
/**
 * Admin Settings Page for MailSafePro
 *
 * @package MailSafePro
 * @since 1.0.0
 */

defined('ABSPATH') || exit;

/**
 * Register admin menu page under Settings.
 *
 * @since 1.0.0
 */
add_action('admin_menu', function () {
    add_options_page(
        __('MailSafePro Settings', 'mailsafepro'),
        __('MailSafePro', 'mailsafepro'),
        'manage_options',
        'mailsafepro-settings',
        'mailsafepro_settings_page_html'
    );
});

/**
 * Register plugin settings and fields.
 *
 * @since 1.0.0
 */
add_action('admin_init', function () {
    // Register settings with proper sanitization
    register_setting('mailsafepro_settings', 'mailsafepro_api_base_url', [
        'type'              => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default'           => '',
    ]);
    
    register_setting('mailsafepro_settings', 'mailsafepro_validation_path', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '/validate/email',
    ]);
    
    register_setting('mailsafepro_settings', 'mailsafepro_api_key', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '',
    ]);
    
    register_setting('mailsafepro_settings', 'mailsafepro_strict_mode', [
        'type'              => 'boolean',
        'sanitize_callback' => 'absint',
        'default'           => 0,
    ]);

    register_setting('mailsafepro_settings', 'mailsafepro_cache_ttl', [
        'type'              => 'integer',
        'sanitize_callback' => 'absint',
        'default'           => 30,
    ]);

    register_setting('mailsafepro_settings', 'mailsafepro_timeout', [
        'type'              => 'integer',
        'sanitize_callback' => 'absint',
        'default'           => 15,
    ]);

    // Settings section
    add_settings_section(
        'mailsafepro_main',
        __('API Configuration', 'mailsafepro'),
        'mailsafepro_section_description',
        'mailsafepro-settings'
    );

    // API Base URL field
    add_settings_field(
        'mailsafepro_api_base_url',
        __('API Base URL', 'mailsafepro'),
        'mailsafepro_field_api_base_url',
        'mailsafepro-settings',
        'mailsafepro_main'
    );
    
    // Validation Path field
    add_settings_field(
        'mailsafepro_validation_path',
        __('Validation Path', 'mailsafepro'),
        'mailsafepro_field_validation_path',
        'mailsafepro-settings',
        'mailsafepro_main'
    );
    
    // API Key field
    add_settings_field(
        'mailsafepro_api_key',
        __('API Key', 'mailsafepro'),
        'mailsafepro_field_api_key',
        'mailsafepro-settings',
        'mailsafepro_main'
    );

    // Strict Mode field
    add_settings_field(
        'mailsafepro_strict_mode',
        __('Strict Mode', 'mailsafepro'),
        'mailsafepro_field_strict_mode',
        'mailsafepro-settings',
        'mailsafepro_main'
    );

    // Cache TTL field
    add_settings_field(
        'mailsafepro_cache_ttl',
        __('Cache Duration (minutes)', 'mailsafepro'),
        'mailsafepro_field_cache_ttl',
        'mailsafepro-settings',
        'mailsafepro_main'
    );

    // Timeout field
    add_settings_field(
        'mailsafepro_timeout',
        __('API Timeout (seconds)', 'mailsafepro'),
        'mailsafepro_field_timeout',
        'mailsafepro-settings',
        'mailsafepro_main'
    );
});

/**
 * Section description callback.
 *
 * @since 1.0.0
 */
function mailsafepro_section_description() {
    echo '<p>' . esc_html__('Configure your MailSafePro API connection. The API key is stored securely and never exposed to browsers.', 'mailsafepro') . '</p>';
}

/**
 * API Base URL field callback.
 *
 * @since 1.0.0
 */
function mailsafepro_field_api_base_url() {
    $value = get_option('mailsafepro_api_base_url', '');
    ?>
    <input 
        type="url" 
        id="mailsafepro_api_base_url" 
        name="mailsafepro_api_base_url" 
        value="<?php echo esc_attr($value); ?>" 
        class="regular-text" 
        placeholder="https://api.yourdomain.com"
        aria-describedby="mailsafepro_api_base_url_desc"
    />
    <p class="description" id="mailsafepro_api_base_url_desc">
        <?php esc_html_e('The base URL of your email validation API (without trailing slash).', 'mailsafepro'); ?>
    </p>
    <?php
}

/**
 * Validation Path field callback.
 *
 * @since 1.0.0
 */
function mailsafepro_field_validation_path() {
    $value = get_option('mailsafepro_validation_path', '/validate/email');
    ?>
    <input 
        type="text" 
        id="mailsafepro_validation_path" 
        name="mailsafepro_validation_path" 
        value="<?php echo esc_attr($value); ?>" 
        class="regular-text"
        placeholder="/validate/email"
        aria-describedby="mailsafepro_validation_path_desc"
    />
    <p class="description" id="mailsafepro_validation_path_desc">
        <?php esc_html_e('The API endpoint path for email validation.', 'mailsafepro'); ?>
    </p>
    <?php
}

/**
 * API Key field callback.
 *
 * @since 1.0.0
 */
function mailsafepro_field_api_key() {
    $value = get_option('mailsafepro_api_key', '');
    ?>
    <input 
        type="password" 
        id="mailsafepro_api_key" 
        name="mailsafepro_api_key" 
        value="<?php echo esc_attr($value); ?>" 
        class="regular-text" 
        autocomplete="new-password"
        aria-describedby="mailsafepro_api_key_desc"
    />
    <p class="description" id="mailsafepro_api_key_desc">
        <?php esc_html_e('Your server-side API key. This is never exposed to browsers.', 'mailsafepro'); ?>
    </p>
    <?php
}

/**
 * Strict Mode field callback.
 *
 * @since 1.0.0
 */
function mailsafepro_field_strict_mode() {
    $value = (int) get_option('mailsafepro_strict_mode', 0);
    ?>
    <label for="mailsafepro_strict_mode">
        <input 
            type="checkbox" 
            id="mailsafepro_strict_mode"
            name="mailsafepro_strict_mode" 
            value="1" 
            <?php checked(1, $value); ?>
            aria-describedby="mailsafepro_strict_mode_desc"
        />
        <?php esc_html_e('Enable strict validation mode', 'mailsafepro'); ?>
    </label>
    <p class="description" id="mailsafepro_strict_mode_desc">
        <?php esc_html_e('Block emails when suggested_action=reject or risk_score ≥ 0.7', 'mailsafepro'); ?>
    </p>
    <?php
}

/**
 * Cache TTL field callback.
 *
 * @since 1.0.0
 */
function mailsafepro_field_cache_ttl() {
    $value = (int) get_option('mailsafepro_cache_ttl', 30);
    ?>
    <input 
        type="number" 
        id="mailsafepro_cache_ttl" 
        name="mailsafepro_cache_ttl" 
        value="<?php echo esc_attr($value); ?>" 
        class="small-text"
        min="1"
        max="1440"
        aria-describedby="mailsafepro_cache_ttl_desc"
    />
    <p class="description" id="mailsafepro_cache_ttl_desc">
        <?php esc_html_e('How long to cache validation results (1-1440 minutes).', 'mailsafepro'); ?>
    </p>
    <?php
}

/**
 * Timeout field callback.
 *
 * @since 1.0.0
 */
function mailsafepro_field_timeout() {
    $value = (int) get_option('mailsafepro_timeout', 15);
    ?>
    <input 
        type="number" 
        id="mailsafepro_timeout" 
        name="mailsafepro_timeout" 
        value="<?php echo esc_attr($value); ?>" 
        class="small-text"
        min="5"
        max="60"
        aria-describedby="mailsafepro_timeout_desc"
    />
    <p class="description" id="mailsafepro_timeout_desc">
        <?php esc_html_e('API request timeout in seconds (5-60).', 'mailsafepro'); ?>
    </p>
    <?php
}

/**
 * Render the settings page HTML.
 *
 * @since 1.0.0
 */
function mailsafepro_settings_page_html() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Show settings saved message
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a standard WordPress settings page redirect parameter
    if (isset($_GET['settings-updated'])) {
        add_settings_error(
            'mailsafepro_messages',
            'mailsafepro_message',
            __('Settings saved.', 'mailsafepro'),
            'updated'
        );
    }

    settings_errors('mailsafepro_messages');
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        
        <form method="post" action="options.php">
            <?php
            settings_fields('mailsafepro_settings');
            do_settings_sections('mailsafepro-settings');
            submit_button(__('Save Settings', 'mailsafepro'));
            ?>
        </form>

        <hr />
        
        <h2><?php esc_html_e('Test Connection', 'mailsafepro'); ?></h2>
        <p><?php esc_html_e('Verify your API configuration without exposing the API key.', 'mailsafepro'); ?></p>
        
        <div id="mailsafepro-test" class="mailsafepro-test-section">
            <label for="mailsafepro-test-email" class="screen-reader-text">
                <?php esc_html_e('Test email address', 'mailsafepro'); ?>
            </label>
            <input 
                type="email" 
                id="mailsafepro-test-email" 
                class="regular-text" 
                placeholder="user@example.com"
                aria-describedby="mailsafepro-test-desc"
            />
            <button type="button" class="button button-secondary" id="mailsafepro-test-btn">
                <?php esc_html_e('Test', 'mailsafepro'); ?>
            </button>
            <p class="description" id="mailsafepro-test-desc">
                <?php esc_html_e('Enter an email address to test your API connection.', 'mailsafepro'); ?>
            </p>
            <div id="mailsafepro-test-output" class="mailsafepro-badge" aria-live="polite"></div>
            <pre id="mailsafepro-test-json" aria-label="<?php esc_attr_e('API Response JSON', 'mailsafepro'); ?>"></pre>
        </div>

        <hr />

        <h2><?php esc_html_e('Integration Status', 'mailsafepro'); ?></h2>
        <table class="widefat striped" style="max-width: 600px;">
            <tbody>
                <tr>
                    <td><strong><?php esc_html_e('Contact Form 7', 'mailsafepro'); ?></strong></td>
                    <td>
                        <?php if (class_exists('WPCF7')) : ?>
                            <span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span>
                            <?php esc_html_e('Active', 'mailsafepro'); ?>
                        <?php else : ?>
                            <span class="dashicons dashicons-minus" style="color: #999;"></span>
                            <?php esc_html_e('Not installed', 'mailsafepro'); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('Gravity Forms', 'mailsafepro'); ?></strong></td>
                    <td>
                        <?php if (class_exists('GFForms')) : ?>
                            <span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span>
                            <?php esc_html_e('Active', 'mailsafepro'); ?>
                        <?php else : ?>
                            <span class="dashicons dashicons-minus" style="color: #999;"></span>
                            <?php esc_html_e('Not installed', 'mailsafepro'); ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><strong><?php esc_html_e('WooCommerce', 'mailsafepro'); ?></strong></td>
                    <td>
                        <?php if (class_exists('WooCommerce')) : ?>
                            <span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span>
                            <?php esc_html_e('Active', 'mailsafepro'); ?>
                        <?php else : ?>
                            <span class="dashicons dashicons-minus" style="color: #999;"></span>
                            <?php esc_html_e('Not installed', 'mailsafepro'); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * AJAX handler for test connection.
 *
 * @since 1.0.0
 */
add_action('wp_ajax_mailsafepro_test_connection', 'mailsafepro_ajax_test_connection');

function mailsafepro_ajax_test_connection() {
    // Verify user capabilities
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => __('Unauthorized access.', 'mailsafepro')], 403);
    }

    // Verify nonce
    if (!check_ajax_referer('mailsafepro_test_connection', '_wpnonce', false)) {
        wp_send_json_error(['message' => __('Security check failed.', 'mailsafepro')], 403);
    }

    // Sanitize email input
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    if (empty($email)) {
        $email = 'test@example.com';
    }

    // Make request to local proxy
    $response = wp_remote_post(rest_url('mailsafepro/v1/validate'), [
        'timeout' => 10,
        'headers' => [
            'Content-Type' => 'application/json',
            'Referer'      => home_url('/'),
        ],
        'body' => wp_json_encode(['email' => $email]),
    ]);

    if (is_wp_error($response)) {
        wp_send_json_error([
            'message' => sprintf(
                /* translators: %s: Error message */
                __('Connection failed: %s', 'mailsafepro'),
                $response->get_error_message()
            ),
        ], 502);
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    // Handle timeout
    if (is_array($data) && isset($data['detail']) && $data['detail'] === 'timeout') {
        wp_send_json_error([
            'message' => __('Request timed out. Please check your API configuration.', 'mailsafepro'),
            'data'    => $data,
        ]);
    }

    // Determine validation result
    $is_valid = is_array($data) && isset($data['valid']) && $data['valid'] === true;
    $is_invalid = is_array($data) && (
        (isset($data['valid']) && $data['valid'] === false) ||
        (isset($data['type']) && $data['type'] === 'validation_error')
    );

    if ($is_valid) {
        wp_send_json_success([
            'message' => __('Valid: API connection successful and email accepted.', 'mailsafepro'),
            'data'    => $data,
        ]);
    } elseif ($is_invalid) {
        $detail = !empty($data['detail']) ? $data['detail'] : __('Email rejected by API.', 'mailsafepro');
        wp_send_json_success([
            'message' => sprintf(
                /* translators: %s: Validation error detail */
                __('Invalid: %s', 'mailsafepro'),
                esc_html($detail)
            ),
            'data'    => $data,
            'status'  => 'invalid',
        ]);
    } else {
        wp_send_json_error([
            'message' => __('Inconclusive result. Please retry or check your API limits.', 'mailsafepro'),
            'data'    => $data,
        ]);
    }
}
