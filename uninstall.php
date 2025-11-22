<?php
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }
delete_option('mailsafepro_api_base_url');
delete_option('mailsafepro_validate_path');
delete_option('mailsafepro_api_key');
delete_option('mailsafepro_strict_mode');
// Limpieza de alias antiguos si existían
delete_option('mailsafepro_api_token');
