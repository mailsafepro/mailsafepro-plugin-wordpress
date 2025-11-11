<?php
defined('ABSPATH') || exit;

/**
 * Menú de ajustes.
 */
add_action('admin_menu', function () {
    add_options_page(
        __('MailSafePro', 'mailsafepro'),
        __('MailSafePro', 'mailsafepro'),
        'manage_options',
        'mev-settings',
        'mev_settings_page_html'
    );
});

/**
 * Registro de opciones y campos.
 */
add_action('admin_init', function () {
    register_setting('mev_settings', 'mev_api_base_url', ['type'=>'string','sanitize_callback'=>'esc_url_raw']);
    register_setting('mev_settings', 'mev_validation_path', ['type'=>'string','sanitize_callback'=>'sanitize_text_field']);
    register_setting('mev_settings', 'mev_api_key',      ['type'=>'string','sanitize_callback'=>'sanitize_text_field']);
    register_setting('mev_settings', 'mev_strict_mode',  ['type'=>'boolean','sanitize_callback'=>fn($v)=>$v?1:0, 'default'=>0]);

    add_settings_section('mev_main', __('API settings', 'mailsafepro'), '__return_false', 'mev-settings');

    add_settings_field('mev_api_base_url', __('API Base URL', 'mailsafepro'), function () {
        $v = get_option('mev_api_base_url', '');
        echo '<input type="text" id="mev_api_base_url" name="mev_api_base_url" value="' . esc_attr($v) . '" class="regular-text" />';
    }, 'mev-settings', 'mev_main');
    
    add_settings_field('mev_validation_path', __('Validation Path', 'mailsafepro'), function () {
        $v = get_option('mev_validation_path', '/validate/email');
        echo '<input type="text" id="mev_validation_path" name="mev_validation_path" value="' . esc_attr($v) . '" class="regular-text" />';
    }, 'mev-settings', 'mev_main');
    
    add_settings_field('mev_api_key', __('API Key (server-side)', 'mailsafepro'), function () {
        $v = get_option('mev_api_key', '');
        echo '<input type="password" id="mev_api_key" name="mev_api_key" value="' . esc_attr($v) . '" class="regular-text" autocomplete="off" />';
    }, 'mev-settings', 'mev_main');  

    add_settings_field('mev_strict_mode', __('Strict mode', 'mailsafepro'), function () {
        $v = (int) get_option('mev_strict_mode', 0);
        echo '<label><input type="checkbox" name="mev_strict_mode" value="1" '.checked(1,$v,false).'> ' .
             esc_html__('Block when suggested_action=reject or risk_score ≥ 0.7', 'mailsafepro') .
             '</label>';
    }, 'mev-settings', 'mev_main');
});

/**
 * Render de la página de ajustes y bloque de "Test connection".
 */
