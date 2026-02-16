<?php
/**
 * MailSafePro Uninstall
 *
 * Removes all plugin data when uninstalled.
 *
 * @package MailSafePro
 * @since 1.0.0
 */

// Exit if not called by WordPress
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete plugin options
$mailsafepro_options = array(
    'mailsafepro_api_base_url',
    'mailsafepro_validation_path',
    'mailsafepro_validate_path',
    'mailsafepro_api_key',
    'mailsafepro_api_token',
    'mailsafepro_strict_mode',
    'mailsafepro_cache_ttl',
    'mailsafepro_timeout',
);

foreach ($mailsafepro_options as $mailsafepro_option) {
    delete_option($mailsafepro_option);
}

// Clear all transients using WordPress API where possible
// For pattern-based cleanup, direct queries are necessary and acceptable during uninstall
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
global $wpdb;

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like('_transient_mailsafepro_') . '%'
    )
);

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like('_transient_timeout_mailsafepro_') . '%'
    )
);

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like('_transient_mailsafepro_rl_') . '%'
    )
);

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
        $wpdb->esc_like('_transient_timeout_mailsafepro_rl_') . '%'
    )
);
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery
// phpcs:enable WordPress.DB.DirectDatabaseQuery.NoCaching
