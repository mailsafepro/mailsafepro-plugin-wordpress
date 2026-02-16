<?php
/**
 * REST API Proxy for MailSafePro
 *
 * Provides a secure server-side proxy for email validation,
 * keeping API keys hidden from browsers.
 *
 * @package MailSafePro
 * @since 1.0.0
 */

defined('ABSPATH') || exit;

/**
 * Register REST API routes.
 *
 * @since 1.0.0
 */
add_action('rest_api_init', function () {
    register_rest_route('mailsafepro/v1', '/validate', [
        'methods'             => 'POST',
        'callback'            => 'mailsafepro_handle_validate',
        'permission_callback' => '__return_true', // Public endpoint for frontend widget
        'args'                => [
            'email' => [
                'required'          => true,
                'type'              => 'string',
                'validate_callback' => function ($value) {
                    return is_email($value);
                },
                'sanitize_callback' => 'sanitize_email',
                'description'       => __('Email address to validate', 'mailsafepro'),
            ],
        ],
    ]);

    register_rest_route('mailsafepro/v1', '/status', [
        'methods'             => 'GET',
        'callback'            => 'mailsafepro_handle_status',
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
    ]);
});

/**
 * Get client IP address with proxy support.
 *
 * @since 1.0.0
 * @return string Client IP address.
 */
function mailsafepro_get_client_ip() {
    $headers = [
        'HTTP_CF_CONNECTING_IP', // Cloudflare
        'HTTP_X_REAL_IP',        // Nginx proxy
        'HTTP_CLIENT_IP',
        'HTTP_X_FORWARDED_FOR',
        'REMOTE_ADDR',
    ];

    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $value = sanitize_text_field(wp_unslash($_SERVER[$header]));
            
            // Handle comma-separated IPs (X-Forwarded-For)
            if (strpos($value, ',') !== false) {
                $parts = explode(',', $value);
                $value = trim($parts[0]);
            }
            
            // Validate IP format
            if (filter_var($value, FILTER_VALIDATE_IP)) {
                return $value;
            }
        }
    }

    return '0.0.0.0';
}

/**
 * Check if client is rate limited.
 *
 * @since 1.0.0
 * @param string $ip Client IP address.
 * @return bool True if rate limited.
 */
function mailsafepro_is_rate_limited($ip) {
    $key = 'mailsafepro_rl_' . hash('sha256', $ip);
    $count = (int) get_transient($key);
    $count++;
    set_transient($key, $count, 30); // 30 second window
    
    /**
     * Filter the rate limit threshold.
     *
     * @since 1.0.0
     * @param int $limit Maximum requests per 30 seconds.
     */
    $limit = apply_filters('mailsafepro_rate_limit', 20);
    
    return $count > $limit;
}

/**
 * Verify request origin for security.
 *
 * @since 1.0.0
 * @param WP_REST_Request $request REST request object.
 * @return bool True if origin is valid.
 */
function mailsafepro_verify_origin($request) {
    // Check for valid nonce first
    $nonce = $request->get_header('X-WP-Nonce');
    if ($nonce && wp_verify_nonce($nonce, 'wp_rest')) {
        return true;
    }

    // Fallback: verify same-host referer
    $referer = wp_get_raw_referer();
    if (!$referer) {
        return false;
    }

    $referer_host = wp_parse_url($referer, PHP_URL_HOST);
    $site_host = wp_parse_url(home_url(), PHP_URL_HOST);

    return $referer_host && $site_host && strtolower($referer_host) === strtolower($site_host);
}

/**
 * Handle email validation request.
 *
 * @since 1.0.0
 * @param WP_REST_Request $request REST request object.
 * @return WP_REST_Response Response object.
 */
