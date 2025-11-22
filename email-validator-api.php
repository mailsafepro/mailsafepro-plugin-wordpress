<?php
/*
Plugin Name: MailSafePro
Description: Valida emails en tiempo real usando tu API profesional sin exponer secretos al navegador.
Version: 1.0.0
Requires at least: 5.8
Requires PHP: 7.4
Author: Pablo Agudo
License: GPLv2 or later
Text Domain: mailsafepro
Domain Path: /languages
*/


defined('ABSPATH') || exit;


// Constantes
define('MAILSAFEPRO_VERSION', '1.0.0');
define('MAILSAFEPRO_PLUGIN_FILE', __FILE__);
define('MAILSAFEPRO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MAILSAFEPRO_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Migración token -> api_key (se ejecuta una vez)
add_action('plugins_loaded', function () {
    $old = get_option('mailsafepro_api_token', '');
    $new = get_option('mailsafepro_api_key', '');
    if (!$new && $old) {
        update_option('mailsafepro_api_key', $old);
        delete_option('mailsafepro_api_token');
    }
});


// Includes
require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/i18n.php';
require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/admin-settings.php';
require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/rest-proxy.php';
require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/integration-contactform7.php';
require_once MAILSAFEPRO_PLUGIN_PATH . 'includes/integration-gravityforms.php';


// Enqueue frontend (sin exponer la API Key)
function mailsafepro_enqueue_frontend_assets() {
    if (is_admin()) {
        return;
    }

    wp_enqueue_style(
        'mailsafepro-frontend',
        MAILSAFEPRO_PLUGIN_URL . 'assets/css/mev-frontend.css',
        [],
        MAILSAFEPRO_VERSION
    );

    wp_enqueue_script(
        'mailsafepro-frontend-advanced',
        MAILSAFEPRO_PLUGIN_URL . 'assets/js/mev-frontend-advanced.js',
        ['jquery'],
        '999.0.0',
        true
    );

    // Datos públicos: URL endpoint, nonce y textos; NO incluir apiKey
    wp_localize_script('mailsafepro-frontend-advanced', 'mailsafeproApiSettings', [
        'validateUrl' => esc_url_raw(rest_url('mailsafepro/v1/validate')),
        'nonce'      => wp_create_nonce('wp_rest'),
        'i18n'       => [
            'validating'    => __('Validando...', 'mailsafepro'),
            'invalidFormat' => __('Formato de email inválido', 'mailsafepro'),
            'valid'         => __('Email válido', 'mailsafepro'),
            'invalid'       => __('Email no válido', 'mailsafepro'),
            'error'         => __('No se pudo validar ahora. Inténtalo más tarde.', 'mailsafepro'),
            'tooMany'       => __('Demasiadas solicitudes, espera unos segundos.', 'mailsafepro'),
        ],
    ]);
}
add_action('wp_enqueue_scripts', 'mailsafepro_enqueue_frontend_assets');

// Enqueue admin CSS solo en pantalla de ajustes
function mailsafepro_enqueue_admin_assets($hook) {
    // Solo cargar en la página de settings del plugin
    if ($hook !== 'settings_page_mailsafepro-settings') {
        return;
    }
    
    wp_enqueue_style(
        'mailsafepro-admin',
        MAILSAFEPRO_PLUGIN_URL . 'assets/css/mev-admin.css',
        [],
        MAILSAFEPRO_VERSION
    );
    
    wp_enqueue_script(
        'mailsafepro-admin',
        MAILSAFEPRO_PLUGIN_URL . 'assets/js/mev-admin.js',
        ['jquery'],
        MAILSAFEPRO_VERSION,
        true
    );
    
    wp_localize_script('mailsafepro-admin', 'mailsafeproAdminSettings', [
        'validateUrl' => esc_url_raw(rest_url('mailsafepro/v1/validate')),
        'nonce' => wp_create_nonce('wp_rest'),
    ]);
}
add_action('admin_enqueue_scripts', 'mailsafepro_enqueue_admin_assets');

// Cargar traducciones
add_action('plugins_loaded', 'mailsafepro_load_textdomain');
