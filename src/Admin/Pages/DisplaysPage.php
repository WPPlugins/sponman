<?php
/**
 * Displays page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\DisplayPreview;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\DisplayRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Frontend\DisplayService;
use SponMan\SponsorManager\Frontend\DisplaySettings;
use SponMan\SponsorManager\Frontend\Shortcodes;
use SponMan\SponsorManager\Frontend\SponsorDisplay;

/**
 * List of saved sponsor displays with a form and live preview to add and edit them.
 */
final class DisplaysPage implements AdminPage {

	public const SLUG = 'sponman-displays';

	private const NONCE_SAVE   = 'sponman_display_save_';
	private const NONCE_DELETE = 'sponman_display_delete_';

	public const NONCE_DUPLICATE = 'sponman_display_duplicate_';

	/**
	 * Whether the form is shown instead of the list.
	 *
	 * @var bool
	 */
	private bool $show_form = false;

	/**
	 * Id of the display in the form, 0 for a new one.
	 *
	 * @var int
	 */
	private int $id = 0;

	/**
	 * Values shown in the form: name, slug, settings.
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
	 * @param View               $view       Template renderer.
	 * @param DisplayRepository  $displays   Display repository.
	 * @param DisplayService     $service    Display service.
	 * @param CategoryRepository $categories Category repository.
	 * @param SponsorDisplay     $renderer   Display renderer, for the preview.
	 * @param ProjectRepository  $projects   Project repository.
	 */
	public function __construct(
		private View $view,
		private DisplayRepository $displays,
		private DisplayService $service,
		private CategoryRepository $categories,
		private SponsorDisplay $renderer,
		private ProjectRepository $projects,
	) {}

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
		return __( 'Displays', 'sponman' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		return DisplayPreview::CAPABILITY;
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return 500;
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

		if ( 'duplicate' === $action ) {
			$this->handle_duplicate( $id );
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
			$settings = is_array( $this->values['settings'] ?? null ) ? $this->values['settings'] : [];
			$settings = DisplaySettings::sanitize( $settings );

			$this->view->page(
				$this->id > 0 ? __( 'Edit display', 'sponman' ) : __( 'Add display', 'sponman' ),
				'admin/display-form',
				[
					'field'          => DisplayPreview::FIELD,
					'nonce'          => self::NONCE_SAVE . $this->id,
					'is_new'         => 0 === $this->id,
					'name'           => (string) ( $this->values['name'] ?? '' ),
					'slug'           => (string) ( $this->values['slug'] ?? '' ),
					'settings'       => $settings,
					'errors'         => $this->errors,
					'categories'     => $this->categories->all(),
					'projects'       => $this->projects->all(),
					'list_url'       => $this->url(),
					'preview'        => $this->renderer->render( $settings, false, false ),
					'preview_action' => DisplayPreview::ACTION,
					'preview_nonce'  => wp_create_nonce( DisplayPreview::ACTION ),
					'preview_url'    => admin_url( 'admin-ajax.php' ),
					'saved'          => 'saved' === $this->notice_code(),
					'duplicated'     => 'duplicated' === $this->notice_code(),
					'shortcode'      => $this->id > 0 && '' !== ( $this->values['slug'] ?? '' ) && [] === $this->errors ? $this->shortcode( (string) $this->values['slug'] ) : '',
				]
			);
			return;
		}

		$rows = [];

		foreach ( $this->displays->all() as $display ) {
			$settings = DisplaySettings::sanitize( $display->settings );

			$rows[] = [
				'id'            => $display->id,
				'name'          => $display->name,
				'shortcode'     => $this->shortcode( $display->slug ),
				'layout'        => $settings['layout'],
				'columns'       => $settings['columns'],
				'edit_url'      => $this->url(
					[
						'action' => 'edit',
						'id'     => $display->id,
					]
				),
				'duplicate_url' => wp_nonce_url(
					$this->url(
						[
							'action' => 'duplicate',
							'id'     => $display->id,
						]
					),
					self::NONCE_DUPLICATE . $display->id
				),
				'delete_url'    => wp_nonce_url(
					$this->url(
						[
							'action' => 'delete',
							'id'     => $display->id,
						]
					),
					self::NONCE_DELETE . $display->id
				),
			];
		}

		$this->view->page(
			$this->title(),
			'admin/displays',
			[
				'rows'   => $rows,
				'notice' => $this->notice(),
			],
			[
				'url'   => $this->url( [ 'action' => 'new' ] ),
				'label' => __( 'Add display', 'sponman' ),
			]
		);
	}

