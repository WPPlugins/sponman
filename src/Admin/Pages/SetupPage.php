<?php
/**
 * Setup assistant.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Core\Options;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Settings\Settings;
use SponMan\SponsorManager\Setup\SampleData;
use SponMan\SponsorManager\Sponsors\CategoryService;
use SponMan\SponsorManager\Sponsors\SponsorService;

/**
 * Setup assistant in eight steps. Every step can be skipped, and so can the whole assistant.
 *
 * Each step is saved by its own form with its own nonce; a step that creates sponsors or
 * categories additionally needs the capability for that.
 */
final class SetupPage implements AdminPage {

	public const SLUG         = 'sponman-setup';
	public const STEPS        = 8;
	public const STEP_FIELD   = 'sponman_setup_step';
	public const ACTION_FIELD = 'sponman_setup_action';
	public const FIELD        = 'sponman_setup';
	public const NONCE        = 'sponman_setup_';

	private const CAP_EDIT    = 'sponman_edit_sponsors';
	private const CAP_PUBLISH = 'sponman_publish_sponsors';
	private const CAP_PAGES   = 'edit_pages';

	/**
	 * Constructor.
	 *
	 * @param View               $view             Template renderer.
	 * @param Settings           $settings         Settings.
	 * @param CategoryRepository $categories       Category repository.
	 * @param CategoryService    $category_service Category service.
	 * @param SponsorService     $sponsor_service  Sponsor service.
	 * @param SampleData         $samples          Sample data.
	 */
	public function __construct(
		private View $view,
		private Settings $settings,
		private CategoryRepository $categories,
		private CategoryService $category_service,
		private SponsorService $sponsor_service,
		private SampleData $samples,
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
		return __( 'Setup', 'sponman' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		return Settings::CAPABILITY;
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return 850;
	}

	/**
	 * Titles of the steps, numbered from 1.
	 *
	 * @return array<int, string>
	 */
	public static function steps(): array {
		return [
			1 => __( 'Welcome', 'sponman' ),
			2 => __( 'Organization', 'sponman' ),
			3 => __( 'Logo and contact', 'sponman' ),
			4 => __( 'Currency', 'sponman' ),
			5 => __( 'Categories', 'sponman' ),
			6 => __( 'First sponsor', 'sponman' ),
			7 => __( 'Website', 'sponman' ),
			8 => __( 'Done', 'sponman' ),
		];
	}

	/**
	 * Categories the assistant suggests, by a fixed key.
	 *
	 * @return array<string, array{name: string, color: string}>
	 */
	public static function suggested_categories(): array {
		return [
			'main'      => [
				'name'  => __( 'Main sponsor', 'sponman' ),
				'color' => '#b8860b',
			],
			'premium'   => [
				'name'  => __( 'Premium partner', 'sponman' ),
				'color' => '#7a7a7a',
			],
			'partner'   => [
				'name'  => __( 'Partner', 'sponman' ),
				'color' => '#0f4c81',
			],
			'supporter' => [
				'name'  => __( 'Supporter', 'sponman' ),
				'color' => '#2e7d32',
			],
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {
		// The media library is needed for the logo.
		add_action( 'admin_enqueue_scripts', 'wp_enqueue_media' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only selects the action; its nonce is checked below.
		$action = isset( $_POST[ self::ACTION_FIELD ] ) ? sanitize_key( wp_unslash( $_POST[ self::ACTION_FIELD ] ) ) : '';

		if ( '' === $action ) {
			return;
		}

		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sponman' ), '', [ 'response' => 403 ] );
		}

		if ( 'skip' === $action ) {
			check_admin_referer( self::NONCE . 'skip' );
			update_option( Options::SETUP, 'skipped', false );
			$this->redirect( [ 'page' => DashboardPage::SLUG ] );
		}

		if ( 'samples' === $action ) {
			check_admin_referer( self::NONCE . 'samples' );
			$this->require_capability( self::CAP_EDIT );
			$this->samples->remove();
			$this->redirect(
				[
					'step'           => self::STEPS,
					'sponman_notice' => 'samples_removed',
				]
			);
		}

		if ( 'save' !== $action ) {
			return;
		}

		$step = isset( $_POST[ self::STEP_FIELD ] ) ? absint( wp_unslash( $_POST[ self::STEP_FIELD ] ) ) : 0;
		$step = max( 1, min( self::STEPS, $step ) );

		check_admin_referer( self::NONCE . $step );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized by the step that uses it.
		$raw  = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : [];
		$next = [ 'step' => min( self::STEPS, $step + 1 ) ];

		switch ( $step ) {
			case 2:
				$this->settings->update( $this->only( $raw, [ 'organization_name', 'organization_type' ] ) );
				break;

			case 3:
				$this->settings->update( $this->only( $raw, [ 'organization_logo_id', 'organization_email', 'organization_phone', 'organization_website' ] ) );
				break;

			case 4:
				$this->settings->update( $this->only( $raw, [ 'currency' ] ) );
				break;

			case 5:
				$this->require_capability( self::CAP_EDIT );
				$this->create_categories( $raw['categories'] ?? [] );
				break;

			case 6:
				$this->require_capability( self::CAP_EDIT );

				if ( ! $this->create_sponsor( $raw ) ) {
					$next = [
						'step'           => 6,
						'sponman_notice' => 'sponsor_invalid',
					];
				}

				if ( ! empty( $raw['samples'] ) ) {
					$this->samples->create( current_user_can( self::CAP_PUBLISH ) );
				}
				break;

			case 7:
				if ( ! empty( $raw['create_page'] ) ) {
					$this->require_capability( self::CAP_PAGES );
					$next['created'] = $this->create_page( $raw );
				}
				break;

			case 8:
				update_option( Options::SETUP, 'done', false );
				$next = [ 'page' => DashboardPage::SLUG ];
				break;
		}

		$this->redirect( $next );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only selects what is shown.
		$step    = isset( $_GET['step'] ) ? absint( wp_unslash( $_GET['step'] ) ) : 1;
		$notice  = isset( $_GET['sponman_notice'] ) ? sanitize_key( wp_unslash( $_GET['sponman_notice'] ) ) : '';
		$created = isset( $_GET['created'] ) ? absint( wp_unslash( $_GET['created'] ) ) : 0;
		// phpcs:enable

		$step    = max( 1, min( self::STEPS, $step ) );
		$notices = [
			'sponsor_invalid' => [ 'error', __( 'The sponsor could not be saved. Please check the name and the website address.', 'sponman' ) ],
			'samples_removed' => [ 'success', __( 'The sample data was removed.', 'sponman' ) ],
		];

		$existing = [];
		foreach ( $this->categories->all() as $category ) {
			$existing[ $category->id ] = $category->name;
		}

		$suggested = [];
		foreach ( self::suggested_categories() as $key => $category ) {
			$suggested[ $key ] = [
				'name'   => $category['name'],
				'exists' => in_array( $category['name'], $existing, true ),
			];
		}

		$page_url = '';
		if ( $created > 0 && 'page' === get_post_type( $created ) && current_user_can( 'edit_post', $created ) ) {
			$page_url = (string) get_edit_post_link( $created, 'raw' );
		}

		$state = get_option( Options::SETUP, '' );

		$this->view->page(
			__( 'Setup assistant', 'sponman' ),
			'admin/setup',
			[
				'step'               => $step,
				'steps'              => self::steps(),
				'state'              => is_string( $state ) ? $state : '',
				'notice'             => $notices[ $notice ] ?? null,
				'form_url'           => $this->url( [ 'step' => $step ] ),
				'previous_url'       => $step > 1 ? $this->url( [ 'step' => $step - 1 ] ) : '',
				'next_url'           => $step < self::STEPS ? $this->url( [ 'step' => $step + 1 ] ) : '',
				'step_urls'          => array_map( fn( int $number ): string => $this->url( [ 'step' => $number ] ), array_combine( array_keys( self::steps() ), array_keys( self::steps() ) ) ),
				'step_field'         => self::STEP_FIELD,
				'action_field'       => self::ACTION_FIELD,
				'field'              => self::FIELD,
				'nonce'              => self::NONCE . $step,
				'nonce_skip'         => self::NONCE . 'skip',
				'nonce_samples'      => self::NONCE . 'samples',
				'values'             => $this->settings->all(),
				'site_name'          => (string) get_bloginfo( 'name' ),
				'organization_types' => $this->settings->organization_types(),
				'currencies'         => $this->settings->currencies(),
				'categories'         => $existing,
				'suggested'          => $suggested,
				'can_edit'           => current_user_can( self::CAP_EDIT ),
				'can_publish'        => current_user_can( self::CAP_PUBLISH ),
				'can_pages'          => current_user_can( self::CAP_PAGES ),
				'samples'            => $this->samples->count(),
				'page_url'           => $page_url,
				'links'              => [
					__( 'Dashboard', 'sponman' )       => $this->url( [ 'page' => DashboardPage::SLUG ] ),
					__( 'Sponsors', 'sponman' )        => $this->url( [ 'page' => SponsorsPage::SLUG ] ),
					__( 'Import / Export', 'sponman' ) => $this->url( [ 'page' => TransferPage::SLUG ] ),
					__( 'Displays', 'sponman' )        => $this->url( [ 'page' => DisplaysPage::SLUG ] ),
					__( 'Settings', 'sponman' )        => $this->url( [ 'page' => SettingsPage::SLUG ] ),
				],
			]
		);
	}

	/**
	 * Creates the selected suggested categories that do not exist yet.
	 *
	 * @param mixed $selected Submitted keys of suggested categories.
	 */
	private function create_categories( mixed $selected ): void {
		$selected = is_array( $selected ) ? array_filter( $selected, 'is_string' ) : [];
		$existing = array_map( static fn( $category ): string => $category->name, $this->categories->all() );
		$position = 10 * ( count( $existing ) + 1 );

		foreach ( self::suggested_categories() as $key => $category ) {
			if ( ! in_array( $key, $selected, true ) || in_array( $category['name'], $existing, true ) ) {
				continue;
			}

			$this->category_service->save(
				0,
				[
					'name'       => $category['name'],
					'color'      => $category['color'],
					'sort_order' => (string) $position,
				]
			);

			$position += 10;
		}
	}

	/**
	 * Creates the first sponsor, if a name was entered.
	 *
	 * @param array<mixed> $raw Submitted values of the step.
	 *
	 * @return bool False if the values were not accepted.
	 */
	private function create_sponsor( array $raw ): bool {
		$name = isset( $raw['sponsor_name'] ) && is_string( $raw['sponsor_name'] ) ? trim( $raw['sponsor_name'] ) : '';

		if ( '' === $name ) {
			return true;
		}

		$category = isset( $raw['sponsor_category'] ) && is_numeric( $raw['sponsor_category'] ) ? absint( $raw['sponsor_category'] ) : 0;

		return $this->sponsor_service->save(
			0,
			[
				'name'       => $name,
				'status'     => 'active',
				'website'    => isset( $raw['sponsor_website'] ) && is_string( $raw['sponsor_website'] ) ? $raw['sponsor_website'] : '',
				'is_public'  => ! empty( $raw['sponsor_public'] ) ? '1' : '',
				'categories' => $category > 0 ? [ (string) $category ] : [],
			],
			current_user_can( self::CAP_PUBLISH )
		)->ok();
	}

	/**
	 * Creates a draft page with the sponsor grid.
	 *
	 * @param array<mixed> $raw Submitted values of the step.
	 *
	 * @return int Page id, 0 on failure.
	 */
	private function create_page( array $raw ): int {
		$columns = isset( $raw['columns'] ) && is_numeric( $raw['columns'] ) ? max( 1, min( 8, (int) $raw['columns'] ) ) : 4;
		$names   = ! empty( $raw['names'] ) ? 'yes' : 'no';

		$page_id = wp_insert_post(
			[
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => __( 'Our sponsors', 'sponman' ),
				'post_content' => sprintf( "<!-- wp:shortcode -->\n[sponsor_manager columns=\"%d\" names=\"%s\"]\n<!-- /wp:shortcode -->", $columns, $names ),
			]
		);

		return is_int( $page_id ) ? $page_id : 0;
	}

	/**
	 * Keeps the listed keys of the submitted values.
	 *
	 * @param array<mixed> $raw  Submitted values.
	 * @param list<string> $keys Allowed keys.
	 *
	 * @return array<string, mixed>
	 */
	private function only( array $raw, array $keys ): array {
		$values = [];

		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$values[ $key ] = $raw[ $key ];
			}
		}

		return $values;
	}

	/**
	 * Ends the request unless the user has the capability.
	 *
	 * @param string $capability Capability.
	 */
	private function require_capability( string $capability ): void {
		// phpcs:ignore WordPress.WP.Capabilities.Undetermined -- Always one of the constants of this class.
		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sponman' ), '', [ 'response' => 403 ] );
		}
	}

	/**
	 * Address of an admin page, by default of this one.
	 *
	 * @param array<string, int|string> $args Query arguments.
	 */
	private function url( array $args = [] ): string {
		return add_query_arg( $args + [ 'page' => self::SLUG ], admin_url( 'admin.php' ) );
	}

	/**
	 * Redirects and ends the request.
	 *
	 * @param array<string, int|string> $args Query arguments.
	 */
	private function redirect( array $args ): never {
		wp_safe_redirect( $this->url( $args ) );
		exit;
	}
}
