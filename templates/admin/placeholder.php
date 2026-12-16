<?php
/**
 * Placeholder for an area that is not built yet.
 *
 * @package SponMan\SponsorManager
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.
?>
<div class="sponman-card sponman-card--empty">
	<span class="dashicons dashicons-hammer" aria-hidden="true"></span>
	<h2><?php esc_html_e( 'Coming soon', 'sponman' ); ?></h2>
	<p><?php esc_html_e( 'This area will be available in one of the next versions.', 'sponman' ); ?></p>
</div>
