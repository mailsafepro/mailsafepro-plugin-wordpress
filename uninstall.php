<?php
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }
delete_option('mev_api_base_url');
delete_option('mev_validate_path');
delete_option('mev_api_key');
delete_option('mev_strict_mode');
// Limpieza de alias antiguos si existían
delete_option('mev_api_token');