function mev_settings_page_html() {
    if (!current_user_can('manage_options')) { return; }
    ?>
    <div class="wrap">
      <h1><?php echo esc_html__('MailSafePro', 'mailsafepro'); ?></h1>
      <form method="post" action="options.php">
        <?php
          settings_fields('mev_settings');
          do_settings_sections('mev-settings');
          submit_button();
        ?>
      </form>

      <hr>
      <h2><?php echo esc_html__('Test connection', 'mailsafepro'); ?></h2>
      <p><?php echo esc_html__('Verify your configuration without exposing the API Key.', 'mailsafepro'); ?></p>
      <div id="mev-test">
        <input type="email" id="mev-test-email" class="regular-text" placeholder="user@example.com" />
        <button class="button" id="mev-test-btn"><?php echo esc_html__('Test', 'mailsafepro'); ?></button>
        <div id="mev-test-output" class="mev-badge" aria-live="polite"></div>
        <pre id="mev-test-json" style="white-space:pre-wrap; margin-top:8px;"></pre>
      </div>
    </div>
    <script>
    (function(){
      const $btn = document.getElementById('mev-test-btn');
      const $inp = document.getElementById('mev-test-email');
      const $out = document.getElementById('mev-test-output');
      const $json = document.getElementById('mev-test-json');

      function setBadge(text, type){
        $out.className = 'mev-badge ' + (type === 'ok' ? 'mev-badge--ok' : type === 'warn' ? 'mev-badge--warn' : 'mev-badge--err');
        $out.textContent = text;
      }

      $btn.addEventListener('click', function(e){
        e.preventDefault();
        const email = ($inp.value || '').trim();
        setBadge('<?php echo esc_js(__('Testing…', 'mailsafepro')); ?>', 'warn');
        $json.textContent = '';

        const data = new FormData();
        data.append('action','mev_test_connection');
        data.append('email', email);
        data.append('_wpnonce','<?php echo esc_js( wp_create_nonce('mev_test_connection') ); ?>');

        fetch(ajaxurl, { method:'POST', body:data, credentials:'same-origin' })
          .then(r=>r.json())
          .then(j=>{
            const msg = (j && j.message) ? j.message : JSON.stringify(j);
            const ok = !!(j && j.success === true);
            const warn = !ok && /Inconclusive|Timeout/i.test(msg);
            setBadge(msg, ok ? 'ok' : (warn ? 'warn' : 'err'));
            try {
              const ix = msg.indexOf('{');
              if (ix > -1) {
                $json.textContent = JSON.stringify(JSON.parse(msg.slice(ix)), null, 2);
              } else {
                $json.textContent = '';
              }
            } catch(e){ $json.textContent = ''; }
          })
          .catch(err=>{
            setBadge('Error: ' + (err && err.message ? err.message : String(err)), 'err');
            $json.textContent = '';
          });
      });
    })();
    </script>
    <?php
}

/**
 * AJAX de prueba: usa el proxy local y clasifica estados.
 */
add_action('wp_ajax_mev_test_connection', 'mev_ajax_test_connection');
function mev_ajax_test_connection() {
    if (!current_user_can('manage_options')) {
        wp_send_json(['success'=>false,'message'=>__('Unauthorized', 'mailsafepro')], 403);
    }
    check_ajax_referer('mev_test_connection');

    $email = sanitize_email(wp_unslash($_POST['email'] ?? 'test@example.com'));
    $resp = wp_remote_post(rest_url('mev/v1/validate'), [
        'timeout' => 8,
        'headers' => [
            'Content-Type' => 'application/json',
            'Referer'      => home_url('/'),
        ],
        'body' => wp_json_encode(['email' => $email ?: 'test@example.com']),
    ]);

    if (is_wp_error($resp)) {
        /* translators: %s is the error message from wp_remote_post */
        wp_send_json(['success'=>false, 'message'=>sprintf(__('Could not connect: %s', 'mailsafepro'), $resp->get_error_message())], 502);
    }

    $data = json_decode(wp_remote_retrieve_body($resp), true);

    if (is_array($data) && isset($data['detail']) && $data['detail'] === 'timeout') {
        wp_send_json(['success'=>false, 'message'=>__('Timeout (8s): could not validate now.', 'mailsafepro').' '.wp_json_encode($data)], 200);
    }

    $is_valid   = is_array($data) && (isset($data['valid']) && $data['valid'] === true);
    $is_invalid = is_array($data) && (
        (isset($data['valid']) && $data['valid'] === false) ||
        (isset($data['type']) && $data['type'] === 'validation_error')
    );

    if ($is_valid) {
        wp_send_json(['success'=>true, 'message'=>__('Valid: API accepts this email.', 'mailsafepro').' '.wp_json_encode($data)]);
    } elseif ($is_invalid) {
        $msg = !empty($data['detail']) ? $data['detail'] : __('This email is not valid.', 'mailsafepro');
        /* translators: %s is the validation error message from the API */
        wp_send_json(['success'=>false, 'message'=>sprintf(__('Invalid: %s', 'mailsafepro'), esc_html($msg)).' '.wp_json_encode($data)], 200);
    } else {
        wp_send_json(['success'=>false, 'message'=>__('Inconclusive now (retry or check limits).', 'mailsafepro').' '.wp_json_encode($data)], 200);
    }
}
