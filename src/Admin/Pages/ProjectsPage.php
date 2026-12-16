<?php
/**
 * Projects page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Sponsors\ProjectService;

/**
 * List of projects and departments with a form to add and edit them.
 */
final class ProjectsPage implements AdminPage {

	public const SLUG = 'sponman-projects';

	private const FIELD        = 'sponman_project';
	private const CAP_EDIT     = 'sponman_edit_sponsors';
	private const CAP_DELETE   = 'sponman_delete_sponsors';
	private const NONCE_SAVE   = 'sponman_project_save_';
	private const NONCE_DELETE = 'sponman_project_delete_';

	/**
	 * Whether the form is shown instead of the list.
	 *
	 * @var bool
	 */
	private bool $show_form = false;

	/**
	 * Id of the entry in the form, 0 for a new one.
	 *
	 * @var int
	 */
	private int $id = 0;

	/**
	 * Values shown in the form.
	 *
	 * @var array<string, mixed>
	 */
	private array $values = [];

	/**
	 * Validation errors by field name.
	 *
	 * @var array<string, string>
	 */
	private array $errors = [];

	/**
	 * Constructor.
	 *
	 * @param View              $view       Template renderer.
	 * @param ProjectRepository $projects Project repository.
	 * @param ProjectService    $service  Project service.
	 */
	public function __construct( private View $view, private ProjectRepository $projects, private ProjectService $service ) {}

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
		return __( 'Projects & departments', 'sponman' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		return 'sponman_view_sponsors';
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return 40;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only selects the view; every change below checks its nonce.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		$id     = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		// phpcs:enable

		if ( 'delete' === $action ) {
			$this->handle_delete( $id );
		}

		if ( 'new' === $action || 'edit' === $action ) {
			$this->prepare_form( 'edit' === $action ? $id : 0, 'edit' === $action );
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		if ( $this->show_form ) {
			$this->view->page(
				$this->id > 0 ? __( 'Edit project or department', 'sponman' ) : __( 'Add project or department', 'sponman' ),
				'admin/project-form',
				[
					'field'    => self::FIELD,
					'nonce'    => self::NONCE_SAVE . $this->id,
					'is_new'   => 0 === $this->id,
					'values'   => $this->values,
					'errors'   => $this->errors,
					'list_url' => $this->url(),
					'types'    => ProjectService::types(),
				]
			);
			return;
		}

		$can_edit = current_user_can( self::CAP_EDIT );
		$rows     = [];
		$counts   = $this->projects->sponsor_counts();

		foreach ( $this->projects->all() as $project ) {
			$rows[] = [
				'project'    => $project,
				'sponsors'   => $counts[ $project->id ] ?? 0,
				'edit_url'   => $can_edit ? $this->url(
					[
						'action' => 'edit',
						'id'     => $project->id,
					]
				) : '',
				'delete_url' => current_user_can( self::CAP_DELETE ) ? wp_nonce_url(
					$this->url(
						[
							'action' => 'delete',
							'id'     => $project->id,
						]
					),
					self::NONCE_DELETE . $project->id
				) : '',
			];
		}

		$this->view->page(
			$this->title(),
			'admin/projects',
			[
				'rows'   => $rows,
				'types'  => ProjectService::types(),
				'notice' => $this->notice(),
			],
			$can_edit ? [
				'url'   => $this->url( [ 'action' => 'new' ] ),
				'label' => __( 'Add project or department', 'sponman' ),
			] : null
		);
	}

	/**
	 * Loads the form values and saves a submitted form.
	 *
	 * @param int  $id      Project id, 0 for a new entry.
	 * @param bool $editing Whether an existing entry is edited.
	 */
	private function prepare_form( int $id, bool $editing ): void {
		$this->require_cap( self::CAP_EDIT );

		$project = $editing ? $this->projects->find( $id ) : null;

		if ( $editing && null === $project ) {
			$this->redirect( 'missing' );
		}

		$this->show_form = true;
		$this->id        = null !== $project ? $project->id : 0;
		$this->values    = null !== $project ? $this->service->form_values( $project ) : $this->service->defaults();

		if ( ! isset( $_POST[ self::FIELD ] ) ) {
			return;
		}

		check_admin_referer( self::NONCE_SAVE . $this->id );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized in ProjectService::save().
		$raw    = wp_unslash( $_POST[ self::FIELD ] );
		$result = $this->service->save( $this->id, is_array( $raw ) ? $raw : [] );

		if ( $result->ok() ) {
			$this->redirect( 'saved' );
		}

		$this->values = $result->values;
		$this->errors = $result->errors;
	}

	/**
	 * Deletes an entry after checking nonce and capability.
	 *
	 * @param int $id Project id.
	 */
	private function handle_delete( int $id ): void {
		check_admin_referer( self::NONCE_DELETE . $id );
		$this->require_cap( self::CAP_DELETE );

		$this->redirect( $this->service->delete( $id ) ? 'deleted' : 'missing' );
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
	 * @param array<string, string|int> $args Query arguments.
	 */
	private function url( array $args = [] ): string {
		return add_query_arg( [ 'page' => self::SLUG ] + $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Redirects to the list with a notice.
	 *
	 * @param string $notice Notice code.
	 */
	private function redirect( string $notice ): never {
		wp_safe_redirect( $this->url( [ 'sponman_notice' => $notice ] ) );
		exit;
	}

	/**
	 * The notice to show after a redirect.
	 *
	 * @return array{type: string, text: string}|null
	 */
	private function notice(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which fixed message is shown.
		$code = isset( $_GET['sponman_notice'] ) ? sanitize_key( wp_unslash( $_GET['sponman_notice'] ) ) : '';

		$notices = [
			'saved'   => [ 'success', __( 'Entry saved.', 'sponman' ) ],
			'deleted' => [ 'success', __( 'Entry deleted. Its sponsors were kept.', 'sponman' ) ],
			'missing' => [ 'error', __( 'This entry no longer exists.', 'sponman' ) ],
		];

		return isset( $notices[ $code ] ) ? [
			'type' => $notices[ $code ][0],
			'text' => $notices[ $code ][1],
		] : null;
	}
}
