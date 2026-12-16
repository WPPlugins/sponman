<?php
/**
 * REST API.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Rest;

use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\DisplayRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\PublicSponsorRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Frontend\DisplayService;
use SponMan\SponsorManager\Frontend\DisplaySettings;
use SponMan\SponsorManager\Frontend\PublicSponsor;
use SponMan\SponsorManager\Frontend\Shortcodes;
use SponMan\SponsorManager\Models\Category;
use SponMan\SponsorManager\Models\Display;
use SponMan\SponsorManager\Models\Project;
use SponMan\SponsorManager\Models\Sponsor;
use SponMan\SponsorManager\Settings\Settings;
use SponMan\SponsorManager\Sponsors\CategoryService;
use SponMan\SponsorManager\Sponsors\ProjectService;
use SponMan\SponsorManager\Sponsors\SaveResult;
use SponMan\SponsorManager\Sponsors\SponsorOptions;
use SponMan\SponsorManager\Sponsors\SponsorService;
use SponMan\SponsorManager\Sponsors\SponsorStatistics;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Routes below sponsor-manager/v1.
 *
 * The routes below public/ are open to everyone and return the public field list only (PublicSponsor).
 * Every other route needs a signed-in user with the matching plugin capability; WordPress
 * handles the authentication (cookie with REST nonce, or an application password). Routes that
 * change or delete also need the capability to read, because they answer with the entry.
 *
 * Sponsors and statistics are handled here; categories, projects and displays share the
 * generic routes of RestCollection.
 *
 * @phpstan-type Request WP_REST_Request<array<string, mixed>>
 */
final class RestApi {

	public const ROUTE_NAMESPACE = 'sponsor-manager/v1';

	private const CAP_VIEW      = 'sponman_view_sponsors';
	private const CAP_EDIT      = 'sponman_edit_sponsors';
	private const CAP_PUBLISH   = 'sponman_publish_sponsors';
	private const CAP_DELETE    = 'sponman_delete_sponsors';
	private const CAP_DASHBOARD = 'sponman_view_dashboard';
	private const CAP_SETTINGS  = Settings::CAPABILITY;

	private const MAX_PER_PAGE = 100;

	private const SCHEMA = 'http://json-schema.org/draft-04/schema#';

	/**
	 * Constructor.
	 *
	 * @param SponsorRepository       $sponsors         Sponsor repository.
	 * @param SponsorService          $service          Sponsor service.
	 * @param PublicSponsorRepository $published        Published sponsors.
	 * @param CategoryRepository      $categories       Category repository.
	 * @param SponsorStatistics       $statistics       Figures.
	 * @param CategoryService         $category_service Category service.
	 * @param ProjectRepository       $projects         Project repository.
	 * @param ProjectService          $project_service  Project service.
	 * @param DisplayRepository       $displays         Display repository.
	 * @param DisplayService          $display_service  Display service.
	 * @param Settings                $settings         Plugin settings.
	 */
	public function __construct(
		private SponsorRepository $sponsors,
		private SponsorService $service,
		private PublicSponsorRepository $published,
		private CategoryRepository $categories,
		private SponsorStatistics $statistics,
		private CategoryService $category_service,
		private ProjectRepository $projects,
		private ProjectService $project_service,
		private DisplayRepository $displays,
		private DisplayService $display_service,
		private Settings $settings,
	) {}

	/**
	 * The routes with an explanation, for the help page.
	 *
	 * @return array<string, string>
	 */
	public static function overview(): array {
		return [
			'GET public/sponsors'                => __( 'Published sponsors with their public fields. Open to everyone. Filters: category, project, orderby, limit.', 'sponman' ),
			'GET public/sponsors/{id}'           => __( 'One published sponsor with its public fields. Open to everyone.', 'sponman' ),
			'GET, POST sponsors'                 => __( 'List sponsors with all fields, or add one.', 'sponman' ),
			'GET, PATCH, DELETE sponsors/{id}'   => __( 'Read, change or archive one sponsor; DELETE with force=true deletes it for good.', 'sponman' ),
			'GET, POST sponsors/order'           => __( 'Read the order of the sponsors on the website, or save a new one (ids, optionally within one category).', 'sponman' ),
			'GET, POST categories'               => __( 'List categories with their number of sponsors, or add one.', 'sponman' ),
			'GET, PATCH, DELETE categories/{id}' => __( 'Read, change or delete one category.', 'sponman' ),
			'GET, POST projects'                 => __( 'List projects and departments with their number of sponsors, or add one. Filters: type, is_active.', 'sponman' ),
			'GET, PATCH, DELETE projects/{id}'   => __( 'Read, change or delete one project or department.', 'sponman' ),
			'GET, POST displays'                 => __( 'List saved displays, or add one.', 'sponman' ),
			'GET, PATCH, DELETE displays/{id}'   => __( 'Read, change or delete one saved display.', 'sponman' ),
			'GET statistics'                     => __( 'Figures of the dashboard. Filters: year, category, project.', 'sponman' ),
			'GET organization'                   => __( 'Name, logo and contact data of the organization from the settings. Needs the permission to change the settings.', 'sponman' ),
		];
	}

