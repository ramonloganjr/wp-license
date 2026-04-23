<?php
/**
 * Shortcode Renderer: [developer_contacts] frontend output.
 *
 * @package Dev_License_Status
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render the [developer_contacts] shortcode output.
 *
 * Returns a complete HTML block with brand header, developer contact CTA,
 * issued license details, and uninstall warning for frontend display.
 *
 * @return string The shortcode HTML output.
 */
function dev_license_shortcode_render() {
    $html  = '<div class="developer-contacts">';

    // Brand header image linked to developer website.
    $html .= '<div class="dev-license-brand-header-wrap">';
    $html .= '<a href="' . esc_url( 'https://ramonloganjr.com' ) . '" target="_blank" rel="noopener noreferrer">';
    $html .= '<img src="' . esc_url( DEV_LICENSE_PLUGIN_URL . 'assets/ramonloganjr-header.png' ) . '"';
    $html .= ' alt="' . esc_attr__( 'ramonloganjr Brand Header', 'dev-license-status' ) . '"';
    $html .= ' class="dev-license-brand-header" />';
    $html .= '</a>';
    $html .= '</div>';

    // Developer Contact section via CTA module.
    $html .= dev_license_render_cta();

    // Issued License Details section.
    $html .= '<div class="dev-license-card">';
    $html .= '<h3>' . esc_html__( 'Issued License Details', 'dev-license-status' ) . '</h3>';
    $html .= '<p>';
    $html .= '<strong>' . esc_html__( 'Domain:', 'dev-license-status' ) . '</strong> ';
    $html .= esc_html( dev_license_get_client_domain() );
    $html .= '</p>';
    $html .= '<p>';
    $html .= '<strong>' . esc_html__( 'License Key:', 'dev-license-status' ) . '</strong> ';
    $html .= '<code>' . esc_html( dev_license_get_license_key() ) . '</code>';
    $html .= '</p>';
    $html .= '</div>';

    // Uninstall warning.
    $html .= '<p class="dev-license-uninstall-warning">';
    $html .= esc_html__( 'Warning: Uninstalling this plugin will notify the developer and remove all license data.', 'dev-license-status' );
    $html .= '</p>';

    $html .= '</div>'; // .developer-contacts

    return $html;
}
add_shortcode( 'developer_contacts', 'dev_license_shortcode_render' );

/**
 * Enqueue frontend styles for the shortcode output.
 */
function dev_license_enqueue_frontend_styles() {
    wp_enqueue_style(
        'dev-license-frontend-style',
        DEV_LICENSE_PLUGIN_URL . 'assets/style.css',
        array(),
        DEV_LICENSE_VERSION
    );
}
add_action( 'wp_enqueue_scripts', 'dev_license_enqueue_frontend_styles' );
