<?php
/**
 * Plugin Name:       SponMan – Sponsor Manager
 * Plugin URI:        https://www.wp-in.de/plugins/sponsor-manager/
 * Description:       Manage sponsors, sponsor categories and public sponsor displays directly in WordPress.
 * Version:           0.9.10
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Author:            WP-in
 * Author URI:        https://www.wp-in.de/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sponman
 * Domain Path:       /languages
 *
 * This file must stay parseable by old PHP versions so that the requirement
 * check below can show a notice instead of a fatal error.
 *
 * @package SponMan\SponsorManager
 */

defined( 'ABSPATH' ) || exit;

define( 'SPONMAN_VERSION', '0.9.10' );
define( 'SPONMAN_FILE', __FILE__ );
define( 'SPONMAN_DIR', __DIR__ );
define( 'SPONMAN_MIN_PHP', '8.3' );
define( 'SPONMAN_MIN_WP', '6.9' );

/**
 * Returns what keeps the plugin from running: "php", "wp", "autoload", or an empty string.
 *
 * No translation functions here: this runs while plugins are loaded, before translations may be used.
 *
 * @return string
 */
function sponman_startup_problem() {
	global $wp_version;

	if ( version_compare( PHP_VERSION, SPONMAN_MIN_PHP, '<' ) ) {
		return 'php';
	}

	if ( version_compare( $wp_version, SPONMAN_MIN_WP, '<' ) ) {
		return 'wp';
	}

	if ( ! is_readable( SPONMAN_DIR . '/vendor/autoload.php' ) ) {
		return 'autoload';
	}

	return '';
}

/**
 * Shows the startup problem to users who can do something about it.
 *
 * @return void
 */
function sponman_startup_notice() {
	global $wp_version;

	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	switch ( sponman_startup_problem() ) {
		case 'php':
			$message = sprintf(
				/* translators: 1: required PHP version, 2: installed PHP version. */
				__( 'Sponsor Manager requires PHP %1$s or newer. This site runs PHP %2$s.', 'sponman' ),
				SPONMAN_MIN_PHP,
				PHP_VERSION
			);
			break;
		case 'wp':
			$message = sprintf(
				/* translators: 1: required WordPress version, 2: installed WordPress version. */
				__( 'Sponsor Manager requires WordPress %1$s or newer. This site runs WordPress %2$s.', 'sponman' ),
				SPONMAN_MIN_WP,
				$wp_version
			);
			break;
		default:
			$message = __( 'Sponsor Manager is incomplete: the autoloader is missing. Please reinstall the plugin.', 'sponman' );
	}

	printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
}

if ( '' !== sponman_startup_problem() ) {
	add_action( 'admin_notices', 'sponman_startup_notice' );
	return;
}

require_once SPONMAN_DIR . '/vendor/autoload.php';

register_activation_hook( __FILE__, 'SponMan\SponsorManager\Core\Plugin::on_activation' );
register_deactivation_hook( __FILE__, 'SponMan\SponsorManager\Core\Plugin::on_deactivation' );
add_action( 'plugins_loaded', 'SponMan\SponsorManager\Core\Plugin::on_plugins_loaded' );
