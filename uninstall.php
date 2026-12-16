<?php
/**
 * Runs when the plugin is deleted in WordPress.
 *
 * Data is kept by default. It is only removed on sites where the setting
 * "delete data on uninstall" was switched on beforehand.
 *
 * @package SponMan\SponsorManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( version_compare( PHP_VERSION, '8.3', '<' ) || ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	return;
}

require_once __DIR__ . '/vendor/autoload.php';

global $wpdb;

( new SponMan\SponsorManager\Core\Uninstaller( $wpdb ) )->run();
