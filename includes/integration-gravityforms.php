<?php
defined('ABSPATH') || exit;

/**
 * Integración con Gravity Forms
 * Hook: gform_validation
 */

// Solo registrar el hook si Gravity Forms está activo
if (class_exists('GFForms')) {
    add_filter('gform_validation', 'mailsafepro_gravityforms_validate_email');
}

function mailsafepro_gravityforms_validate_email($validation_result) {
    $form = $validation_result['form'];
    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;

    foreach ($form['fields'] as &$field) {
        // Solo validar campos de tipo email
        if (!isset($field->type) || $field->type !== 'email') {
            continue;
        }

        // Obtener el valor del campo
        $value = rgpost("input_{$field->id}");
        $email = sanitize_email($value);
        
        if (!$email) {
            continue;
        }

        // Llamar a la API de validación
        $response = wp_remote_post(rest_url('mailsafepro/v1/validate'), [
            'timeout' => 8,
            'headers' => [
                'Content-Type' => 'application/json',
                'Referer'      => home_url('/'),
            ],
            'body' => wp_json_encode(['email' => $email]),
        ]);

        if (is_wp_error($response)) {
            // Degradación: permite envío si el proxy no responde
            continue;
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        // Determinar si debe fallar
        $should_fail = is_array($data) && (
            (array_key_exists('valid', $data) && $data['valid'] === false)
            || (isset($data['type']) && $data['type'] === 'validation_error')
            || ($strict && (
                (isset($data['suggested_action']) && $data['suggested_action'] === 'reject')
                || (isset($data['risk_score']) && is_numeric($data['risk_score']) && (float)$data['risk_score'] >= 0.7)
            ))
        );

        if ($should_fail) {
            $validation_result['is_valid'] = false;
            $field->failed_validation = true;
            $field->validation_message = !empty($data['detail'])
                ? esc_html($data['detail'])
                : __('This email is not valid.', 'mailsafepro');
        }
    }

    $validation_result['form'] = $form;
    return $validation_result;
}
