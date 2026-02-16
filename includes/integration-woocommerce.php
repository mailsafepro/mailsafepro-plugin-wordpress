<?php
/**
 * WooCommerce Integration for MailSafePro
 *
 * Validates email fields in WooCommerce checkout using the MailSafePro API.
 *
 * @package MailSafePro
 * @since 1.0.0
 */

defined('ABSPATH') || exit;

// Only load if WooCommerce is active
if (!class_exists('WooCommerce')) {
    return;
}

/**
 * Validate billing email during WooCommerce checkout.
 *
 * @since 1.0.0
 * @param array    $data   Checkout data.
 * @param WP_Error $errors Validation errors object.
 */
add_action('woocommerce_after_checkout_validation', 'mailsafepro_woocommerce_validate_email', 10, 2);

function mailsafepro_woocommerce_validate_email($data, $errors) {
    // Skip if there are already errors
    if ($errors->get_error_codes()) {
        return;
    }

    $email = isset($data['billing_email']) ? sanitize_email($data['billing_email']) : '';
    
    if (empty($email)) {
        return;
    }

    /**
     * Filter whether to skip MailSafePro validation for WooCommerce checkout.
     *
     * @since 1.0.0
     * @param bool   $skip  Whether to skip validation.
     * @param string $email Email being validated.
     * @param array  $data  Checkout data.
     */
    if (apply_filters('mailsafepro_wc_skip_validation', false, $email, $data)) {
        return;
    }

    // Call local proxy
    $response = wp_remote_post(rest_url('mailsafepro/v1/validate'), [
        'timeout' => 8,
        'headers' => [
            'Content-Type' => 'application/json',
            'Referer'      => home_url('/'),
        ],
        'body' => wp_json_encode(['email' => $email]),
    ]);

    // Graceful degradation: allow checkout if proxy fails
    if (is_wp_error($response)) {
        /**
         * Action fired when WC validation fails due to connection error.
         *
         * @since 1.0.0
         * @param WP_Error $response Error object.
         * @param string   $email    Email that was being validated.
         */
        do_action('mailsafepro_wc_connection_error', $response, $email);
        return;
    }

    $result = json_decode(wp_remote_retrieve_body($response), true);

    if (!is_array($result)) {
        return;
    }

    // Determine if validation should fail
    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;
    
    $should_fail = (
        (array_key_exists('valid', $result) && $result['valid'] === false) ||
        (isset($result['type']) && $result['type'] === 'validation_error') ||
        ($strict && (
            (isset($result['suggested_action']) && $result['suggested_action'] === 'reject') ||
            (isset($result['risk_score']) && is_numeric($result['risk_score']) && (float) $result['risk_score'] >= 0.7)
        ))
    );

    if ($should_fail) {
        $message = !empty($result['detail']) 
            ? $result['detail'] 
            : __('Please enter a valid email address.', 'mailsafepro');

        $errors->add('billing_email_validation', esc_html($message));

        /**
         * Action fired when WC email validation fails.
         *
         * @since 1.0.0
         * @param array  $result API response data.
         * @param string $email  Email that failed validation.
         */
        do_action('mailsafepro_wc_validation_failed', $result, $email);
    }
}

/**
 * Validate email during WooCommerce registration.
 *
 * @since 1.0.0
 * @param WP_Error $errors   Validation errors object.
 * @param string   $username Username.
 * @param string   $email    Email address.
 * @return WP_Error Modified errors object.
 */
add_filter('woocommerce_registration_errors', 'mailsafepro_woocommerce_registration_validate', 10, 3);

function mailsafepro_woocommerce_registration_validate($errors, $username, $email) {
    $email = sanitize_email($email);
    
    if (empty($email) || $errors->get_error_codes()) {
        return $errors;
    }

    /**
     * Filter whether to skip MailSafePro validation for WooCommerce registration.
     *
     * @since 1.0.0
     * @param bool   $skip  Whether to skip validation.
     * @param string $email Email being validated.
     */
    if (apply_filters('mailsafepro_wc_registration_skip_validation', false, $email)) {
        return $errors;
    }

    // Call local proxy
    $response = wp_remote_post(rest_url('mailsafepro/v1/validate'), [
        'timeout' => 8,
        'headers' => [
            'Content-Type' => 'application/json',
            'Referer'      => home_url('/'),
        ],
        'body' => wp_json_encode(['email' => $email]),
    ]);

    if (is_wp_error($response)) {
        return $errors;
    }

    $result = json_decode(wp_remote_retrieve_body($response), true);

    if (!is_array($result)) {
        return $errors;
    }

    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;
    
    $should_fail = (
        (array_key_exists('valid', $result) && $result['valid'] === false) ||
        (isset($result['type']) && $result['type'] === 'validation_error') ||
        ($strict && (
            (isset($result['suggested_action']) && $result['suggested_action'] === 'reject') ||
            (isset($result['risk_score']) && is_numeric($result['risk_score']) && (float) $result['risk_score'] >= 0.7)
        ))
    );

    if ($should_fail) {
        $message = !empty($result['detail']) 
            ? $result['detail'] 
            : __('Please enter a valid email address.', 'mailsafepro');

        $errors->add('email_validation', esc_html($message));
    }

    return $errors;
}

/**
 * Add MailSafePro status to WooCommerce system status.
 *
 * @since 1.0.0
 * @param array $debug_data Debug data array.
 * @return array Modified debug data.
 */
add_filter('woocommerce_system_status_report', function ($debug_data) {
    $configured = !empty(get_option('mailsafepro_api_base_url')) && !empty(get_option('mailsafepro_api_key'));
    
    echo '<tr><td data-export-label="MailSafePro">' . esc_html__('MailSafePro', 'mailsafepro') . ':</td>';
    echo '<td class="help">&nbsp;</td>';
    echo '<td>' . ($configured ? '<mark class="yes"><span class="dashicons dashicons-yes"></span></mark>' : '<mark class="no">&ndash;</mark>') . '</td></tr>';
    
    return $debug_data;
});
