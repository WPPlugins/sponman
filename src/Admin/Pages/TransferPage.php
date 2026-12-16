<?php
/**
 * Import / export page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\ImportStep;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Transfer\Csv;
use SponMan\SponsorManager\Transfer\SponsorExporter;
use SponMan\SponsorManager\Transfer\SponsorFields;
use SponMan\SponsorManager\Transfer\SponsorImporter;

/**
 * CSV export of all sponsors and CSV import in three steps: upload, assign columns, check and import.
 * Files with more than SponsorImporter::SYNC_LIMIT rows are checked and imported step by step.
 *
 * Exporting needs sponman_export_data, importing sponman_import_data. Every step checks its own
 * nonce and the capability again, because each one can be requested on its own.
 */
final class TransferPage implements AdminPage {

	public const SLUG = 'sponman-transfer';

	public const CAP_EXPORT = 'sponman_export_data';
	public const CAP_IMPORT = 'sponman_import_data';

	public const ACTION_FIELD = 'sponman_transfer';
	public const NONCE        = 'sponman_transfer_';
	public const FILE_FIELD   = 'sponman_file';

	public const CAP_PUBLISH = 'sponman_publish_sponsors';

	/**
	 * Capability for creating categories and projects, as on their own pages.
	 */
	public const CAP_CREATE = 'sponman_edit_sponsors';

