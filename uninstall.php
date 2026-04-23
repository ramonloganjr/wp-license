<?php
/**
 * Uninstall handler for Dev & License Status plugin.
 *
 * This file is executed by WordPress when the plugin is deleted.
 * It sends an uninstall notification email and cleans up stored options.
 *
 * @package Dev_License_Status
 */

// Exit if not called by WordPress uninstall process.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$license_key   = get_option( 'dev_license_check_license_code', '' );
$client_domain = get_option( 'dev_license_check_client_domain', '' );

$to      = 'hello@ramonloganjr.com';
$subject = 'Plugin "Dev & License Status" Uninstalled on ' . $client_domain;
$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
$body    = "The developer license plugin has been uninstalled from:\n\n"
         . 'Client Domain: ' . esc_url( $client_domain ) . "\n"
         . 'License Code: ' . $license_key . "\n";

$sent = wp_mail( $to, $subject, $body, $headers );

if ( ! $sent ) {
    error_log( 'Dev License: Failed to send Uninstalled notification for ' . $client_domain );
}

delete_option( 'dev_license_check_license_code' );
delete_option( 'dev_license_check_client_domain' );
