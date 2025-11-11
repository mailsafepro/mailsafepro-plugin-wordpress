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
define('MEV_VERSION', '1.0.0');
define('MEV_PLUGIN_FILE', __FILE__);
define('MEV_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MEV_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Migración token -> api_key (se ejecuta una vez)
add_action('plugins_loaded', function () {
    $old = get_option('mev_api_token', '');
    $new = get_option('mev_api_key', '');
    if (!$new && $old) {
        update_option('mev_api_key', $old);
        delete_option('mev_api_token');
    }
});


// Includes
require_once MEV_PLUGIN_PATH . 'includes/i18n.php';
require_once MEV_PLUGIN_PATH . 'includes/admin-settings.php';
require_once MEV_PLUGIN_PATH . 'includes/rest-proxy.php';
require_once MEV_PLUGIN_PATH . 'includes/integration-contactform7.php';
require_once MEV_PLUGIN_PATH . 'includes/integration-gravityforms.php';


// Enqueue frontend (sin exponer la API Key)
function mev_enqueue_frontend_assets() {
    if (is_admin()) {
        return;
    }

    wp_enqueue_style(
        'mev-frontend',
        MEV_PLUGIN_URL . 'assets/css/mev-frontend.css',
        [],
        MEV_VERSION
    );

    wp_enqueue_script(
        'mev-frontend-advanced',
        MEV_PLUGIN_URL . 'assets/js/mev-frontend-advanced.js',
        ['jquery'],
        '999.0.0',
        true
    );

    // Datos públicos: URL endpoint, nonce y textos; NO incluir apiKey
    wp_localize_script('mev-frontend-advanced', 'mevApiSettings', [
        'validateUrl' => esc_url_raw(rest_url('mev/v1/validate')),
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
add_action('wp_enqueue_scripts', 'mev_enqueue_frontend_assets');

// Enqueue admin CSS solo en pantalla de ajustes
function mev_enqueue_admin_assets($hook) {
    // Solo cargar en la página de settings del plugin
    if ($hook !== 'settings_page_mev-settings') {
        return;
    }
    
    wp_enqueue_style(
        'mev-admin',
        MEV_PLUGIN_URL . 'assets/css/mev-admin.css',
        [],
        MEV_VERSION
    );
    
    wp_enqueue_script(
        'mev-admin',
        MEV_PLUGIN_URL . 'assets/js/mev-admin.js',
        ['jquery'],
        MEV_VERSION,
        true
    );
    
    wp_localize_script('mev-admin', 'mevAdminSettings', [
        'validateUrl' => esc_url_raw(rest_url('mev/v1/validate')),
        'nonce' => wp_create_nonce('wp_rest'),
    ]);
}
add_action('admin_enqueue_scripts', 'mev_enqueue_admin_assets');

// Cargar traducciones
add_action('plugins_loaded', 'mev_load_textdomain');
