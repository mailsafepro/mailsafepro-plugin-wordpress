(function($) {
    'use strict';
  
    $(document).ready(function() {
      const $testBtn = $('#mailsafepro-test-btn');
      const $testResult = $('#mailsafepro-test-output');
      const $testJson = $('#mailsafepro-test-json');
  
      if (!$testBtn.length) return;
  
      $testBtn.on('click', function(e) {
        e.preventDefault();
        
        const apiKey = $('#mailsafepro_api_key').val().trim();
        const apiUrl = $('#mailsafepro_api_base_url').val().trim();
        
        if (!apiKey) {
          showResult('err', 'API Key vacía');
          return;
        }
        if (!apiUrl) {
          showResult('err', 'URL de API vacía');
          return;
        }
  
        $testBtn.prop('disabled', true).text('Probando...');
        $testResult.removeClass('mailsafepro-badge--ok mailsafepro-badge--err mailsafepro-badge--warn')
                    .text('Validando...');
        $testJson.empty();
  
        // Llamar al proxy REST de WordPress
        $.ajax({
          url: mailsafeproAdminSettings.validateUrl,
          method: 'POST',
          data: JSON.stringify({ email: 'test@example.com' }),
          contentType: 'application/json',
          headers: {
            'X-WP-Nonce': mailsafeproAdminSettings.nonce
          },
          success: function(response) {
            if (response.valid === true) {
              showResult('ok', 'Válido: la API acepta este email');
            } else {
              showResult('warn', 'Inválido: ' + (response.detail || 'Email rechazado'));
            }
            $testJson.text(JSON.stringify(response, null, 2));
          },
          error: function(xhr) {
            let msg = 'Error de conexión';
            if (xhr.responseJSON && xhr.responseJSON.message) {
              msg = xhr.responseJSON.message;
            } else if (xhr.status === 401) {
              msg = 'API Key no autorizada';
            } else if (xhr.status === 429) {
              msg = 'Límite de tasa alcanzado';
            }
            showResult('err', msg);
            if (xhr.responseText) {
              $testJson.text(xhr.responseText);
            }
          },
          complete: function() {
            $testBtn.prop('disabled', false).text('Probar conexión');
          }
        });
      });
  
      function showResult(type, text) {
        $testResult.removeClass('mailsafepro-badge--ok mailsafepro-badge--err mailsafepro-badge--warn')
                    .addClass('mailsafepro-badge mailsafepro-badge--' + type)
                    .text(text);
      }
    });
  })(jQuery);
  