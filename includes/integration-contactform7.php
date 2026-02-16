<?php
/**
 * Contact Form 7 Integration for MailSafePro
 *
 * Validates email fields in CF7 forms using the MailSafePro API.
 *
 * @package MailSafePro
 * @since 1.0.0
 */

defined('ABSPATH') || exit;

// Only load if Contact Form 7 is active
if (!class_exists('WPCF7')) {
    return;
}

/**
 * Validate email fields in Contact Form 7.
 *
 * @since 1.0.0
 * @param WPCF7_Validation $result Validation result object.
 * @param WPCF7_FormTag    $tag    Form tag object.
 * @return WPCF7_Validation Modified validation result.
 */
add_filter('wpcf7_validate_email*', 'mailsafepro_cf7_validate_email', 20, 2);
add_filter('wpcf7_validate_email', 'mailsafepro_cf7_validate_email', 20, 2);

function mailsafepro_cf7_validate_email($result, $tag) {
    $name = $tag->name;

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 handles nonce verification
    if (!isset($_POST[$name])) {
        return $result;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 handles nonce verification
    $email = sanitize_email(wp_unslash($_POST[$name]));
    
    if (empty($email)) {
        return $result;
    }

    /**
     * Filter whether to skip MailSafePro validation for this email.
     *
     * @since 1.0.0
     * @param bool   $skip  Whether to skip validation.
     * @param string $email Email being validated.
     * @param string $name  Field name.
     */
    if (apply_filters('mailsafepro_cf7_skip_validation', false, $email, $name)) {
        return $result;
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

    // Graceful degradation: allow submission if proxy fails
    if (is_wp_error($response)) {
        /**
         * Action fired when CF7 validation fails due to connection error.
         *
         * @since 1.0.0
         * @param WP_Error $response Error object.
         * @param string   $email    Email that was being validated.
         */
        do_action('mailsafepro_cf7_connection_error', $response, $email);
        return $result;
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    if (!is_array($data)) {
        return $result;
    }

    // Determine if validation should fail
    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;
    
    $should_fail = (
        (array_key_exists('valid', $data) && $data['valid'] === false) ||
        (isset($data['type']) && $data['type'] === 'validation_error') ||
        ($strict && (
            (isset($data['suggested_action']) && $data['suggested_action'] === 'reject') ||
            (isset($data['risk_score']) && is_numeric($data['risk_score']) && (float) $data['risk_score'] >= 0.7)
        ))
    );

    if ($should_fail) {
        $message = !empty($data['detail']) 
            ? $data['detail'] 
            : __('This email address is not valid.', 'mailsafepro');

        $result->invalidate($tag, esc_html($message));

        /**
         * Action fired when CF7 email validation fails.
         *
         * @since 1.0.0
         * @param array  $data  API response data.
         * @param string $email Email that failed validation.
         */
        do_action('mailsafepro_cf7_validation_failed', $data, $email);
    }

    return $result;
}

/**
 * Add MailSafePro status to CF7 system info.
 *
 * @since 1.0.0
 * @param array $info System info array.
 * @return array Modified system info.
 */
add_filter('wpcf7_system_info', function ($info) {
    $configured = !empty(get_option('mailsafepro_api_base_url')) && !empty(get_option('mailsafepro_api_key'));
    $info['mailsafepro'] = $configured ? 'Configured' : 'Not configured';
    return $info;
});