	/**
	 * Loads the form values and saves a submitted form.
	 *
	 * @param int  $id      Display id, 0 for a new display.
	 * @param bool $editing Whether an existing display is edited.
	 */
	private function prepare_form( int $id, bool $editing ): void {
		$this->require_cap();

		$display = $editing ? $this->displays->find( $id ) : null;

		if ( $editing && null === $display ) {
			$this->redirect( [ 'sponman_notice' => 'missing' ] );
		}

		$this->show_form = true;

		// The preview needs the public stylesheet.
		add_action(
			'admin_enqueue_scripts',
			static function (): void {
				wp_enqueue_style( SponsorDisplay::STYLE );
			},
			20
		);
		$this->id     = null !== $display ? $display->id : 0;
		$this->values = null !== $display ? $this->service->form_values( $display ) : $this->service->defaults();

		if ( ! isset( $_POST[ DisplayPreview::FIELD ] ) ) {
			return;
		}

		check_admin_referer( self::NONCE_SAVE . $this->id );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized in DisplayService::save().
		$raw    = wp_unslash( $_POST[ DisplayPreview::FIELD ] );
		$result = $this->service->save( $this->id, is_array( $raw ) ? $raw : [] );

		if ( $result->ok() ) {
			// Stay on the form so the shortcode can be copied and the display refined.
			$this->redirect(
				[
					'action'         => 'edit',
					'id'             => $result->id,
					'sponman_notice' => 'saved',
				]
			);
		}

		$this->values = $result->values;
		$this->errors = $result->errors;
	}

	/**
	 * Deletes a display after checking nonce and capability.
	 *
	 * @param int $id Display id.
	 */
	private function handle_delete( int $id ): void {
		check_admin_referer( self::NONCE_DELETE . $id );
		$this->require_cap();

		$this->redirect( [ 'sponman_notice' => $this->service->delete( $id ) ? 'deleted' : 'missing' ] );
	}

	/**
	 * Copies a display after checking nonce and capability and opens the copy.
	 *
	 * @param int $id Display id.
	 */
	private function handle_duplicate( int $id ): void {
		check_admin_referer( self::NONCE_DUPLICATE . $id );
		$this->require_cap();

		$copy = $this->service->duplicate( $id );

		if ( 0 === $copy ) {
			$this->redirect( [ 'sponman_notice' => 'missing' ] );
		}

		$this->redirect(
			[
				'action'         => 'edit',
				'id'             => $copy,
				'sponman_notice' => 'duplicated',
			]
		);
	}

	/**
	 * Stops the request if the user may not manage displays.
	 */
	private function require_cap(): void {
		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sponman' ), '', [ 'response' => 403 ] );
		}
	}

	/**
	 * The shortcode for a saved display.
	 *
	 * @param string $slug Display slug.
	 */
	private function shortcode( string $slug ): string {
		return sprintf( '[%s display="%s"]', Shortcodes::LIST, $slug );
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
	 * Redirects within this page.
	 *
	 * @param array<string, string|int> $args Query arguments.
	 */
	private function redirect( array $args ): never {
		wp_safe_redirect( $this->url( $args ) );
		exit;
	}

	/**
	 * The notice code from the address.
	 */
	private function notice_code(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which fixed message is shown.
		return isset( $_GET['sponman_notice'] ) ? sanitize_key( wp_unslash( $_GET['sponman_notice'] ) ) : '';
	}

	/**
	 * The notice to show above the list after a redirect.
	 *
	 * @return array{type: string, text: string}|null
	 */
	private function notice(): ?array {
		$notices = [
			'deleted' => [ 'success', __( 'Display deleted. Shortcodes that used it no longer show anything.', 'sponman' ) ],
			'missing' => [ 'error', __( 'This display no longer exists.', 'sponman' ) ],
		];

		$code = $this->notice_code();

		return isset( $notices[ $code ] ) ? [
			'type' => $notices[ $code ][0],
			'text' => $notices[ $code ][1],
		] : null;
	}
}
