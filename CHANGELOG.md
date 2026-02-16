# Changelog

All notable changes to MailSafePro WordPress plugin will be documented in this file.

## [1.1.0] - 2026-01-03

### Added
- WooCommerce integration for checkout and registration email validation
- Configurable cache duration setting (1-1440 minutes)
- Configurable API timeout setting (5-60 seconds)
- Integration status display in settings page
- Plugin action links for quick settings access
- Plugin row meta links for documentation
- Security index.php files in all directories
- Comprehensive PHPDoc documentation
- WordPress hooks for extensibility:
  - `mailsafepro_rate_limit` - Filter rate limit threshold
  - `mailsafepro_validation_response` - Filter API response
  - `mailsafepro_cf7_skip_validation` - Skip CF7 validation
  - `mailsafepro_gf_skip_validation` - Skip GF validation
  - `mailsafepro_wc_skip_validation` - Skip WooCommerce validation
  - Action hooks for connection errors and validation failures

### Changed
- Improved admin UI with better accessibility (ARIA labels, descriptions)
- Improved error handling and user-friendly messages
- Refactored code for WordPress coding standards compliance
- Updated JavaScript to use modern patterns
- Enhanced CSS with high contrast and reduced motion support
- Better rate limiting with Cloudflare and proxy support

### Fixed
- Fixed corrupted code in admin-settings.php (duplicate PHP tags)
- Fixed option name inconsistency (validate_path → validation_path)
- Fixed inline script issue flagged by WordPress.org review
- Added proper nonce verification in all AJAX handlers
- Fixed missing `mailsafepro_load_textdomain` function

### Security
- Added index.php files to prevent directory listing
- Improved input sanitization throughout
- Enhanced CSRF protection
- Better origin verification for REST API

## [1.0.0] - 2025-11-20

### Added
- Initial release
- Secure REST proxy for email validation
- Contact Form 7 integration
- Gravity Forms integration
- Live validation for custom forms
- Email-level caching (30 minutes)
- Rate limiting (20 requests per 30 seconds)
- Strict mode for high-security requirements
- Graceful degradation on API failures
