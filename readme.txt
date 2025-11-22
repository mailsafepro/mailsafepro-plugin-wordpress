=== MailSafePro ===
Contributors: Pablo Agudo Moreno
Tags: email, validation, api, forms, security
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Real‑time email validation for WordPress via a secure REST proxy. No API keys in the browser. CF7 & Gravity Forms support.

== Description ==

MailSafePro connects your WordPress site to your professional email validation API and checks email addresses in real time, without exposing secrets in the browser thanks to a site‑local REST proxy. 

Protect your forms against:
* Disposable/temporary emails with clear rejection messages. 
* Domain typos (e.g., gmai.com → gmail.com), with suggestions if your API provides them. 
* Role addresses (admin@, support@, noreply@) according to your API’s rules. 
* Breach checks and SMTP verification when enabled by your API plan. 

Features:
* Live validation while users type (AJAX to your site’s local proxy). 
* Turnkey integrations for Contact Form 7 and Gravity Forms; works with any standard input type="email". 
* Email-level caching and basic abuse controls at the local endpoint for latency and stability. 
* Graceful degradation: submissions are never blocked by network failures—only when your API returns invalid. 

Privacy:
* The API Key is stored on the server and never exposed in HTML or to the browser. 
* Responses can be cached for up to 30 minutes to reduce upstream calls and improve UX. 

== Installation ==

1. Upload the ZIP via Plugins → Add New → Upload Plugin. 
2. Activate the plugin. 
3. Go to Settings → MailSafePro. 
4. Configure:
   * API Base URL (e.g., https://api.yourdomain.com)
   * Validation Path (e.g., /validate/email)
   * API Key (your server-side key)
5. Click “Test connection” to verify (valid / invalid / timeout). 
6. Validation options:
   * Option A (CF7/GF): use your existing forms; validation runs on submit.
   * Option B (HTML): add data-mailsafepro="1" to your email input or wrap it with .mailsafepro-email-validator for live validation. 

== Frequently Asked Questions ==

= Do I need my own API? =
Yes. This plugin connects to your validation API and acts as a secure proxy from your WordPress site. 

= Is the API key exposed to the browser? =
No. The key is sent only server‑to‑server via the local proxy; the frontend never sees it. 

= What happens if the API times out or is down? =
The plugin degrades gracefully: it shows an informational message and allows submission; only explicit “invalid” from your API blocks. 

= Will it slow down my site? =
No. The local endpoint includes email-level caching and lightweight rate limiting; requests are asynchronous. 

= How do I enable live validation without CF7/GF? =
Wrap your email input in a .mailsafepro-email-validator container or add data-mailsafepro="1"; the script will call the local proxy. 

= GDPR friendly? =
Yes. The plugin does not store emails, and the API Key is never exposed to clients; confirm your API’s data handling for compliance. 

== Screenshots ==

1. Settings page with API configuration and test showing Reserved domain error with full JSON response
2. Successful email validation showing "Email válido" message with Network request timing (417ms)
3. Real-time email validation detecting typo in domain (gmai.com) with suggestion to use gmail.com
4. Live validation detecting temporary email address (mailinator.com) with Network panel showing API request
5. Contact Form 7 blocking disposable email (guerrillamail.com) with custom error message

== Changelog ==
= 1.0.0 =
* Initial release with secure REST proxy, caching, rate limiting, live validation, and CF7/GF support. 

== Upgrade Notice ==
= 1.0.0 =
First stable release. 