	/**
	 * Constructor.
	 *
	 * @param View            $view     Template renderer.
	 * @param SponsorExporter $exporter Exporter.
	 * @param SponsorImporter $importer Importer.
	 */
	public function __construct( private View $view, private SponsorExporter $exporter, private SponsorImporter $importer ) {}

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return self::SLUG;
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Import / Export', 'sponman' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		// The page serves both: whoever may only import sees it without the export.
		return ! current_user_can( self::CAP_EXPORT ) && current_user_can( self::CAP_IMPORT ) ? self::CAP_IMPORT : self::CAP_EXPORT;
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return 700;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only selects the action; the nonce is checked right below.
		$action = isset( $_POST[ self::ACTION_FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::ACTION_FIELD ] ) ) : '';

		if ( '' === $action ) {
			return;
		}

		if ( ! in_array( $action, [ 'export', 'upload', 'plan', 'import', 'cancel', 'report' ], true ) ) {
			$this->redirect();
		}

		check_admin_referer( self::NONCE . $action );

		if ( 'export' === $action ) {
			$this->require_cap( self::CAP_EXPORT );
			$this->export();
		}

		$this->require_cap( self::CAP_IMPORT );
		$user_id = get_current_user_id();

		if ( 'report' === $action ) {
			$this->download_report( $user_id );
		}

		switch ( $action ) {
			case 'upload':
				$error = $this->upload( $user_id );
				$this->redirect( '' === $error ? [ 'step' => 'map' ] : [ 'sponman_notice' => $error ] );
				// The redirect ends the request.

			case 'plan':
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each entry is checked against the list of fields in SponsorImporter::plan().
				$mapping = isset( $_POST['sponman_mapping'] ) ? wp_unslash( $_POST['sponman_mapping'] ) : [];
				$mode    = isset( $_POST['sponman_mode'] ) ? sanitize_key( wp_unslash( $_POST['sponman_mode'] ) ) : '';
				$error   = $this->importer->plan( $user_id, is_array( $mapping ) ? array_map( static fn( $field ): string => is_string( $field ) ? sanitize_key( $field ) : '', $mapping ) : [], $mode, isset( $_POST['sponman_create_missing'] ) && current_user_can( self::CAP_CREATE ) );

				if ( 'missing' === $error ) {
					$this->redirect( [ 'sponman_notice' => 'expired' ] );
				}

				$this->redirect(
					'' === $error ? [ 'step' => 'check' ] : [
						'step'           => 'map',
						'sponman_notice' => $error,
					]
				);
				// The redirect ends the request.

			case 'import':
				$staged = $this->importer->staged( $user_id );

				if ( null === $staged ) {
					$this->redirect( [ 'sponman_notice' => 'expired' ] );
				}

				// Large files are imported step by step by the browser; this request only starts the run.
				if ( $staged['total'] > SponsorImporter::SYNC_LIMIT ) {
					$this->importer->begin( $user_id, true );
					$this->redirect( [ 'step' => 'run' ] );
				}

				$this->importer->process( $user_id, true, current_user_can( self::CAP_PUBLISH ) );
				$this->redirect( [ 'step' => 'done' ] );
				// The redirect ends the request.

			default:
				$this->importer->discard( $user_id );
				$this->redirect();
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects the view.
		$step       = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '';
		$can_import = current_user_can( self::CAP_IMPORT );
		$user_id    = get_current_user_id();
		$notice     = $this->notice();

		if ( $can_import && in_array( $step, [ 'map', 'check', 'run' ], true ) ) {
			$staged   = $this->importer->staged( $user_id );
			$progress = $this->importer->progress( $user_id );

			// An import that was started is continued, whatever step the address names.
			if ( null !== $staged && null !== $progress && $progress['persist'] && ! $progress['done'] ) {
				$this->render_progress( true, $progress['offset'], $progress['total'] );
				return;
			}

			if ( 'run' === $step ) {
				// Without a running import this address shows the result of the last one.
				$step = 'done';
			} elseif ( null === $staged ) {
				$notice = $this->notices()['expired'];
			} elseif ( 'map' === $step ) {
				$this->view->page(
					__( 'Import sponsors: assign columns', 'sponman' ),
					'admin/import-map',
					[
						'file'           => $staged['file'],
						'header'         => $staged['header'],
						'samples'        => $staged['samples'],
						'rows'           => $staged['total'],
						'mapping'        => $staged['mapping'],
						'mode'           => $staged['mode'],
						'can_create'     => current_user_can( self::CAP_CREATE ),
						'create_missing' => $staged['create_missing'],
						'fields'         => SponsorFields::all(),
						'notice'         => $notice,
						'action_field'   => self::ACTION_FIELD,
						'nonce_plan'     => self::NONCE . 'plan',
						'nonce_cancel'   => self::NONCE . 'cancel',
					]
				);
				return;
			} else {
				$report = $staged['total'] > SponsorImporter::SYNC_LIMIT
					? $this->importer->check_report( $user_id )
					: $this->importer->process( $user_id, false, current_user_can( self::CAP_PUBLISH ) );

				if ( null === $report ) {
					$this->render_progress( false, null !== $progress && ! $progress['persist'] ? $progress['offset'] : 0, $staged['total'] );
					return;
				}

				$this->view->page(
					__( 'Import sponsors: check', 'sponman' ),
					'admin/import-report',
					[
						'done'         => false,
						'report'       => $report,
						'mode'         => $staged['mode'],
						'back_url'     => $this->url( [ 'step' => 'map' ] ),
						'start_url'    => $this->url(),
						'sponsors_url' => add_query_arg( [ 'page' => SponsorsPage::SLUG ], admin_url( 'admin.php' ) ),
						'action_field' => self::ACTION_FIELD,
						'nonce_import' => self::NONCE . 'import',
						'nonce_cancel' => self::NONCE . 'cancel',
						'nonce_report' => self::NONCE . 'report',
					]
				);
				return;
			}
		}

		if ( $can_import && 'done' === $step ) {
			$report = $this->importer->last_report( $user_id );

			if ( null !== $report ) {
				$this->view->page(
					__( 'Import sponsors: result', 'sponman' ),
					'admin/import-report',
					[
						'done'         => true,
						'report'       => $report,
						'mode'         => '',
						'back_url'     => '',
						'start_url'    => $this->url(),
						'sponsors_url' => add_query_arg( [ 'page' => SponsorsPage::SLUG ], admin_url( 'admin.php' ) ),
						'action_field' => self::ACTION_FIELD,
						'nonce_import' => '',
						'nonce_cancel' => '',
						'nonce_report' => self::NONCE . 'report',
					]
				);
				return;
			}
		}

		$this->view->page(
			$this->title(),
			'admin/transfer',
			[
				'can_import'   => $can_import,
				'can_export'   => current_user_can( self::CAP_EXPORT ),
				'filters'      => current_user_can( self::CAP_EXPORT ) ? $this->exporter->filter_options() : [
					'statuses'   => [],
					'categories' => [],
					'projects'   => [],
				],
				'notice'       => $notice,
				'action_field' => self::ACTION_FIELD,
				'file_field'   => self::FILE_FIELD,
				'nonce_export' => self::NONCE . 'export',
				'nonce_upload' => self::NONCE . 'upload',
				'max_rows'     => Csv::MAX_ROWS,
				'max_size'     => size_format( min( Csv::MAX_BYTES, wp_max_upload_size() ) ),
				'fields'       => SponsorFields::all(),
			]
		);
	}

	/**
	 * Outputs the progress view of a large file. The browser asks ImportStep for one part after another.
	 *
	 * @param bool $importing Whether the import runs (true) or the check (false).
	 * @param int  $offset    Rows processed so far.
	 * @param int  $total     Rows in the file.
	 */
	private function render_progress( bool $importing, int $offset, int $total ): void {
		$this->view->page(
			$importing ? __( 'Import sponsors: import', 'sponman' ) : __( 'Import sponsors: check', 'sponman' ),
			'admin/import-progress',
			[
				'importing'   => $importing,
				'offset'      => $offset,
				'total'       => $total,
				'ajax_url'    => admin_url( 'admin-ajax.php' ),
				'ajax_action' => ImportStep::ACTION,
				'nonce'       => wp_create_nonce( ImportStep::ACTION ),
				'done_url'    => $this->url( [ 'step' => $importing ? 'done' : 'check' ] ),
				'start_url'   => $this->url(),
			]
		);
	}

	/**
	 * Sends the CSV file and ends the request.
	 */
	private function export(): never {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in load().
		$delimiter = isset( $_POST['sponman_delimiter'] ) ? sanitize_key( wp_unslash( $_POST['sponman_delimiter'] ) ) : '';
		$delimiter = 'comma' === $delimiter ? ',' : ';';
		$filter    = [
			'status'      => isset( $_POST['sponman_status'] ) ? sanitize_key( wp_unslash( $_POST['sponman_status'] ) ) : '',
			'category_id' => isset( $_POST['sponman_category'] ) ? absint( wp_unslash( $_POST['sponman_category'] ) ) : 0,
			'project_id'  => isset( $_POST['sponman_project'] ) ? absint( wp_unslash( $_POST['sponman_project'] ) ) : 0,
		];
		// phpcs:enable

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="sponsors-' . gmdate( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );

		$stream = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Output stream of the download.

		if ( false !== $stream ) {
			$this->exporter->write( $stream, $delimiter, $filter );
			fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Output stream of the download.
		}

		exit;
	}

	/**
	 * Sends the lines with remarks of the current check or the last import as CSV and ends the request.
	 *
	 * @param int $user_id Importing user.
	 */
	private function download_report( int $user_id ): never {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in load().
		$done   = isset( $_POST['sponman_report'] ) && 'done' === sanitize_key( wp_unslash( $_POST['sponman_report'] ) );
		$report = $done ? $this->importer->last_report( $user_id ) : $this->importer->check_report( $user_id );

		if ( null === $report ) {
			$this->redirect( [ 'sponman_notice' => 'expired' ] );
		}

		$labels = [
			'create' => $done ? __( 'Added', 'sponman' ) : __( 'Will be added', 'sponman' ),
			'update' => $done ? __( 'Updated', 'sponman' ) : __( 'Will be updated', 'sponman' ),
			'skip'   => $done ? __( 'Left unchanged', 'sponman' ) : __( 'Will be left unchanged', 'sponman' ),
			'error'  => $done ? __( 'Not imported', 'sponman' ) : __( 'Cannot be imported', 'sponman' ),
		];

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="import-report-' . gmdate( 'Y-m-d' ) . '.csv"' );
		header( 'X-Content-Type-Options: nosniff' );

		$stream = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Output stream of the download.

		if ( false !== $stream ) {
			$this->importer->write_report( $stream, $report, $labels );
			fclose( $stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Output stream of the download.
		}

		exit;
	}

	/**
	 * Reads the uploaded file. It is read from PHP's temporary upload location and never moved
	 * into the uploads folder.
	 *
	 * @param int $user_id Importing user.
	 *
	 * @return string Notice code of the problem, "" on success.
	 */
	private function upload( int $user_id ): string {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce checked in load(); the values are PHP's own upload data and are checked below.
		$file = isset( $_FILES[ self::FILE_FIELD ] ) && is_array( $_FILES[ self::FILE_FIELD ] ) ? $_FILES[ self::FILE_FIELD ] : [];
		// phpcs:enable

		$error    = $file['error'] ?? UPLOAD_ERR_NO_FILE;
		$tmp_name = isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ? $file['tmp_name'] : '';
		$name     = isset( $file['name'] ) && is_string( $file['name'] ) ? sanitize_file_name( $file['name'] ) : '';

		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			return 'too_large';
		}

		if ( UPLOAD_ERR_OK !== $error || '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return 'no_file';
		}

		if ( 1 !== preg_match( '/\.(csv|txt)$/i', $name ) ) {
			return 'wrong_type';
		}

		$size = filesize( $tmp_name );
		if ( false === $size || $size > Csv::MAX_BYTES ) {
			return 'too_large';
		}

		$contents = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local temporary upload, checked with is_uploaded_file().

		return false === $contents ? 'no_file' : $this->importer->stage( $user_id, $name, $contents );
	}

	/**
	 * Stops the request if the user lacks a capability.
	 *
	 * @param string $capability Required capability.
	 */
	private function require_cap( string $capability ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sponman' ), '', [ 'response' => 403 ] );
		}
	}

	/**
	 * URL of this page.
	 *
	 * @param array<string, string> $args Query arguments.
	 */
	private function url( array $args = [] ): string {
		return add_query_arg( [ 'page' => self::SLUG ] + $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Redirects to this page.
	 *
	 * @param array<string, string> $args Query arguments.
	 */
	private function redirect( array $args = [] ): never {
		wp_safe_redirect( $this->url( $args ) );
		exit;
	}

	/**
	 * All notices by code.
	 *
	 * @return array<string, array{type: string, text: string}>
	 */
	private function notices(): array {
		$error = static fn( string $text ): array => [
			'type' => 'error',
			'text' => $text,
		];

		return [
			'no_file'          => $error( __( 'No file was uploaded. Please choose a CSV file.', 'sponman' ) ),
			'wrong_type'       => $error( __( 'Please upload a CSV file (ending in .csv or .txt). Spreadsheet files must first be saved as CSV.', 'sponman' ) ),
			'too_large'        => $error( __( 'The file is too large.', 'sponman' ) ),
			'binary'           => $error( __( 'This is not a text file. Spreadsheet files must first be saved as CSV.', 'sponman' ) ),
			'empty'            => $error( __( 'The file is empty.', 'sponman' ) ),
			'no_header'        => $error( __( 'The first line of the file must contain the column headings.', 'sponman' ) ),
			'no_rows'          => $error( __( 'The file contains column headings but no sponsors.', 'sponman' ) ),
			'too_many_columns' => $error( __( 'The file has too many columns.', 'sponman' ) ),
			/* translators: %s: number of rows */
			'too_many_rows'    => $error( sprintf( __( 'The file has more than %s sponsors. Please split it into several files.', 'sponman' ), number_format_i18n( Csv::MAX_ROWS ) ) ),
			'no_key'           => $error( __( 'Please assign a column to the name or to the sponsor number.', 'sponman' ) ),
			'expired'          => $error( __( 'The uploaded file is no longer available. Please upload it again.', 'sponman' ) ),
		];
	}

	/**
	 * The notice to show after a redirect.
	 *
	 * @return array{type: string, text: string}|null
	 */
	private function notice(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which fixed message is shown.
		$code = isset( $_GET['sponman_notice'] ) ? sanitize_key( wp_unslash( $_GET['sponman_notice'] ) ) : '';

		return $this->notices()[ $code ] ?? null;
	}
}
