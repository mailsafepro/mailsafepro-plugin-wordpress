(function ($) {
  'use strict';

  function debounce(fn, wait) {
    let t;
    return function () {
      const ctx = this, args = arguments;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(ctx, args); }, wait);
    };
  }

  function setMsg($el, text, type) {
    $el.text(text).removeClass('error success').addClass(type || '');
  }

  function addSuggestion($input, $msg, email) {
    $msg.siblings('.mailsafepro-suggestion').remove();
    if (!email) return;
    const label = (window.mailsafeproApiSettings && mailsafeproApiSettings.i18n && mailsafeproApiSettings.i18n.useSuggestion) ? mailsafeproApiSettings.i18n.useSuggestion : 'Usar sugerencia';
    const $btn = $('<button type="button" class="mailsafepro-suggestion" role="button" tabindex="0" aria-label="' + email + '"></button>').text(label + ' ' + email);
    $btn.on('click keydown', function (e) {
      if (e.type === 'click' || (e.type === 'keydown' && (e.key === 'Enter' || e.key === ' '))) {
        e.preventDefault();
        $input.val(email).trigger('input').focus();
      }
    });
    $msg.after($btn);
  }

  $(function () {
    const selector = '.mailsafepro-email-validator input[type="email"], input[type="email"][data-mailsafepro="1"]';

    $(document).on('input', selector, debounce(function () {
      const $input = $(this);

      // Normalize trailing punctuation
      const raw = ($input.val() || '').trim();
      const email = raw.replace(/[)\].,;:]+$/, '');
      if (email !== raw) { $input.val(email); }

      let $msg = $input.siblings('.mailsafepro-validation-message');
      if (!$msg.length) {
        $msg = $('<div class="mailsafepro-validation-message" aria-live="polite"></div>');
        $input.after($msg);
      }

      // Clear previous suggestion
      $msg.siblings('.mailsafepro-suggestion').remove();

      if (!email) {
        setMsg($msg, '', '');
        return;
      }

      if (!email.includes('@') || !email.includes('.')) {
        setMsg($msg, '', ''); // No mostrar nada hasta que sea mínimamente válido
        return;
      }

      // ELIMINADA LA VALIDACIÓN LOCAL - ahora va directo a la API
      setMsg($msg, mailsafeproApiSettings.i18n.validating, '');

      $.ajax({
        url: mailsafeproApiSettings.validateUrl,
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ email: email }),
        beforeSend: function (xhr) {
          if (mailsafeproApiSettings.nonce) {
            xhr.setRequestHeader('X-WP-Nonce', mailsafeproApiSettings.nonce);
          }
        }
      })
        .done(function (resp) {
          if (resp && (resp.valid === true)) {
            setMsg($msg, mailsafeproApiSettings.i18n.valid, 'success');
          } else if (resp && (resp.valid === false || resp.type === 'validation_error')) {
            setMsg($msg, resp.detail || mailsafeproApiSettings.i18n.invalid, 'error');
            if (resp.suggested_fixes && resp.suggested_fixes.suggested_email) {
              addSuggestion($input, $msg, resp.suggested_fixes.suggested_email);
            }
          } else if (resp && resp.detail === 'rate_limited') {
            setMsg($msg, mailsafeproApiSettings.i18n.tooMany, 'error');
          } else if (resp && resp.detail === 'timeout') {
            setMsg($msg, mailsafeproApiSettings.i18n.error, 'error');
          } else {
            setMsg($msg, mailsafeproApiSettings.i18n.error, 'error');
          }
        })
        .fail(function (jq) {
          if (jq && jq.status === 429) {
            setMsg($msg, mailsafeproApiSettings.i18n.tooMany, 'error');
          } else {
            setMsg($msg, mailsafeproApiSettings.i18n.error, 'error');
          }
        });
    }, 400));
  });
})(jQuery);
