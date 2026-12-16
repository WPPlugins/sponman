<?php
/**
 * Template renderer.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin;

use LogicException;
use SponMan\SponsorManager\Settings\Settings;

/**
 * Renders PHP templates from a template directory.
 *
 * Templates receive their values in `$data` and must escape everything they output.
 */
final class View {

	/**
	 * Constructor.
	 *
	 * @param string        $directory Absolute path of the template directory, without trailing slash.
	 * @param Settings|null $settings  Plugin settings; with them the page header names the organization.
	 */
	public function __construct( private string $directory, private ?Settings $settings = null ) {}

	/**
	 * Outputs a template.
	 *
	 * @param string               $template Template name relative to the directory, without ".php".
	 * @param array<string, mixed> $data     Values for the template.
	 *
	 * @throws LogicException If the template name is invalid or the file is missing.
	 */
	public function render( string $template, array $data = [] ): void {
		if ( 1 !== preg_match( '~^[a-z0-9\-]+(/[a-z0-9\-]+)*$~', $template ) ) {
			throw new LogicException( 'Invalid template name.' );
		}

		$file = $this->directory . '/' . $template . '.php';

		if ( ! is_readable( $file ) ) {
			throw new LogicException( sprintf( 'Template "%s" not found.', $template ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $data is read by the template.
		( static function ( string $file, array $data ): void {
			require $file;
		} )( $file, $data );
	}

	/**
	 * Outputs a complete admin page: wrapper, product header, heading and the template.
	 *
	 * @param string                                 $title    Translated page heading.
	 * @param string                                 $template Template name.
	 * @param array<string, mixed>                   $data     Values for the template.
	 * @param array{url: string, label: string}|null $action   Optional button next to the heading, e.g. "Add new".
	 */
	public function page( string $title, string $template, array $data = [], ?array $action = null ): void {
		echo '<div class="wrap sponman-wrap">';
		echo '<div class="sponman-header">';
		echo '<span class="sponman-header__product">Sponsor Manager</span>';
		$this->organization();
		$free = SPONMAN_VERSION;

		/**
		 * Filters the version shown in the header of the plugin pages, the version of the free plugin by default. An extension may show its own.
		 *
		 * @param string $label Text shown in the header.
		 */
		$label = apply_filters( 'sponman_header_version', $free );
		$label = is_string( $label ) && '' !== $label ? $label : $free;

		printf( '<span class="sponman-header__version" title="%s">%s</span>', esc_attr( 'Sponsor Manager ' . $free ), esc_html( $label ) );
		echo '</div>';
		echo '<h1 class="wp-heading-inline">' . esc_html( $title ) . '</h1>';
		if ( null !== $action ) {
			printf( ' <a class="page-title-action" href="%s">%s</a>', esc_url( $action['url'] ), esc_html( $action['label'] ) );
		}
		echo '<hr class="wp-header-end">';

		$this->render( $template, $data );

		echo '</div>';
	}

	/**
	 * Outputs logo and name of the organization for the page header, if they are set.
	 */
	private function organization(): void {
		if ( null === $this->settings ) {
			return;
		}

		$settings = $this->settings->all();
		$name     = $settings['organization_name'];
		$logo     = $settings['organization_logo_id'] > 0
			? wp_get_attachment_image( $settings['organization_logo_id'], 'thumbnail', false, [ 'alt' => '' ] )
			: '';

		if ( '' === $name && '' === $logo ) {
			return;
		}

		echo '<span class="sponman-header__organization">' . wp_kses_post( $logo ) . esc_html( $name ) . '</span>';
	}
}
