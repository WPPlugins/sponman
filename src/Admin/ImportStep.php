<?php
/**
 * Import step.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin;

use SponMan\SponsorManager\Admin\Pages\TransferPage;
use SponMan\SponsorManager\Transfer\SponsorImporter;

/**
 * AJAX endpoint that processes the next rows of a large import file.
 *
 * It continues the run of the current user. It can start a check, which saves nothing, but never
 * an import: that is only started by the form on the import page with its own nonce.
 *
 * @phpstan-import-type Progress from SponsorImporter
 */
final class ImportStep {

	public const ACTION      = 'sponman_import_step';
	public const NONCE_FIELD = 'step_nonce';

	/**
	 * Rows per request: small enough for slow servers, large enough to finish quickly.
	 */
	public const ROWS = 100;

	/**
	 * Constructor.
	 *
	 * @param SponsorImporter $importer Importer.
	 */
	public function __construct( private SponsorImporter $importer ) {}

	/**
	 * Registers the AJAX action for logged-in users.
	 */
	public function register(): void {
		add_action( 'wp_ajax_' . self::ACTION, [ $this, 'handle' ] );
	}

	/**
	 * Hook: wp_ajax_sponman_import_step.
	 */
	public function handle(): void {
		check_ajax_referer( self::ACTION, self::NONCE_FIELD );

		if ( ! current_user_can( TransferPage::CAP_IMPORT ) ) {
			wp_send_json_error( null, 403 );
		}

		$expected = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;
		$progress = $this->step( get_current_user_id(), $expected, current_user_can( TransferPage::CAP_PUBLISH ) );

		if ( null === $progress ) {
			wp_send_json_error( [ 'code' => 'expired' ], 409 );
		}

		wp_send_json_success( $progress );
	}

	/**
	 * Processes the next rows.
	 *
	 * @param int  $user_id     Importing user.
	 * @param int  $expected    Row the browser expects to continue at. A different position means a
	 *                          repeated or late request; then nothing is processed.
	 * @param bool $can_publish Whether the user may publish sponsors.
	 *
	 * @return Progress|null Null if the staged file is gone.
	 */
	public function step( int $user_id, int $expected, bool $can_publish ): ?array {
		$progress = $this->importer->progress( $user_id );

		if ( null === $progress ) {
			if ( ! $this->importer->begin( $user_id, false ) ) {
				return null;
			}
			$progress = $this->importer->progress( $user_id );
		}

		if ( null === $progress || $progress['done'] || $expected !== $progress['offset'] ) {
			return $progress;
		}

		return $this->importer->advance( $user_id, $can_publish, self::ROWS );
	}
}
