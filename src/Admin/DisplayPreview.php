<?php
/**
 * Live preview of a display.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin;

use SponMan\SponsorManager\Frontend\DisplayService;
use SponMan\SponsorManager\Frontend\SponsorDisplay;

/**
 * Renders the preview on the display form, on page load and via AJAX while the form is edited.
 */
final class DisplayPreview {

	public const ACTION     = 'sponman_display_preview';
	public const FIELD      = 'sponman_display';
	public const CAPABILITY = 'sponman_publish_sponsors';

	/**
	 * Constructor.
	 *
	 * @param DisplayService $service Display service.
	 * @param SponsorDisplay $display Display renderer.
	 */
	public function __construct( private DisplayService $service, private SponsorDisplay $display ) {}

	/**
	 * Registers the AJAX action for logged-in users.
	 */
	public function register(): void {
		add_action( 'wp_ajax_' . self::ACTION, [ $this, 'handle' ] );
	}

	/**
	 * Hook: wp_ajax_sponman_display_preview.
	 */
	public function handle(): void {
		check_ajax_referer( self::ACTION, 'preview_nonce' );

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is validated in DisplaySettings::sanitize().
		$raw      = isset( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : [];
		$settings = is_array( $raw ) && isset( $raw['settings'] ) && is_array( $raw['settings'] ) ? $raw['settings'] : [];

		wp_send_json_success( [ 'html' => $this->html( $settings ) ] );
	}

	/**
	 * The preview HTML for the settings part of the form.
	 *
	 * @param array<array-key, mixed> $form_settings Unslashed settings from the form.
	 */
	public function html( array $form_settings ): string {
		$html = $this->display->render( $this->service->settings_from_form( $form_settings ), false, false );

		if ( '' === $html ) {
			return '<p class="sponman-preview__empty">' . esc_html__( 'No published sponsors match these settings.', 'sponman' ) . '</p>';
		}

		return $html;
	}
}
