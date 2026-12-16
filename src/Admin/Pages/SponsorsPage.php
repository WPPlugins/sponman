<?php
/**
 * Sponsors page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\Tables\SponsorsTable;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Sponsors\SponsorOptions;
use SponMan\SponsorManager\Sponsors\SponsorService;

/**
 * Sponsor list and the form to add and edit sponsors.
 */
final class SponsorsPage implements AdminPage {

	public const SLUG = 'sponman-sponsors';

	/**
	 * User option with the number of sponsors per page ("Screen Options").
	 */
	public const PER_PAGE_OPTION = 'sponman_sponsors_per_page';

	public const PER_PAGE_DEFAULT = 20;
	public const PER_PAGE_MAX     = 200;

	private const FIELD       = 'sponman_sponsor';
	private const CAP_EDIT    = 'sponman_edit_sponsors';
	private const CAP_PUBLISH = 'sponman_publish_sponsors';
	private const CAP_DELETE  = 'sponman_delete_sponsors';
	private const NONCE_SAVE  = 'sponman_sponsor_save_';

	public const NONCE_ORDER = 'sponman_sponsor_order';
	public const ORDER_FIELD = 'sponman_order';

	/**
	 * Actions on existing sponsors with the capability each one needs.
	 */
	private const ROW_ACTIONS = [
		'archive' => self::CAP_EDIT,
		'restore' => self::CAP_EDIT,
		'delete'  => self::CAP_DELETE,
	];

	/**
	 * The list table, set when the list is shown.
	 *
	 * @var SponsorsTable|null
	 */
	private ?SponsorsTable $table = null;

	/**
	 * Data of the order view, set when it is shown.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $order = null;

	/**
	 * Id of the sponsor in the form, 0 for a new one.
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
	 * @param View               $view       Template renderer.
	 * @param SponsorRepository  $sponsors   Sponsor repository.
	 * @param CategoryRepository $categories Category repository.
	 * @param SponsorService     $service    Sponsor service.
	 * @param ProjectRepository  $projects   Project repository.
	 */
	public function __construct(
		private View $view,
		private SponsorRepository $sponsors,
		private CategoryRepository $categories,
		private SponsorService $service,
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
		return __( 'Sponsors', 'sponman' );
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
		return 20;
	}

	/**
	 * Registers the filter that lets WordPress store the number of sponsors per page.
	 *
	 * WordPress saves screen options before the page loads, so this cannot wait for load().
	 */
	public static function register_screen_option(): void {
		add_filter( 'set_screen_option_' . self::PER_PAGE_OPTION, [ self::class, 'sanitize_per_page' ], 10, 3 );
	}

	/**
	 * Filter: set_screen_option_sponman_sponsors_per_page. WordPress has checked the nonce and
	 * stores the value for the current user only.
	 *
	 * @param mixed  $keep   Value to store, false by default.
	 * @param string $option Option name.
	 * @param mixed  $value  Submitted value.
	 */
	public static function sanitize_per_page( mixed $keep, string $option, mixed $value ): int {
		return self::per_page( $value );
	}

