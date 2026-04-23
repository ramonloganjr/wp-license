<?php
/**
 * Admin Dashboard: menu registration, page rendering, and style enqueue.
 *
 * @package Dev_License_Status
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the top-level admin menu page.
 */
function dev_license_add_admin_menu() {
    add_menu_page(
        __( 'Dev Info', 'dev-license-status' ),
        __( 'Dev Info', 'dev-license-status' ),
        'manage_options',
        'developer-contacts',
        'dev_license_admin_page',
        'dashicons-superhero',
        80
    );
}
add_action( 'admin_menu', 'dev_license_add_admin_menu' );

/**
 * Render the admin dashboard page.
 */
function dev_license_admin_page() {
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__( 'Dev Info', 'dev-license-status' ); ?></h1>
        <div class="dev-license-container">
            <div class="dev-license-brand-header-wrap">
                <img
                    src="<?php echo esc_url( DEV_LICENSE_PLUGIN_URL . 'assets/ramonloganjr-header.png' ); ?>"
                    alt="<?php echo esc_attr__( 'ramonloganjr Brand Header', 'dev-license-status' ); ?>"
                    class="dev-license-brand-header"
                />
            </div>

            <?php echo dev_license_render_cta(); ?>

            <div class="dev-license-card">
                <h3><?php echo esc_html__( 'Client Information', 'dev-license-status' ); ?></h3>
                <p>
                    <strong><?php echo esc_html__( 'Domain:', 'dev-license-status' ); ?></strong>
                    <?php echo esc_html( dev_license_get_client_domain() ); ?>
                </p>
                <p>
                    <strong><?php echo esc_html__( 'License Key:', 'dev-license-status' ); ?></strong>
                    <code><?php echo esc_html( dev_license_get_license_key() ); ?></code>
                </p>
            </div>

            <p class="dev-license-uninstall-warning">
                <?php echo esc_html__( 'Uninstalling this plugin will notify the developer and remove all license data.', 'dev-license-status' ); ?>
            </p>
        </div>
    </div>
    <?php
}

/**
 * Enqueue admin styles only on the plugin's admin page.
 *
 * @param string $hook The current admin page hook suffix.
 */
function dev_license_enqueue_admin_styles( $hook ) {
    if ( 'toplevel_page_developer-contacts' !== $hook ) {
        return;
    }

    wp_enqueue_style(
        'dev-license-google-roboto',
        'https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'dev-license-admin-style',
        DEV_LICENSE_PLUGIN_URL . 'assets/admin-style.css',
        array(),
        DEV_LICENSE_VERSION
    );
}
add_action( 'admin_enqueue_scripts', 'dev_license_enqueue_admin_styles' );
