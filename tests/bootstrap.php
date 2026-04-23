<?php
/**
 * PHPUnit bootstrap file for the Dev & License Status plugin tests.
 *
 * Sets up Brain Monkey and defines WordPress constants needed by the plugin.
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Define ABSPATH so plugin files can be loaded.
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', '/tmp/wordpress/' );
}
