<?php
/**
 * Plugin Name: Dev & License Status
 * Description: This plugin implements license verification and developer attribution through secure authentication mechanisms and metadata embedding.
 * Version: 3.0.0
 * Author: Ramon Logan Jr | https://ramonloganjr.com | hello@ramonloganjr.com
 * Text Domain: dev-license-status
 * Domain Path: /languages
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin constants.
 */
define( 'DEV_LICENSE_VERSION', '3.0.0' );
define( 'DEV_LICENSE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEV_LICENSE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'DEV_LICENSE_DEVELOPER_EMAIL', 'hello@ramonloganjr.com' );
define( 'DEV_LICENSE_TEXT_DOMAIN', 'dev-license-status' );

/**
 * Load module files.
 */
require_once DEV_LICENSE_PLUGIN_DIR . 'includes/license.php';
require_once DEV_LICENSE_PLUGIN_DIR . 'includes/cta.php';
require_once DEV_LICENSE_PLUGIN_DIR . 'includes/lifecycle.php';
require_once DEV_LICENSE_PLUGIN_DIR . 'includes/admin.php';
require_once DEV_LICENSE_PLUGIN_DIR . 'includes/shortcode.php';

/**
 * Register lifecycle hooks.
 */
register_activation_hook( __FILE__, 'dev_license_activate' );
register_deactivation_hook( __FILE__, 'dev_license_deactivate' );

/**
 * Load the plugin text domain for translation.
 */
function dev_license_load_textdomain() {
    load_plugin_textdomain( 'dev-license-status', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'dev_license_load_textdomain' );
