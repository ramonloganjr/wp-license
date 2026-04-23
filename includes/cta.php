<?php
/**
 * CTA Module: developer contact rendering.
 *
 * @package Dev_License_Status
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Render the developer contact call-to-action HTML block.
 *
 * Returns a complete CTA section with website, email, and phone links,
 * each with a distinct dashicon for visual differentiation.
 *
 * @return string The CTA HTML block.
 */
function dev_license_render_cta() {
    $html  = '<div class="dev-license-cta">';
    $html .= '<h3>' . esc_html__( 'Developer Contact', 'dev-license-status' ) . '</h3>';
    $html .= '<div class="dev-license-cta-items">';

    // Website link.
    $html .= '<a href="' . esc_url( 'https://ramonloganjr.com' ) . '" target="_blank" rel="noopener noreferrer">';
    $html .= '<span class="dashicons dashicons-admin-site-alt3"></span> ';
    $html .= esc_html__( 'ramonloganjr.com', 'dev-license-status' );
    $html .= '</a>';

    // Email link.
    $html .= '<a href="' . esc_url( 'mailto:hello@ramonloganjr.com' ) . '">';
    $html .= '<span class="dashicons dashicons-email-alt"></span> ';
    $html .= esc_html__( 'hello@ramonloganjr.com', 'dev-license-status' );
    $html .= '</a>';

    // Phone link.
    $html .= '<a href="' . esc_url( 'tel:+971547230158' ) . '">';
    $html .= '<span class="dashicons dashicons-phone"></span> ';
    $html .= esc_html__( '+971 54 723 0158', 'dev-license-status' );
    $html .= '</a>';

    $html .= '</div>'; // .dev-license-cta-items
    $html .= '</div>'; // .dev-license-cta

    return $html;
}
