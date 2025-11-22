<?php
defined('ABSPATH') || exit;

add_action('rest_api_init', function () {
    register_rest_route('mailsafepro/v1', '/validate', [
        'methods'  => 'POST',
        'permission_callback' => '__return_true', // Public endpoint for frontend widget
        'args'     => [
            'email' => [
                'required' => true,
                'type' => 'string',
                'validate_callback' => 'is_email',
                'sanitize_callback' => 'sanitize_email',
            ],
        ],
        'callback' => 'mailsafepro_handle_validate',
    ]);
});

function mailsafepro_get_client_ip() {
    foreach (['HTTP_CLIENT_IP','HTTP_X_FORWARDED_FOR','REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $v = sanitize_text_field(wp_unslash($_SERVER[$k]));
            if ($k === 'HTTP_X_FORWARDED_FOR') {
                $parts = explode(',', $v);
                return trim($parts[0]);
            }
            return $v;
        }
    }
    return '0.0.0.0';
}

function mailsafepro_rate_limited($ip) {
    $key = 'mailsafepro_rl_' . hash('sha256', $ip);
    $count = (int) get_transient($key);
    $count++;
    set_transient($key, $count, 30);
    return $count > 20;
}

function mailsafepro_handle_validate( WP_REST_Request $request ) {
    $email = sanitize_email($request->get_param('email'));
    if (!$email) {
        return new WP_REST_Response(['valid'=>false, 'detail'=>'invalid_email'], 400);
    }

    // same-host or valid nonce gate
    $referer = wp_get_raw_referer();
    $same_host = true;
    if ($referer) {
        $rhost = wp_parse_url($referer, PHP_URL_HOST);
        $shost = wp_parse_url(home_url(), PHP_URL_HOST);
        $same_host = $rhost && $shost && strtolower($rhost) === strtolower($shost);
    }
    $nonce = $request->get_header('X-WP-Nonce');
    $has_valid_nonce = $nonce && wp_verify_nonce($nonce, 'wp_rest');
    if (!$has_valid_nonce && !$same_host) {
        return new WP_REST_Response(['valid'=>null, 'detail'=>'forbidden_origin'], 403);
    }

    $ip = mailsafepro_get_client_ip();
    if (!$has_valid_nonce && mailsafepro_rate_limited($ip)) {
        return new WP_REST_Response(['valid'=>null, 'detail'=>'rate_limited'], 200);
    }

    // cache
    $ckey = 'mailsafepro_cache_' . md5(strtolower($email));
    $cached = get_transient($ckey);
    if (is_array($cached)) {
        return new WP_REST_Response($cached, 200);
    }

    $base = rtrim(get_option('mailsafepro_api_base_url',''), '/');
    $path = '/' . ltrim(get_option('mailsafepro_validate_path','/validate/email'), '/');
    $key  = get_option('mailsafepro_api_key','');

    if (!$base || !$key) {
        return new WP_REST_Response(['valid'=>null, 'detail'=>'api_not_configured'], 200);
    }    

    $resp = wp_remote_post($base.$path, [
        'timeout' => 15,
        'headers' => [
            'Content-Type' => 'application/json',
            'X-API-Key'    => $key,
        ],
        'body' => wp_json_encode(['email' => $email]),
    ]);

    if (is_wp_error($resp)) {
        $ecode = $resp->get_error_code();
        $emsg  = $resp->get_error_message();
        if ($ecode === 'timeout' || strpos($emsg, 'cURL error 28') !== false) {
            return new WP_REST_Response(['valid'=>null,'detail'=>'timeout'], 200);
        }
        return new WP_REST_Response(['valid'=>null,'detail'=>'upstream_unreachable'], 200);
    }

    $code = (int) wp_remote_retrieve_response_code($resp);
    $body = wp_remote_retrieve_body($resp);
    $data = json_decode($body, true);
    $data = is_array($data) ? $data : [];

    // 422 or validation_error => invalid
    if ($code === 422 || (isset($data['type']) && $data['type'] === 'validation_error')) {
        $data['valid'] = false;
        if (empty($data['detail'])) {
            $data['detail'] = __('This email is not valid.', 'mailsafepro');
        }
    } elseif (!array_key_exists('valid', $data)) {
        $data['valid'] = null;
    }

    // Strict mode policy
    $strict = (int) get_option('mailsafepro_strict_mode', 0) === 1;
    if ($strict && $data['valid'] !== false) {
        $reject = isset($data['suggested_action']) && $data['suggested_action'] === 'reject';
        $high_risk = isset($data['risk_score']) && is_numeric($data['risk_score']) && (float)$data['risk_score'] >= 0.7;
        if ($reject || $high_risk) {
            $data['valid'] = false;
            if (empty($data['detail'])) {
                $data['detail'] = __('High risk or rejected by policy', 'mailsafepro');
            }
        }
    }

    if ($data['valid'] !== null) {
        set_transient($ckey, $data, 30 * MINUTE_IN_SECONDS);
    }

    return new WP_REST_Response($data, 200);
}
