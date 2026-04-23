<?php
/**
 * License Module: generation, storage, and retrieval.
 *
 * @package Dev_License_Status
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Activate the license module.
 *
 * Generates a UUID4 license key and captures the site domain on first activation.
 * If values already exist, they are preserved.
 */
function dev_license_activate() {
    if ( ! get_option( 'dev_license_check_license_code' ) ) {
        update_option( 'dev_license_check_license_code', wp_generate_uuid4() );
    }

    if ( ! get_option( 'dev_license_check_client_domain' ) ) {
        update_option( 'dev_license_check_client_domain', site_url() );
    }
}

/**
 * Get the stored license key.
 *
 * @return string The license key, or empty string if not set.
 */
function dev_license_get_license_key() {
    return get_option( 'dev_license_check_license_code', '' );
}

/**
 * Get the stored client domain.
 *
 * @return string The client domain URL, or empty string if not set.
 */
function dev_license_get_client_domain() {
    return get_option( 'dev_license_check_client_domain', '' );
}
