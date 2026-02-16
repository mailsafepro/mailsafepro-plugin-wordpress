/**
 * MailSafePro Frontend JavaScript
 *
 * Provides real-time email validation for form inputs.
 *
 * @package MailSafePro
 * @since 1.0.0
 */

(function ($) {
    'use strict';

    // Exit if jQuery not available
    if (typeof $ === 'undefined') {
        return;
    }

    /**
     * Debounce function to limit API calls.
     *
     * @param {Function} fn - Function to debounce.
     * @param {number} wait - Milliseconds to wait.
     * @return {Function} Debounced function.
     */
    function debounce(fn, wait) {
        var timeout;
        return function () {
            var context = this;
            var args = arguments;
            clearTimeout(timeout);
            timeout = setTimeout(function () {
                fn.apply(context, args);
            }, wait);
        };
    }

    /**
     * Set validation message.
     *
     * @param {jQuery} $el - Message element.
     * @param {string} text - Message text.
     * @param {string} type - Message type: 'success', 'error', or empty.
     */
    function setMessage($el, text, type) {
        $el.text(text)
           .removeClass('error success')
           .addClass(type || '');
    }

    /**
     * Add email suggestion button.
     *
     * @param {jQuery} $input - Input element.
     * @param {jQuery} $msg - Message element.
     * @param {string} email - Suggested email.
     */
    function addSuggestion($input, $msg, email) {
        // Remove existing suggestion
        $msg.siblings('.mailsafepro-suggestion').remove();

        if (!email) {
            return;
        }

        // Get localized label
        var label = (window.mailsafeproApiSettings && 
                     mailsafeproApiSettings.i18n && 
                     mailsafeproApiSettings.i18n.useSuggestion) 
            ? mailsafeproApiSettings.i18n.useSuggestion 
            : 'Use suggestion:';

        // Create suggestion button
        var $btn = $('<button>', {
            type: 'button',
            'class': 'mailsafepro-suggestion',
            role: 'button',
            tabindex: '0',
            'aria-label': email,
            text: label + ' ' + email
        });

        // Handle click and keyboard events
        $btn.on('click keydown', function (e) {
            if (e.type === 'click' || 
                (e.type === 'keydown' && (e.key === 'Enter' || e.key === ' '))) {
                e.preventDefault();
                $input.val(email).trigger('input').focus();
            }
        });

        $msg.after($btn);
    }

    /**
     * Validate email via API.
     *
     * @param {jQuery} $input - Input element.
     * @param {jQuery} $msg - Message element.
     * @param {string} email - Email to validate.
     */
    function validateEmail($input, $msg, email) {
        var settings = window.mailsafeproApiSettings || {};
        var i18n = settings.i18n || {};

        // Show validating message
        setMessage($msg, i18n.validating || 'Validating...', '');

        $.ajax({
            url: settings.validateUrl,
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ email: email }),
            beforeSend: function (xhr) {
                if (settings.nonce) {
                    xhr.setRequestHeader('X-WP-Nonce', settings.nonce);
                }
            }
        })
        .done(function (resp) {
            if (resp && resp.valid === true) {
                setMessage($msg, i18n.valid || 'Valid email', 'success');
                $msg.siblings('.mailsafepro-suggestion').remove();
            } else if (resp && (resp.valid === false || resp.type === 'validation_error')) {
                setMessage($msg, resp.detail || i18n.invalid || 'Invalid email', 'error');
                
                // Add suggestion if available
                if (resp.suggested_fixes && resp.suggested_fixes.suggested_email) {
                    addSuggestion($input, $msg, resp.suggested_fixes.suggested_email);
                }
            } else if (resp && resp.detail === 'rate_limited') {
                setMessage($msg, i18n.tooMany || 'Too many requests', 'error');
            } else if (resp && resp.detail === 'timeout') {
                setMessage($msg, i18n.error || 'Could not validate', 'error');
            } else {
                setMessage($msg, i18n.error || 'Could not validate', 'error');
            }
        })
        .fail(function (jqXHR) {
            if (jqXHR && jqXHR.status === 429) {
                setMessage($msg, i18n.tooMany || 'Too many requests', 'error');
            } else {
                setMessage($msg, i18n.error || 'Could not validate', 'error');
            }
        });
    }

    /**
     * Initialize validation on DOM ready.
     */
    $(function () {
        // Selector for email inputs to validate
        var selector = '.mailsafepro-email-validator input[type="email"], ' +
                       'input[type="email"][data-mailsafepro="1"]';

        // Handle input events with debounce
        $(document).on('input', selector, debounce(function () {
            var $input = $(this);

            // Normalize input: trim and remove trailing punctuation
            var raw = ($input.val() || '').trim();
            var email = raw.replace(/[)\].,;:]+$/, '');
            
            if (email !== raw) {
                $input.val(email);
            }

            // Get or create message element
            var $msg = $input.siblings('.mailsafepro-validation-message');
            if (!$msg.length) {
                $msg = $('<div>', {
                    'class': 'mailsafepro-validation-message',
                    'aria-live': 'polite'
                });
                $input.after($msg);
            }

            // Clear previous suggestion
            $msg.siblings('.mailsafepro-suggestion').remove();

            // Skip empty input
            if (!email) {
                setMessage($msg, '', '');
                return;
            }

            // Skip incomplete emails
            if (!email.includes('@') || !email.includes('.')) {
                setMessage($msg, '', '');
                return;
            }

            // Validate via API
            validateEmail($input, $msg, email);
        }, 400));
    });

})(jQuery);