	/**
	 * A valid number of sponsors per page.
	 *
	 * @param mixed $value Stored or submitted value.
	 */
	public static function per_page( mixed $value ): int {
		return is_numeric( $value ) && (int) $value >= 1 ? min( self::PER_PAGE_MAX, (int) $value ) : self::PER_PAGE_DEFAULT;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only selects the view; every change below checks its nonce.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		if ( '' === $action || '-1' === $action ) {
			$action = isset( $_GET['action2'] ) ? sanitize_key( wp_unslash( $_GET['action2'] ) ) : '';
		}
		$id      = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
		$has_ids = isset( $_GET['ids'] ) && is_array( $_GET['ids'] );
		$cleanup = isset( $_GET['_wp_http_referer'] ) || isset( $_GET['_wpnonce'] );
		// phpcs:enable

		if ( 'order' === $action ) {
			$this->prepare_order();
			return;
		}

		if ( 'new' === $action || 'edit' === $action ) {
			$this->prepare_form( 'edit' === $action ? $id : 0, 'edit' === $action );
			return;
		}

		if ( isset( self::ROW_ACTIONS[ $action ] ) ) {
			if ( $has_ids ) {
				$this->handle_bulk( $action );
			}
			if ( $id > 0 ) {
				$this->handle_single( $action, $id );
			}
		}

		// Remove the nonce and referer that the list form adds to the address when filtering.
		if ( $cleanup ) {
			$url = remove_query_arg( [ '_wp_http_referer', '_wpnonce', 'action', 'action2', 'ids', 'filter_action' ] );
			wp_safe_redirect( false !== $url ? $url : $this->url() );
			exit;
		}

		add_screen_option(
			'per_page',
			[
				'label'   => __( 'Sponsors per page', 'sponman' ),
				'default' => self::PER_PAGE_DEFAULT,
				'option'  => self::PER_PAGE_OPTION,
			]
		);

		if ( ! class_exists( 'WP_List_Table' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		}

		$this->table = new SponsorsTable(
			$this->sponsors,
			$this->categories,
			$this->projects,
			$this->url(),
			current_user_can( self::CAP_EDIT ),
			current_user_can( self::CAP_DELETE )
		);
		$this->table->prepare_items();
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		if ( null !== $this->order ) {
			$this->view->page( __( 'Order of the sponsors', 'sponman' ), 'admin/sponsor-order', $this->order );
			return;
		}

		if ( null === $this->table ) {
			$this->render_form();
			return;
		}

		$this->view->page(
			$this->title(),
			'admin/sponsors',
			[
				'table'     => $this->table,
				'slug'      => self::SLUG,
				'filters'   => SponsorsTable::filters_from_request(),
				'notice'    => $this->notice(),
				'order_url' => current_user_can( self::CAP_EDIT ) ? $this->url( [ 'action' => 'order' ] ) : '',
			],
			current_user_can( self::CAP_EDIT ) ? [
				'url'   => $this->url( [ 'action' => 'new' ] ),
				'label' => __( 'Add sponsor', 'sponman' ),
			] : null
		);
	}

	/**
	 * Outputs the form.
	 */
	private function render_form(): void {
		$this->view->page(
			$this->id > 0 ? __( 'Edit sponsor', 'sponman' ) : __( 'Add sponsor', 'sponman' ),
			'admin/sponsor-form',
			[
				'field'          => self::FIELD,
				'nonce'          => self::NONCE_SAVE . $this->id,
				'id'             => $this->id,
				'is_new'         => 0 === $this->id,
				'values'         => $this->values,
				'errors'         => $this->errors,
				'statuses'       => SponsorOptions::statuses(),
				'types'          => SponsorOptions::types(),
				'countries'      => SponsorOptions::countries(),
				'categories'     => $this->categories->all(),
				'can_publish'    => current_user_can( self::CAP_PUBLISH ),
				'list_url'       => $this->url(),
				'categories_url' => add_query_arg( [ 'page' => CategoriesPage::SLUG ], admin_url( 'admin.php' ) ),
				'projects'       => $this->projects->all(),
				'projects_url'   => add_query_arg( [ 'page' => ProjectsPage::SLUG ], admin_url( 'admin.php' ) ),
				'saved'          => 'saved' === $this->notice_code(),
			]
		);
	}

	/**
	 * Loads the order view and saves a submitted order.
	 */
	private function prepare_order(): void {
		$this->require_cap( self::CAP_EDIT );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which sponsors are listed; saving checks its nonce below.
		$category_id = isset( $_GET['category'] ) ? absint( wp_unslash( $_GET['category'] ) ) : 0;
		$categories  = [];
		foreach ( $this->categories->all() as $category ) {
			$categories[ $category->id ] = $category->name;
		}
		$category_id = isset( $categories[ $category_id ] ) ? $category_id : 0;

		if ( isset( $_POST[ self::ORDER_FIELD ] ) ) {
			check_admin_referer( self::NONCE_ORDER );

			$raw = wp_unslash( $_POST[ self::ORDER_FIELD ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Turned into positive integers on the next line.
			$ids = array_values( array_filter( array_map( 'absint', is_array( $raw ) ? array_filter( $raw, 'is_scalar' ) : [] ) ) );

			$this->service->reorder( $ids, $category_id );

			$this->redirect(
				array_filter(
					[
						'action'         => 'order',
						'category'       => $category_id,
						'sponman_notice' => 'ordered',
					]
				)
			);
		}

		$statuses = SponsorOptions::statuses();
		$rows     = [];
		foreach ( $this->service->ordered( $category_id ) as $sponsor ) {
			$rows[] = [
				'id'     => $sponsor->id,
				'name'   => $sponsor->name,
				'public' => $sponsor->is_public,
				'status' => $statuses[ $sponsor->status ] ?? $sponsor->status,
			];
		}

		$this->order = [
			'slug'        => self::SLUG,
			'field'       => self::ORDER_FIELD,
			'nonce'       => self::NONCE_ORDER,
			'back_url'    => $this->url(),
			'category_id' => $category_id,
			'categories'  => $categories,
			'rows'        => $rows,
			'truncated'   => $this->service->order_truncated(),
			'saved'       => 'ordered' === $this->notice_code(),
		];
	}

	/**
	 * Loads the form values and saves a submitted form.
	 *
	 * @param int  $id      Sponsor id, 0 for a new sponsor.
	 * @param bool $editing Whether an existing sponsor is edited.
	 */
	private function prepare_form( int $id, bool $editing ): void {
		$this->require_cap( self::CAP_EDIT );

		$sponsor = $editing ? $this->sponsors->find( $id ) : null;

		if ( $editing && null === $sponsor ) {
			$this->redirect( [ 'sponman_notice' => 'missing' ] );
		}

		$this->id     = null !== $sponsor ? $sponsor->id : 0;
		$this->values = null !== $sponsor ? $this->service->form_values( $sponsor ) : $this->service->defaults();

		// The media library is needed for the logo.
		add_action( 'admin_enqueue_scripts', 'wp_enqueue_media' );

		if ( ! isset( $_POST[ self::FIELD ] ) ) {
			return;
		}

		check_admin_referer( self::NONCE_SAVE . $this->id );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized in SponsorService::save().
		$raw    = wp_unslash( $_POST[ self::FIELD ] );
		$result = $this->service->save( $this->id, is_array( $raw ) ? $raw : [], current_user_can( self::CAP_PUBLISH ) );

		if ( $result->ok() ) {
			// Stay on the form, as WordPress does for posts.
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
	 * Runs an action on one sponsor.
	 *
	 * @param string $action Action name, a key of ROW_ACTIONS.
	 * @param int    $id     Sponsor id.
	 */
	private function handle_single( string $action, int $id ): void {
		check_admin_referer( SponsorsTable::NONCE_SINGLE . $id );
		$this->require_cap( self::ROW_ACTIONS[ $action ] );

		$done = $this->run( $action, $id ) ? 1 : 0;

		$this->redirect_after_action( $action, $done );
	}

	/**
	 * Runs an action on the selected sponsors.
	 *
	 * @param string $action Action name, a key of ROW_ACTIONS.
	 */
	private function handle_bulk( string $action ): void {
		check_admin_referer( 'bulk-' . SponsorsTable::PLURAL );
		$this->require_cap( self::ROW_ACTIONS[ $action ] );

		$ids  = isset( $_GET['ids'] ) && is_array( $_GET['ids'] ) ? array_map( 'absint', wp_unslash( $_GET['ids'] ) ) : [];
		$done = 0;

		foreach ( array_unique( $ids ) as $id ) {
			if ( $id > 0 && $this->run( $action, $id ) ) {
				++$done;
			}
		}

		$this->redirect_after_action( $action, $done );
	}

	/**
	 * Calls the service for one action.
	 *
	 * @param string $action Action name.
	 * @param int    $id     Sponsor id.
	 */
	private function run( string $action, int $id ): bool {
		return match ( $action ) {
			'archive' => $this->service->archive( $id ),
			'restore' => $this->service->restore( $id ),
			'delete'  => $this->service->delete( $id ),
			default   => false,
		};
	}

	/**
	 * Back to the list after an action, keeping the status view.
	 *
	 * @param string $action Action name.
	 * @param int    $done   Number of sponsors the action was applied to.
	 */
	private function redirect_after_action( string $action, int $done ): never {
		$args = [
			'sponman_notice' => $done > 0 ? $action : 'nothing',
			'sponman_count'  => $done,
		];

		$status = SponsorsTable::filters_from_request()['status'];
		if ( '' !== $status ) {
			$args['status'] = $status;
		}

		$this->redirect( $args );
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
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only used as the number in a fixed message.
		$count = isset( $_GET['sponman_count'] ) ? absint( wp_unslash( $_GET['sponman_count'] ) ) : 0;

		switch ( $this->notice_code() ) {
			case 'archive':
				/* translators: %s: number of sponsors. */
				$text = sprintf( __( 'Sponsors archived: %s. They are no longer shown on the website.', 'sponman' ), number_format_i18n( $count ) );
				break;
			case 'restore':
				/* translators: %s: number of sponsors. */
				$text = sprintf( __( 'Sponsors restored as active: %s. They are not published yet.', 'sponman' ), number_format_i18n( $count ) );
				break;
			case 'delete':
				/* translators: %s: number of sponsors. */
				$text = sprintf( __( 'Sponsors permanently deleted: %s.', 'sponman' ), number_format_i18n( $count ) );
				break;
			case 'nothing':
				return [
					'type' => 'warning',
					'text' => __( 'Nothing was changed. Only archived sponsors can be restored or deleted.', 'sponman' ),
				];
			case 'missing':
				return [
					'type' => 'error',
					'text' => __( 'This sponsor no longer exists.', 'sponman' ),
				];
			default:
				return null;
		}

		return [
			'type' => 'success',
			'text' => $text,
		];
	}
}
