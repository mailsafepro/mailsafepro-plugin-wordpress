<?php
/**
 * Gravity Forms Integration for MailSafePro
 *
 * Validates email fields in Gravity Forms using the MailSafePro API.
 *
 * @package MailSafePro
 * @since 1.0.0
 */

defined('ABSPATH') || exit;

// Only load if Gravity Forms is active
if (!class_exists('GFForms')) {
    return;
}

/**
 * Validate email fields in Gravity Forms.
 *
 * @since 1.0.0
 * @param array $validation_result Validation result array.
 * @return array Modified validation result.
 */
add_filter('gform_validation', 'mailsafepro_gravityforms_validate_email', 20);

function mailsafepro_gravityforms_validate_email($validation_result) {
    $form = $validation_result['form'];
    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;

    foreach ($form['fields'] as &$field) {
        // Only validate email fields
        if (!isset($field->type) || $field->type !== 'email') {
            continue;
        }

        // Skip if field already failed validation
        if (!empty($field->failed_validation)) {
            continue;
        }

        // Get field value using Gravity Forms helper
        $value = rgpost("input_{$field->id}");
        $email = sanitize_email($value);
        
        if (empty($email)) {
            continue;
        }

        /**
         * Filter whether to skip MailSafePro validation for this field.
         *
         * @since 1.0.0
         * @param bool   $skip  Whether to skip validation.
         * @param string $email Email being validated.
         * @param object $field Gravity Forms field object.
         */
        if (apply_filters('mailsafepro_gf_skip_validation', false, $email, $field)) {
            continue;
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
             * Action fired when GF validation fails due to connection error.
             *
             * @since 1.0.0
             * @param WP_Error $response Error object.
             * @param string   $email    Email that was being validated.
             * @param object   $field    Gravity Forms field object.
             */
            do_action('mailsafepro_gf_connection_error', $response, $email, $field);
            continue;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($data)) {
            continue;
        }

        // Determine if validation should fail
        $should_fail = (
            (array_key_exists('valid', $data) && $data['valid'] === false) ||
            (isset($data['type']) && $data['type'] === 'validation_error') ||
            ($strict && (
                (isset($data['suggested_action']) && $data['suggested_action'] === 'reject') ||
                (isset($data['risk_score']) && is_numeric($data['risk_score']) && (float) $data['risk_score'] >= 0.7)
            ))
        );

        if ($should_fail) {
            $validation_result['is_valid'] = false;
            $field->failed_validation = true;
            $field->validation_message = !empty($data['detail'])
                ? esc_html($data['detail'])
                : __('This email address is not valid.', 'mailsafepro');

            /**
             * Action fired when GF email validation fails.
             *
             * @since 1.0.0
             * @param array  $data  API response data.
             * @param string $email Email that failed validation.
             * @param object $field Gravity Forms field object.
             */
            do_action('mailsafepro_gf_validation_failed', $data, $email, $field);
        }
    }

    $validation_result['form'] = $form;
    return $validation_result;
}

/**
 * Add MailSafePro info to Gravity Forms system status.
 *
 * @since 1.0.0
 * @param array $system_status System status array.
 * @return array Modified system status.
 */
add_filter('gform_system_status', function ($system_status) {
    $configured = !empty(get_option('mailsafepro_api_base_url')) && !empty(get_option('mailsafepro_api_key'));
    
    $system_status[] = [
        'label'        => 'MailSafePro',
        'label_export' => 'MailSafePro',
        'value'        => $configured ? __('Configured', 'mailsafepro') : __('Not configured', 'mailsafepro'),
        'value_export' => $configured ? 'Configured' : 'Not configured',
        'is_valid'     => $configured,
    ];
    
    return $system_status;
});
