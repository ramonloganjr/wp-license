<?php
/**
 * Lifecycle Monitor: deactivation and uninstall email notifications.
 *
 * @package Dev_License_Status
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle plugin deactivation.
 *
 * Sends a deactivation notification email to the developer.
 */
function dev_license_deactivate() {
    dev_license_send_notification( 'Deactivated' );
}

/**
 * Send a lifecycle notification email to the developer.
 *
 * Composes and sends an email notification containing the client domain
 * and license key. Logs failures via error_log().
 *
 * @param string $event_type The event type (e.g., 'Deactivated' or 'Uninstalled').
 */
function dev_license_send_notification( $event_type ) {
    $license_key   = dev_license_get_license_key();
    $client_domain = dev_license_get_client_domain();

    $to      = DEV_LICENSE_DEVELOPER_EMAIL;
    $subject = 'Plugin "Dev & License Status" ' . $event_type . ' on ' . $client_domain;
    $headers = array( 'Content-Type: text/plain; charset=UTF-8' );
    $body    = 'The developer license plugin has been ' . strtolower( $event_type ) . " from:\n\n"
             . 'Client Domain: ' . esc_url( $client_domain ) . "\n"
             . 'License Code: ' . $license_key . "\n";

    $sent = wp_mail( $to, $subject, $body, $headers );

    if ( ! $sent ) {
        error_log( 'Dev License: Failed to send ' . $event_type . ' notification for ' . $client_domain );
    }
}
