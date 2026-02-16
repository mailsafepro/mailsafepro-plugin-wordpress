/**
 * MailSafePro Admin JavaScript
 *
 * Handles the test connection functionality in the admin settings page.
 *
 * @package MailSafePro
 * @since 1.0.0
 */

(function () {
    'use strict';

    /**
     * Initialize admin functionality when DOM is ready.
     */
    document.addEventListener('DOMContentLoaded', function () {
        const testBtn = document.getElementById('mailsafepro-test-btn');
        const testInput = document.getElementById('mailsafepro-test-email');
        const testOutput = document.getElementById('mailsafepro-test-output');
        const testJson = document.getElementById('mailsafepro-test-json');

        // Exit if elements not found
        if (!testBtn || !testInput || !testOutput || !testJson) {
            return;
        }

        /**
         * Set badge status and message.
         *
         * @param {string} text - Message to display.
         * @param {string} type - Badge type: 'ok', 'warn', or 'err'.
         */
        function setBadge(text, type) {
            const baseClass = 'mailsafepro-badge';
            const typeClass = type === 'ok' ? 'mailsafepro-badge--ok' :
                              type === 'warn' ? 'mailsafepro-badge--warn' :
                              'mailsafepro-badge--err';
            
            testOutput.className = baseClass + ' ' + typeClass;
            testOutput.textContent = text;
        }

        /**
         * Format JSON for display.
         *
         * @param {string} message - Message that may contain JSON.
         */
        function displayJson(message) {
            try {
                const jsonStart = message.indexOf('{');
                if (jsonStart > -1) {
                    const jsonStr = message.slice(jsonStart);
                    const parsed = JSON.parse(jsonStr);
                    testJson.textContent = JSON.stringify(parsed, null, 2);
                } else {
                    testJson.textContent = '';
                }
            } catch (e) {
                testJson.textContent = '';
            }
        }

        /**
         * Handle test button click.
         *
         * @param {Event} e - Click event.
         */
        testBtn.addEventListener('click', function (e) {
            e.preventDefault();

            const email = (testInput.value || '').trim();

            // Get localized strings with fallbacks
            const strings = (typeof mailsafeproAdminSettings !== 'undefined' && mailsafeproAdminSettings.strings) 
                ? mailsafeproAdminSettings.strings 
                : {};
            
            const testingMsg = strings.testing || 'Testing...';

            // Show loading state
            setBadge(testingMsg, 'warn');
            testJson.textContent = '';
            testBtn.disabled = true;

            // Prepare form data
            const formData = new FormData();
            formData.append('action', 'mailsafepro_test_connection');
            formData.append('email', email || 'test@example.com');

            // Add nonce
            if (typeof mailsafeproAdminSettings !== 'undefined' && mailsafeproAdminSettings.nonce) {
                formData.append('_wpnonce', mailsafeproAdminSettings.nonce);
            }

            // Make AJAX request
            fetch(ajaxurl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(function (response) {
                return response.json();
            })
            .then(function (result) {
                testBtn.disabled = false;

                if (result.success) {
                    const data = result.data || {};
                    const message = data.message || strings.success || 'Success';
                    const status = data.status || 'valid';
                    
                    setBadge(message, status === 'invalid' ? 'warn' : 'ok');
                    
                    if (data.data) {
                        testJson.textContent = JSON.stringify(data.data, null, 2);
                    }
                } else {
                    const data = result.data || {};
                    const message = data.message || strings.error || 'Error';
                    
                    setBadge(message, 'err');
                    
                    if (data.data) {
                        testJson.textContent = JSON.stringify(data.data, null, 2);
                    }
                }
            })
            .catch(function (error) {
                testBtn.disabled = false;
                const errorMsg = error && error.message ? error.message : String(error);
                setBadge('Error: ' + errorMsg, 'err');
                testJson.textContent = '';
            });
        });

        // Allow Enter key to trigger test
        testInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                testBtn.click();
            }
        });
    });
})();