function mailsafepro_handle_validate(WP_REST_Request $request) {
    $email = $request->get_param('email');
    
    if (!$email) {
        return new WP_REST_Response([
            'valid'  => false,
            'detail' => __('Invalid email format.', 'mailsafepro'),
        ], 400);
    }

    // Security checks
    $has_valid_nonce = false;
    $nonce = $request->get_header('X-WP-Nonce');
    if ($nonce && wp_verify_nonce($nonce, 'wp_rest')) {
        $has_valid_nonce = true;
    }

    if (!$has_valid_nonce && !mailsafepro_verify_origin($request)) {
        return new WP_REST_Response([
            'valid'  => null,
            'detail' => 'forbidden_origin',
        ], 403);
    }

    // Rate limiting (skip for authenticated requests)
    $ip = mailsafepro_get_client_ip();
    if (!$has_valid_nonce && mailsafepro_is_rate_limited($ip)) {
        return new WP_REST_Response([
            'valid'  => null,
            'detail' => 'rate_limited',
        ], 429);
    }

    // Check cache
    $cache_key = 'mailsafepro_' . md5(strtolower($email));
    $cached = get_transient($cache_key);
    if (is_array($cached)) {
        $cached['cached'] = true;
        return new WP_REST_Response($cached, 200);
    }

    // Get API configuration
    $base_url = rtrim(get_option('mailsafepro_api_base_url', ''), '/');
    $path = '/' . ltrim(get_option('mailsafepro_validation_path', '/validate/email'), '/');
    $api_key = get_option('mailsafepro_api_key', '');
    $timeout = (int) get_option('mailsafepro_timeout', 15);
    $cache_ttl = (int) get_option('mailsafepro_cache_ttl', 30);

    if (!$base_url || !$api_key) {
        return new WP_REST_Response([
            'valid'  => null,
            'detail' => 'api_not_configured',
        ], 503);
    }

    // Make API request
    $response = wp_remote_post($base_url . $path, [
        'timeout' => min(max($timeout, 5), 60),
        'headers' => [
            'Content-Type' => 'application/json',
            'X-API-Key'    => $api_key,
            'User-Agent'   => 'MailSafePro-WordPress/' . MAILSAFEPRO_VERSION,
        ],
        'body' => wp_json_encode(['email' => $email]),
    ]);

    if (is_wp_error($response)) {
        $error_code = $response->get_error_code();
        $error_msg = $response->get_error_message();

        if ($error_code === 'http_request_failed' && strpos($error_msg, 'cURL error 28') !== false) {
            return new WP_REST_Response([
                'valid'  => null,
                'detail' => 'timeout',
            ], 504);
        }

        return new WP_REST_Response([
            'valid'  => null,
            'detail' => 'upstream_unreachable',
        ], 502);
    }

    $status_code = (int) wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    $data = is_array($data) ? $data : [];

    // Handle validation errors
    if ($status_code === 422 || (isset($data['type']) && $data['type'] === 'validation_error')) {
        $data['valid'] = false;
        if (empty($data['detail'])) {
            $data['detail'] = __('This email is not valid.', 'mailsafepro');
        }
    } elseif (!array_key_exists('valid', $data)) {
        $data['valid'] = null;
    }

    // Apply strict mode policy
    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;
    if ($strict && $data['valid'] !== false) {
        $should_reject = (
            (isset($data['suggested_action']) && $data['suggested_action'] === 'reject') ||
            (isset($data['risk_score']) && is_numeric($data['risk_score']) && (float) $data['risk_score'] >= 0.7)
        );

        if ($should_reject) {
            $data['valid'] = false;
            $data['strict_mode_applied'] = true;
            if (empty($data['detail'])) {
                $data['detail'] = __('Blocked by strict mode policy.', 'mailsafepro');
            }
        }
    }

    // Cache valid results
    if ($data['valid'] !== null && $cache_ttl > 0) {
        set_transient($cache_key, $data, $cache_ttl * MINUTE_IN_SECONDS);
    }

    /**
     * Filter the validation response before returning.
     *
     * @since 1.0.0
     * @param array  $data  Response data.
     * @param string $email Validated email.
     */
    $data = apply_filters('mailsafepro_validation_response', $data, $email);

    return new WP_REST_Response($data, 200);
}

/**
 * Handle status check request (admin only).
 *
 * @since 1.0.0
 * @param WP_REST_Request $request REST request object.
 * @return WP_REST_Response Response object.
 */
function mailsafepro_handle_status(WP_REST_Request $request) {
    $base_url = get_option('mailsafepro_api_base_url', '');
    $api_key = get_option('mailsafepro_api_key', '');

    return new WP_REST_Response([
        'configured' => !empty($base_url) && !empty($api_key),
        'version'    => MAILSAFEPRO_VERSION,
        'php'        => PHP_VERSION,
        'wordpress'  => get_bloginfo('version'),
    ], 200);
}
