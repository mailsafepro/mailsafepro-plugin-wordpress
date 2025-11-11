(function($) {
    'use strict';
  
    $(document).ready(function() {
      const $testBtn = $('#mev-test-btn');
      const $testResult = $('#mev-test-result');
      const $testJson = $('#mev-test-json');
  
      if (!$testBtn.length) return;
  
      $testBtn.on('click', function(e) {
        e.preventDefault();
        
        const apiKey = $('#mev_api_key').val().trim();
        const apiUrl = $('#mev_api_url').val().trim();
        
        if (!apiKey) {
          showResult('err', 'API Key vacía');
          return;
        }
        if (!apiUrl) {
          showResult('err', 'URL de API vacía');
          return;
        }
  
        $testBtn.prop('disabled', true).text('Probando...');
        $testResult.removeClass('mev-badge--ok mev-badge--err mev-badge--warn')
                    .text('Validando...');
        $testJson.empty();
  
        // Llamar al proxy REST de WordPress
        $.ajax({
          url: mevAdminSettings.validateUrl,
          method: 'POST',
          data: JSON.stringify({ email: 'test@example.com' }),
          contentType: 'application/json',
          headers: {
            'X-WP-Nonce': mevAdminSettings.nonce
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
        $testResult.removeClass('mev-badge--ok mev-badge--err mev-badge--warn')
                    .addClass('mev-badge mev-badge--' + type)
                    .text(text);
      }
    });
  })(jQuery);
  