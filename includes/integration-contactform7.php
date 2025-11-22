<?php
defined('ABSPATH') || exit;

/**
 * Hook de validación para Contact Form 7
 */
add_filter('wpcf7_validate_email*', 'mailsafepro_cf7_validate_email', 20, 2);

function mailsafepro_cf7_validate_email($result, $tag) {
    $name = $tag->name;

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Contact Form 7 verifies nonce before this hook
    if (!isset($_POST[$name])) {
        return $result;
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Contact Form 7 handles nonce verification
    $email = sanitize_email(wp_unslash($_POST[$name]));
    
    if (!$email) {
        return $result;
    }

    $response = wp_remote_post(rest_url('mailsafepro/v1/validate'), [
        'timeout' => 8,
        'headers' => [
            'Content-Type' => 'application/json',
            'Referer'      => home_url('/'),
        ],
        'body' => wp_json_encode(['email' => $email]),
    ]);

    if (is_wp_error($response)) {
        return $result;
    }

    $data = json_decode(wp_remote_retrieve_body($response), true);

    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;

    $should_fail = is_array($data) && (
        (array_key_exists('valid', $data) && $data['valid'] === false)
        || (isset($data['type']) && $data['type'] === 'validation_error')
        || ($strict && (
            (isset($data['suggested_action']) && $data['suggested_action'] === 'reject')
            || (isset($data['risk_score']) && is_numeric($data['risk_score']) && (float)$data['risk_score'] >= 0.7)
        ))
    );

    if ($should_fail) {
        $msg = !empty($data['detail']) ? $data['detail'] : __('This email is invalid.', 'mailsafepro');
        $result->invalidate($tag, esc_html($msg));
    }

    return $result;
}