	/**
	 * Registers the hook.
	 */
	public function register(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	/**
	 * Hook: rest_api_init.
	 */
	public function register_routes(): void {
		$id_list = [
			'type'    => 'array',
			'items'   => [
				'type'    => 'integer',
				'minimum' => 1,
			],
			'default' => [],
		];

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/public/sponsors',
			[
				'schema' => [ $this, 'public_sponsor_schema' ],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'public_sponsors' ],
					'permission_callback' => [ $this, 'public_allowed' ],
					'args'                => [
						'category' => $id_list + [ 'description' => 'Only sponsors of these categories (ids).' ],
						'project'  => $id_list + [ 'description' => 'Only sponsors of these projects or departments (ids).' ],
						'orderby'  => [
							'type'    => 'string',
							'enum'    => [ 'order', 'name' ],
							'default' => 'order',
						],
						'limit'    => [
							'type'    => 'integer',
							'minimum' => 0,
							'maximum' => 500,
							'default' => 0,
						],
					],
				],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/public/sponsors/(?P<id>[\d]+)',
			[
				'schema' => [ $this, 'public_sponsor_schema' ],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'public_sponsor' ],
					'permission_callback' => [ $this, 'public_allowed' ],
					'args'                => [
						'id' => [
							'type'    => 'integer',
							'minimum' => 1,
						],
					],
				],
			]
		);

		foreach ( $this->collections() as $collection ) {
			$collection->register_routes();
		}

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/sponsors',
			[
				'schema' => [ $this, 'sponsor_schema' ],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'list_sponsors' ],
					'permission_callback' => fn() => $this->allowed( self::CAP_VIEW ),
					'args'                => [
						'status'   => [
							'type'    => 'string',
							'enum'    => array_merge( [ '' ], array_map( 'strval', array_keys( SponsorOptions::statuses() ) ) ),
							'default' => '',
						],
						'search'   => [
							'type'    => 'string',
							'default' => '',
						],
						'category' => [
							'type'    => 'integer',
							'minimum' => 0,
							'default' => 0,
						],
						'project'  => [
							'type'    => 'integer',
							'minimum' => 0,
							'default' => 0,
						],
						'orderby'  => [
							'type'    => 'string',
							'enum'    => [ 'name', 'status', 'sponsor_since', 'sort_order', 'created_at' ],
							'default' => 'name',
						],
						'order'    => [
							'type'    => 'string',
							'enum'    => [ 'asc', 'desc' ],
							'default' => 'asc',
						],
						'per_page' => [
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => self::MAX_PER_PAGE,
							'default' => 20,
						],
						'page'     => [
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						],
					],
				],
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'create_sponsor' ],
					'permission_callback' => fn() => $this->allowed( self::CAP_VIEW, self::CAP_EDIT ),
					'args'                => $this->sponsor_args(),
				],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/sponsors/(?P<id>[\d]+)',
			[
				'schema' => [ $this, 'sponsor_schema' ],
				'args'   => [
					'id' => [
						'type'    => 'integer',
						'minimum' => 1,
					],
				],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_sponsor' ],
					'permission_callback' => fn() => $this->allowed( self::CAP_VIEW ),
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_sponsor' ],
					'permission_callback' => fn() => $this->allowed( self::CAP_VIEW, self::CAP_EDIT ),
					'args'                => $this->sponsor_args(),
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'delete_sponsor' ],
					'permission_callback' => [ $this, 'delete_allowed' ],
					'args'                => [
						'force' => [
							'type'        => 'boolean',
							'default'     => false,
							'description' => 'False archives the sponsor, true deletes it for good.',
						],
					],
				],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/sponsors/order',
			[
				'args' => [
					'category' => [
						'type'        => 'integer',
						'minimum'     => 0,
						'default'     => 0,
						'description' => 'Only the sponsors of this category change places; 0 for all sponsors.',
					],
				],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_order' ],
					'permission_callback' => fn() => $this->allowed( self::CAP_VIEW ),
				],
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'save_order' ],
					'permission_callback' => fn() => $this->allowed( self::CAP_VIEW, self::CAP_EDIT ),
					'args'                => [
						'ids' => [
							'type'        => 'array',
							'required'    => true,
							'maxItems'    => SponsorService::ORDER_LIMIT,
							'items'       => [
								'type'    => 'integer',
								'minimum' => 1,
							],
							'description' => 'Sponsor ids in the new order. Sponsors that are missing keep their place behind them.',
						],
					],
				],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/organization',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'organization' ],
				'permission_callback' => fn() => $this->allowed( self::CAP_SETTINGS ),
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/statistics',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'statistics' ],
				'permission_callback' => fn() => $this->allowed( self::CAP_DASHBOARD ),
				'args'                => [
					'year'     => [
						'type'    => 'integer',
						'minimum' => 1970,
						'maximum' => 2200,
					],
					'category' => [
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					],
					'project'  => [
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					],
				],
			]
		);
	}

	/**
	 * Permission check of DELETE sponsors/{id}, with the same rules as the admin page: archiving
	 * needs the capability to edit, deleting for good the capability to delete. Deleting a sponsor
	 * that is not archived yet archives it on the way and therefore needs both.
	 *
	 * @param Request $request Request.
	 *
	 * @return true|WP_Error
	 */
	public function delete_allowed( WP_REST_Request $request ) {
		// The same test as in delete_sponsor(); WordPress has applied the boolean type of the argument by now.
		if ( true !== $request['force'] ) {
			return $this->allowed( self::CAP_VIEW, self::CAP_EDIT );
		}

		$allowed = $this->allowed( self::CAP_VIEW, self::CAP_DELETE );

		if ( true !== $allowed ) {
			return $allowed;
		}

		$sponsor = $this->sponsors->find( is_numeric( $request['id'] ) ? absint( $request['id'] ) : 0 );

		// An unknown sponsor is answered by the callback with 404.
		return null === $sponsor || SponsorOptions::STATUS_ARCHIVED === $sponsor->status ? true : $this->allowed( self::CAP_EDIT );
	}

	/**
	 * Permission check of the public route.
	 */
	public function public_allowed(): bool {
		/**
		 * Filters whether the public REST route with the published sponsors is available.
		 *
		 * @param bool $enabled Default true.
		 */
		return true === apply_filters( 'sponman_rest_public_enabled', true );
	}

	/**
	 * GET public/sponsors.
	 *
	 * @param Request $request Request.
	 */
	public function public_sponsors( WP_REST_Request $request ): WP_REST_Response {
		$category_ids = $this->ids( $request['category'] );
		$project_ids  = $this->ids( $request['project'] );

		$sponsors = $this->published->find(
			[
				'category_ids' => [] !== $category_ids ? $category_ids : null,
				'project_ids'  => [] !== $project_ids ? $project_ids : null,
				'orderby'      => 'name' === $request['orderby'] ? 'name' : 'order',
				'limit'        => is_numeric( $request['limit'] ) ? (int) $request['limit'] : 0,
			]
		);

		$names = $this->category_names();
		$items = [];
		foreach ( $sponsors as $sponsor ) {
			$items[] = $this->public_data( $sponsor, $names );
		}

		return new WP_REST_Response( $items );
	}

	/**
	 * GET public/sponsors/{id}. Unpublished and archived sponsors are reported as unknown.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function public_sponsor( WP_REST_Request $request ) {
		$id    = is_numeric( $request['id'] ) ? absint( $request['id'] ) : 0;
		$found = $id > 0 ? $this->published->find( [ 'ids' => [ $id ] ] ) : [];

		return [] === $found ? $this->not_found() : new WP_REST_Response( $this->public_data( $found[0], $this->category_names() ) );
	}

	/**
	 * JSON schema of a sponsor on the public routes.
	 *
	 * @return array<string, mixed>
	 */
	public function public_sponsor_schema(): array {
		return [
			'$schema'    => self::SCHEMA,
			'title'      => 'sponman-public-sponsor',
			'type'       => 'object',
			'properties' => [
				'id'          => [ 'type' => 'integer' ],
				'name'        => [ 'type' => 'string' ],
				'website'     => [ 'type' => 'string' ],
				'description' => [
					'type'        => 'string',
					'description' => 'Public description as HTML.',
				],
				'logo'        => $this->logo_schema(),
				'categories'  => [
					'type'  => 'array',
					'items' => [
						'type'       => 'object',
						'properties' => [
							'id'   => [ 'type' => 'integer' ],
							'name' => [ 'type' => 'string' ],
						],
					],
				],
			],
		];
	}

	/**
	 * JSON schema of a sponsor on the internal routes.
	 *
	 * @return array<string, mixed>
	 */
	public function sponsor_schema(): array {
		return [
			'$schema'    => self::SCHEMA,
			'title'      => 'sponman-sponsor',
			'type'       => 'object',
			'properties' => [
				'id' => [
					'type'     => 'integer',
					'readonly' => true,
				],
			] + $this->sponsor_args() + [
				'logo'       => $this->logo_schema() + [ 'readonly' => true ],
				'created_at' => [
					'type'        => 'string',
					'description' => 'UTC.',
					'readonly'    => true,
				],
				'updated_at' => [
					'type'        => 'string',
					'description' => 'UTC.',
					'readonly'    => true,
				],
			],
		];
	}

	/**
	 * GET sponsors.
	 *
	 * @param Request $request Request.
	 */
	public function list_sponsors( WP_REST_Request $request ): WP_REST_Response {
		$per_page = max( 1, min( self::MAX_PER_PAGE, is_numeric( $request['per_page'] ) ? (int) $request['per_page'] : 20 ) );

		$found = $this->sponsors->search(
			[
				'status'      => is_string( $request['status'] ) ? $request['status'] : '',
				'search'      => is_string( $request['search'] ) ? sanitize_text_field( $request['search'] ) : '',
				'category_id' => is_numeric( $request['category'] ) ? absint( $request['category'] ) : 0,
				'project_id'  => is_numeric( $request['project'] ) ? absint( $request['project'] ) : 0,
				'orderby'     => is_string( $request['orderby'] ) ? $request['orderby'] : 'name',
				'order'       => 'desc' === $request['order'] ? 'desc' : 'asc',
				'per_page'    => $per_page,
				'page'        => max( 1, is_numeric( $request['page'] ) ? (int) $request['page'] : 1 ),
			]
		);

		$response = new WP_REST_Response( array_map( fn( Sponsor $sponsor ): array => $this->sponsor_data( $sponsor ), $found['items'] ) );
		$response->header( 'X-WP-Total', (string) $found['total'] );
		$response->header( 'X-WP-TotalPages', (string) (int) ceil( $found['total'] / $per_page ) );

		return $response;
	}

	/**
	 * GET sponsors/{id}.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_sponsor( WP_REST_Request $request ) {
		$sponsor = $this->sponsors->find( is_numeric( $request['id'] ) ? absint( $request['id'] ) : 0 );

		return null === $sponsor ? $this->not_found() : new WP_REST_Response( $this->sponsor_data( $sponsor ) );
	}

	/**
	 * POST sponsors.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_sponsor( WP_REST_Request $request ) {
		return $this->save( 0, $this->service->defaults(), $request );
	}

	/**
	 * POST, PUT, PATCH sponsors/{id}. Fields that are not sent keep their value.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_sponsor( WP_REST_Request $request ) {
		$sponsor = $this->sponsors->find( is_numeric( $request['id'] ) ? absint( $request['id'] ) : 0 );

		return null === $sponsor ? $this->not_found() : $this->save( $sponsor->id, $this->service->form_values( $sponsor ), $request );
	}

	/**
	 * DELETE sponsors/{id}. Archives the sponsor; with force it is deleted for good.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_sponsor( WP_REST_Request $request ) {
		$sponsor = $this->sponsors->find( is_numeric( $request['id'] ) ? absint( $request['id'] ) : 0 );

		if ( null === $sponsor ) {
			return $this->not_found();
		}

		$archived = SponsorOptions::STATUS_ARCHIVED === $sponsor->status;
		$failed   = new WP_Error( 'sponman_delete_failed', __( 'The sponsor could not be deleted.', 'sponman' ), [ 'status' => 500 ] );

		if ( true !== $request['force'] ) {
			if ( ! $archived && ! $this->service->archive( $sponsor->id ) ) {
				return $failed;
			}

			$current = $this->sponsors->find( $sponsor->id );

			return new WP_REST_Response(
				[
					'deleted'  => false,
					'archived' => true,
					'sponsor'  => null !== $current ? $this->sponsor_data( $current ) : null,
				]
			);
		}

		$previous = $this->sponsor_data( $sponsor );

		// The service deletes archived sponsors only, as the admin page does.
		if ( ( ! $archived && ! $this->service->archive( $sponsor->id ) ) || ! $this->service->delete( $sponsor->id ) ) {
			return $failed;
		}

		return new WP_REST_Response(
			[
				'deleted'  => true,
				'archived' => false,
				'previous' => $previous,
			]
		);
	}

	/**
	 * GET statistics.
	 *
	 * @param Request $request Request.
	 */
	public function statistics( WP_REST_Request $request ): WP_REST_Response {
		$year     = is_numeric( $request['year'] ) ? (int) $request['year'] : (int) wp_date( 'Y' );
		$category = is_numeric( $request['category'] ) ? absint( $request['category'] ) : 0;
		$project  = is_numeric( $request['project'] ) ? absint( $request['project'] ) : 0;

		return new WP_REST_Response(
			[
				'year'     => $year,
				'figures'  => $this->statistics->figures( $year, $category, $project ),
				'months'   => $this->statistics->months( $year, $category, $project ),
				'statuses' => $this->statistics->statuses( $category, $project ),
			]
		);
	}

	/**
	 * GET sponsors/order: the ids of the sponsors that are not archived, in the order of the website.
	 *
	 * @param Request $request Request.
	 */
	public function get_order( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( $this->order_data( $this->order_category( $request ), null ) );
	}

	/**
	 * POST sponsors/order: stores a new order, with the same rules as the order view of the admin page.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_order( WP_REST_Request $request ) {
		$category = $this->order_category( $request );

		if ( $category > 0 && null === $this->categories->find( $category ) ) {
			return new WP_Error( 'sponman_not_found', __( 'This entry no longer exists.', 'sponman' ), [ 'status' => 404 ] );
		}

		$changed = $this->service->reorder( $this->ids( $request['ids'] ), $category );

		if ( $changed < 0 ) {
			return new WP_Error( 'sponman_too_many', __( 'There are too many sponsors to put them in order at once.', 'sponman' ), [ 'status' => 400 ] );
		}

		return new WP_REST_Response( $this->order_data( $category, $changed ) );
	}

	/**
	 * GET organization: the data of the organization from the settings.
	 */
	public function organization(): WP_REST_Response {
		$settings = $this->settings->all();

		return new WP_REST_Response(
			[
				'name'           => $this->settings->organization_name(),
				'type'           => $settings['organization_type'],
				'logo'           => $this->logo( $settings['organization_logo_id'] ),
				'email'          => $settings['organization_email'],
				'phone'          => $settings['organization_phone'],
				'website'        => $settings['organization_website'],
				'address'        => $settings['organization_address'],
				'contact_button' => [
					'target' => $this->settings->contact_button_target(),
					'label'  => $settings['contact_button_label'],
				],
				'currency'       => $settings['currency'],
			]
		);
	}

	/**
	 * The category of an order request.
	 *
	 * @param Request $request Request.
	 */
	private function order_category( WP_REST_Request $request ): int {
		return is_numeric( $request['category'] ) ? absint( $request['category'] ) : 0;
	}

	/**
	 * The current order.
	 *
	 * @param int      $category Category the order is limited to, 0 for all sponsors.
	 * @param int|null $changed  Number of sponsors that changed their position, null when nothing was saved.
	 *
	 * @return array<string, mixed>
	 */
	private function order_data( int $category, ?int $changed ): array {
		$data = [
			'category' => $category,
			'ids'      => array_map( static fn( Sponsor $sponsor ): int => $sponsor->id, $this->service->ordered( $category ) ),
		];

		return null === $changed ? $data : [ 'changed' => $changed ] + $data;
	}

	/**
	 * The routes for categories, projects and displays.
	 *
	 * @return list<RestCollection>
	 */
	private function collections(): array {
		$slug = [
			'type'        => 'string',
			'description' => 'Short name used in shortcodes. Derived from the name if empty.',
		];

		$categories = new RestCollection(
			'categories',
			'sponman-category',
			[
				'view'   => self::CAP_VIEW,
				'edit'   => self::CAP_EDIT,
				'delete' => self::CAP_DELETE,
			],
			[
				'name'        => [ 'type' => 'string' ],
				'slug'        => $slug,
				'description' => [ 'type' => 'string' ],
				'color'       => [
					'type'        => 'string',
					'description' => 'Color as #rrggbb.',
				],
				'sort_order'  => [ 'type' => 'integer' ],
			],
			[
				'sponsor_count' => [
					'type'        => 'integer',
					'description' => 'Sponsors assigned, archived ones excluded.',
				],
			],
			function (): array {
				$counts = $this->categories->sponsor_counts();

				return array_map( fn( Category $category ): array => $this->category_data( $category, $counts ), $this->categories->all() );
			},
			function ( int $id ): ?array {
				$category = $this->categories->find( $id );

				return null !== $category ? $this->category_data( $category ) : null;
			},
			fn(): array => $this->category_service->defaults(),
			fn( int $id, array $raw ): SaveResult => $this->category_service->save( $id, $raw ),
			fn( int $id ): bool => $this->category_service->delete( $id )
		);

		$projects = new RestCollection(
			'projects',
			'sponman-project',
			[
				'view'   => self::CAP_VIEW,
				'edit'   => self::CAP_EDIT,
				'delete' => self::CAP_DELETE,
			],
			[
				'type'        => [
					'type' => 'string',
					'enum' => [ Project::TYPE_PROJECT, Project::TYPE_DEPARTMENT ],
				],
				'name'        => [ 'type' => 'string' ],
				'slug'        => $slug,
				'description' => [ 'type' => 'string' ],
				'is_active'   => [
					'type'        => 'boolean',
					'description' => 'Offered for new assignments.',
				],
				'sort_order'  => [ 'type' => 'integer' ],
				'is_public'   => [
					'type'        => 'boolean',
					'description' => 'The name may appear as a heading on the website.',
				],
			],
			[
				'sponsor_count' => [
					'type'        => 'integer',
					'description' => 'Sponsors assigned, archived ones excluded.',
				],
			],
			function ( WP_REST_Request $request ): array {
				$counts = $this->projects->sponsor_counts();
				$type   = is_string( $request['type'] ) ? $request['type'] : '';
				$active = $request->has_param( 'is_active' ) ? in_array( $request['is_active'], [ true, 1, '1', 'true' ], true ) : null;
				$items  = [];

				foreach ( $this->projects->all() as $project ) {
					if ( ( '' === $type || $type === $project->type ) && ( null === $active || $active === $project->is_active ) ) {
						$items[] = $this->project_data( $project, $counts );
					}
				}

				return $items;
			},
			function ( int $id ): ?array {
				$project = $this->projects->find( $id );

				return null !== $project ? $this->project_data( $project ) : null;
			},
			fn(): array => $this->project_service->defaults(),
			fn( int $id, array $raw ): SaveResult => $this->project_service->save( $id, $raw ),
			fn( int $id ): bool => $this->project_service->delete( $id ),
			[
				'type'      => [
					'type'        => 'string',
					'enum'        => [ '', Project::TYPE_PROJECT, Project::TYPE_DEPARTMENT ],
					'default'     => '',
					'description' => 'Only projects or only departments.',
				],
				'is_active' => [
					'type'        => 'boolean',
					'description' => 'Only entries that are, or are not, offered for new assignments.',
				],
			]
		);

		// Displays decide what appears on the website, so they need the same capability as their admin page.
		$displays = new RestCollection(
			'displays',
			'sponman-display',
			[
				'view'   => self::CAP_PUBLISH,
				'edit'   => self::CAP_PUBLISH,
				'delete' => self::CAP_PUBLISH,
			],
			[
				'name'     => [ 'type' => 'string' ],
				'slug'     => $slug,
				'settings' => [
					'type'        => 'object',
					'description' => 'Selection, layout and design. Keys that are not sent keep their value; invalid values are ignored.',
				],
			],
			[
				'shortcode' => [ 'type' => 'string' ],
			],
			fn(): array => array_map( fn( Display $display ): array => $this->display_data( $display ), $this->displays->all() ),
			function ( int $id ): ?array {
				$display = $this->displays->find( $id );

				return null !== $display ? $this->display_data( $display ) : null;
			},
			fn(): array => $this->display_data_from( 0, $this->display_service->defaults() ),
			function ( int $id, array $raw ): SaveResult {
				$settings = isset( $raw['settings'] ) && is_array( $raw['settings'] ) ? $raw['settings'] : [];

				// The admin form sends a checkbox next to each color; here a color that is set counts as switched on.
				foreach ( [ 'background', 'border' ] as $color ) {
					$settings[ $color . '_enabled' ] = isset( $settings[ $color ] ) && is_string( $settings[ $color ] ) && '' !== $settings[ $color ];
				}

				$raw['settings'] = $settings;

				return $this->display_service->save( $id, $raw );
			},
			fn( int $id ): bool => $this->display_service->delete( $id )
		);

		return [ $categories, $projects, $displays ];
	}

	/**
	 * A category for signed-in users.
	 *
	 * @param Category             $category Category.
	 * @param array<int, int>|null $counts   Sponsors per category id; null looks them up.
	 *
	 * @return array<string, mixed>
	 */
	private function category_data( Category $category, ?array $counts = null ): array {
		$counts ??= $this->categories->sponsor_counts();

		return [ 'id' => $category->id ] + $this->category_service->form_values( $category ) + [ 'sponsor_count' => $counts[ $category->id ] ?? 0 ];
	}

	/**
	 * A project or department for signed-in users.
	 *
	 * @param Project              $project Project or department.
	 * @param array<int, int>|null $counts  Sponsors per project id; null looks them up.
	 *
	 * @return array<string, mixed>
	 */
	private function project_data( Project $project, ?array $counts = null ): array {
		$counts ??= $this->projects->sponsor_counts();

		return [ 'id' => $project->id ] + $this->project_service->form_values( $project ) + [ 'sponsor_count' => $counts[ $project->id ] ?? 0 ];
	}

	/**
	 * A saved display for signed-in users.
	 *
	 * @param Display $display Display.
	 *
	 * @return array<string, mixed>
	 */
	private function display_data( Display $display ): array {
		return $this->display_data_from( $display->id, $this->display_service->form_values( $display ) );
	}

	/**
	 * The response fields of a display. The selections by short name and by sponsor id belong to
	 * shortcode attributes; saved displays never store them.
	 *
	 * @param int                                                               $id     Display id, 0 for the values of a new display.
	 * @param array{name: string, slug: string, settings: array<string, mixed>} $values Form values.
	 *
	 * @return array<string, mixed>
	 */
	private function display_data_from( int $id, array $values ): array {
		$settings = $values['settings'];
		unset( $settings['ids'], $settings['categories'], $settings['projects'] );

		return [
			'id'        => $id,
			'name'      => $values['name'],
			'slug'      => $values['slug'],
			'settings'  => $settings,
			'shortcode' => '' !== $values['slug'] ? sprintf( '[%1$s display="%2$s"]', Shortcodes::LIST, $values['slug'] ) : '',
		];
	}

	/**
	 * Names of all categories by id.
	 *
	 * @return array<int, string>
	 */
	private function category_names(): array {
		$names = [];
		foreach ( $this->categories->all() as $category ) {
			$names[ $category->id ] = $category->name;
		}

		return $names;
	}

	/**
	 * The public representation of a sponsor: the explicit public field list.
	 *
	 * @param PublicSponsor      $sponsor Published sponsor.
	 * @param array<int, string> $names   Category names by id.
	 *
	 * @return array<array-key, mixed>
	 */
	private function public_data( PublicSponsor $sponsor, array $names ): array {
		$categories = [];
		foreach ( $sponsor->category_ids as $category_id ) {
			if ( isset( $names[ $category_id ] ) ) {
				$categories[] = [
					'id'   => $category_id,
					'name' => $names[ $category_id ],
				];
			}
		}

		$data = [
			'id'          => $sponsor->id,
			'name'        => $sponsor->name,
			'website'     => $sponsor->website,
			'description' => $sponsor->description,
			'logo'        => $this->logo( $sponsor->logo_id ),
			'categories'  => $categories,
		];

		/**
		 * Filters the data of one sponsor in the public REST response.
		 *
		 * Everything returned here is visible to everyone.
		 *
		 * @param array<string, mixed> $data    Public data.
		 * @param PublicSponsor        $sponsor Published sponsor.
		 */
		$filtered = apply_filters( 'sponman_public_sponsor_data', $data, $sponsor );

		return is_array( $filtered ) ? $filtered : $data;
	}

	/**
	 * JSON schema of a logo.
	 *
	 * @return array<string, mixed>
	 */
	private function logo_schema(): array {
		return [
			'type'        => [ 'object', 'null' ],
			'description' => 'Null without a logo.',
			'properties'  => [
				'url'    => [ 'type' => 'string' ],
				'width'  => [ 'type' => 'integer' ],
				'height' => [ 'type' => 'integer' ],
				'alt'    => [ 'type' => 'string' ],
			],
		];
	}

	/**
	 * Whether the current user has every capability given; the error tells apart "not signed in" and "not allowed".
	 *
	 * Routes that change or delete name the capability to read as well: their response carries the
	 * internal data of the entry, which must not reach a user who may not read it.
	 *
	 * @param string ...$capabilities Plugin capabilities.
	 *
	 * @return true|WP_Error
	 */
	private function allowed( string ...$capabilities ) {
		$missing = false;

		foreach ( $capabilities as $capability ) {
			// phpcs:ignore WordPress.WP.Capabilities.Undetermined -- Always one of the CAP_ constants of this class.
			$missing = $missing || ! current_user_can( $capability );
		}

		if ( ! $missing ) {
			return true;
		}

		return new WP_Error( 'sponman_forbidden', __( 'You are not allowed to do this.', 'sponman' ), [ 'status' => rest_authorization_required_code() ] );
	}

	/**
	 * Validates and saves through the same service as the admin form.
	 *
	 * @param int                  $id      Sponsor id, 0 for a new sponsor.
	 * @param array<string, mixed> $base    Values to start from.
	 * @param Request              $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	private function save( int $id, array $base, WP_REST_Request $request ) {
		$raw = $base;

		// Only known fields are taken over; has_param() is false for fields the client did not send.
		foreach ( array_keys( $this->sponsor_args() ) as $field ) {
			if ( $request->has_param( $field ) ) {
				$raw[ $field ] = $request[ $field ];
			}
		}

		$result = $this->service->save( $id, $raw, current_user_can( self::CAP_PUBLISH ) );

		if ( ! $result->ok() ) {
			return new WP_Error(
				'sponman_invalid',
				__( 'The sponsor could not be saved. Please check the values.', 'sponman' ),
				[
					'status' => 400,
					'errors' => $result->errors,
				]
			);
		}

		$sponsor = $this->sponsors->find( $result->id );

		if ( null === $sponsor ) {
			return $this->not_found();
		}

		$response = new WP_REST_Response( $this->sponsor_data( $sponsor ), 0 === $id ? 201 : 200 );

		if ( 0 === $id ) {
			$response->header( 'Location', rest_url( self::ROUTE_NAMESPACE . '/sponsors/' . $sponsor->id ) );
		}

		return $response;
	}

	/**
	 * Fields a client may send for a sponsor. Cleaning and validation happen in SponsorService.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function sponsor_args(): array {
		$args = [];

		foreach ( $this->service->defaults() as $field => $default ) {
			$args[ $field ] = match ( true ) {
				is_bool( $default )  => [ 'type' => 'boolean' ],
				is_int( $default )   => [ 'type' => 'integer' ],
				is_array( $default ) => [
					'type'  => 'array',
					'items' => [ 'type' => 'integer' ],
				],
				default              => [ 'type' => 'string' ],
			};
		}

		return $args;
	}

	/**
	 * Internal representation of a sponsor, for signed-in users with access to the sponsor list.
	 *
	 * @param Sponsor $sponsor Sponsor.
	 *
	 * @return array<string, mixed>
	 */
	private function sponsor_data( Sponsor $sponsor ): array {
		return [ 'id' => $sponsor->id ] + $this->service->form_values( $sponsor ) + [
			'logo'       => $this->logo( $sponsor->logo_id ),
			'created_at' => $sponsor->created_at,
			'updated_at' => $sponsor->updated_at,
		];
	}

	/**
	 * Address and size of a logo.
	 *
	 * @param int $logo_id Attachment id.
	 *
	 * @return array{url: string, width: int, height: int, alt: string}|null
	 */
	private function logo( int $logo_id ): ?array {
		$image = $logo_id > 0 ? wp_get_attachment_image_src( $logo_id, 'medium' ) : false;

		if ( ! is_array( $image ) ) {
			return null;
		}

		$alt = get_post_meta( $logo_id, '_wp_attachment_image_alt', true );

		return [
			'url'    => $image[0],
			'width'  => (int) $image[1],
			'height' => (int) $image[2],
			'alt'    => is_string( $alt ) ? $alt : '',
		];
	}

	/**
	 * Positive, unique ids from a request value.
	 *
	 * @param mixed $value Request value.
	 *
	 * @return list<int>
	 */
	private function ids( mixed $value ): array {
		$ids = is_array( $value ) ? array_map( static fn( $id ): int => is_numeric( $id ) ? absint( $id ) : 0, $value ) : [];

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Error for an unknown sponsor.
	 */
	private function not_found(): WP_Error {
		return new WP_Error( 'sponman_not_found', __( 'This sponsor no longer exists.', 'sponman' ), [ 'status' => 404 ] );
	}
}
