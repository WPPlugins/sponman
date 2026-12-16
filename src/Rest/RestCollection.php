<?php
/**
 * REST routes of a simple collection.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Rest;

use Closure;
use SponMan\SponsorManager\Sponsors\SaveResult;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * The routes <base> and <base>/{id} for categories, projects and displays: list, read, create,
 * change and delete. Every route needs a signed-in user with the capability given for it.
 *
 * Reading and writing go through closures, so the same services validate and save as on the
 * admin pages.
 *
 * @phpstan-type Request WP_REST_Request<array<string, mixed>>
 */
final class RestCollection {

	/**
	 * Constructor.
	 *
	 * @param string                                            $base       Route base, e.g. "categories".
	 * @param string                                            $title      Schema title, e.g. "sponman-category".
	 * @param array{view: string, edit: string, delete: string} $caps  Capability per kind of request.
	 * @param array<string, array<string, mixed>>               $properties Fields a client may send, as JSON schema.
	 * @param array<string, array<string, mixed>>               $read_only  Further fields of the response, as JSON schema.
	 * @param Closure(Request): list<array<string, mixed>>      $all        Entries matching the filters of the request; each with "id" and its fields.
	 * @param Closure(int): (array<string, mixed>|null)         $find       One entry, null if it does not exist.
	 * @param Closure(): array<string, mixed>                   $defaults   Field values of a new entry.
	 * @param Closure(int, array<string, mixed>): SaveResult    $save     Validates and saves; id 0 creates.
	 * @param Closure(int): bool                                $delete     Deletes an entry.
	 * @param array<string, array<string, mixed>>               $filters    Query parameters of the list, as JSON schema.
	 */
	public function __construct(
		private string $base,
		private string $title,
		private array $caps,
		private array $properties,
		private array $read_only,
		private Closure $all,
		private Closure $find,
		private Closure $defaults,
		private Closure $save,
		private Closure $delete,
		private array $filters = [],
	) {}

	/**
	 * Registers the routes. Call on rest_api_init.
	 */
	public function register_routes(): void {
		register_rest_route(
			RestApi::ROUTE_NAMESPACE,
			'/' . $this->base,
			[
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'list_items' ],
					'permission_callback' => fn() => $this->allowed( $this->caps['view'] ),
					'args'                => $this->filters,
				],
				[
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'create_item' ],
					'permission_callback' => fn() => $this->allowed( $this->caps['view'], $this->caps['edit'] ),
					'args'                => $this->properties,
				],
				'schema' => [ $this, 'schema' ],
			]
		);

		register_rest_route(
			RestApi::ROUTE_NAMESPACE,
			'/' . $this->base . '/(?P<id>[\d]+)',
			[
				'args'   => [
					'id' => [
						'type'    => 'integer',
						'minimum' => 1,
					],
				],
				[
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_item' ],
					'permission_callback' => fn() => $this->allowed( $this->caps['view'] ),
				],
				[
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => [ $this, 'update_item' ],
					'permission_callback' => fn() => $this->allowed( $this->caps['view'], $this->caps['edit'] ),
					'args'                => $this->properties,
				],
				[
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => [ $this, 'delete_item' ],
					'permission_callback' => fn() => $this->allowed( $this->caps['view'], $this->caps['delete'] ),
				],
				'schema' => [ $this, 'schema' ],
			]
		);
	}

	/**
	 * JSON schema of one entry, shown by WordPress for OPTIONS requests.
	 *
	 * @return array<string, mixed>
	 */
	public function schema(): array {
		return [
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => $this->title,
			'type'       => 'object',
			'properties' => [
				'id' => [
					'type'     => 'integer',
					'readonly' => true,
				],
			] + $this->properties + array_map(
				static fn( array $property ): array => $property + [ 'readonly' => true ],
				$this->read_only
			),
		];
	}

	/**
	 * GET <base>.
	 *
	 * @param Request $request Request.
	 */
	public function list_items( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response( ( $this->all )( $request ) );
	}

	/**
	 * GET <base>/{id}.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_item( WP_REST_Request $request ) {
		$item = ( $this->find )( $this->id( $request ) );

		return null === $item ? $this->not_found() : new WP_REST_Response( $item );
	}

	/**
	 * POST <base>.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_item( WP_REST_Request $request ) {
		return $this->save( 0, ( $this->defaults )(), $request );
	}

	/**
	 * POST, PUT, PATCH <base>/{id}. Fields that are not sent keep their value.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_item( WP_REST_Request $request ) {
		$id   = $this->id( $request );
		$item = ( $this->find )( $id );

		return null === $item ? $this->not_found() : $this->save( $id, $item, $request );
	}

	/**
	 * DELETE <base>/{id}.
	 *
	 * @param Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_item( WP_REST_Request $request ) {
		$id   = $this->id( $request );
		$item = ( $this->find )( $id );

		if ( null === $item ) {
			return $this->not_found();
		}

		if ( ! ( $this->delete )( $id ) ) {
			return new WP_Error( 'sponman_delete_failed', __( 'The entry could not be deleted.', 'sponman' ), [ 'status' => 500 ] );
		}

		return new WP_REST_Response(
			[
				'deleted'  => true,
				'previous' => $item,
			]
		);
	}

	/**
	 * Validates and saves through the same service as the admin form.
	 *
	 * @param int                  $id      Entry id, 0 for a new entry.
	 * @param array<string, mixed> $base    Values to start from.
	 * @param Request              $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	private function save( int $id, array $base, WP_REST_Request $request ) {
		$raw = [];

		// Only known fields are taken over; has_param() is false for fields the client did not send.
		foreach ( array_keys( $this->properties ) as $field ) {
			$raw[ $field ] = $base[ $field ] ?? null;

			if ( ! $request->has_param( $field ) ) {
				continue;
			}

			$value = $request[ $field ];

			// Objects such as the settings of a display are changed key by key.
			$raw[ $field ] = is_array( $value ) && is_array( $raw[ $field ] ) && 'object' === ( $this->properties[ $field ]['type'] ?? '' )
				? array_merge( $raw[ $field ], $value )
				: $value;
		}

		$result = ( $this->save )( $id, $raw );

		if ( ! $result->ok() ) {
			return new WP_Error(
				'sponman_invalid',
				__( 'The entry could not be saved. Please check the values.', 'sponman' ),
				[
					'status' => 400,
					'errors' => $result->errors,
				]
			);
		}

		$item = ( $this->find )( $result->id );

		if ( null === $item ) {
			return $this->not_found();
		}

		$response = new WP_REST_Response( $item, 0 === $id ? 201 : 200 );

		if ( 0 === $id ) {
			$response->header( 'Location', rest_url( RestApi::ROUTE_NAMESPACE . '/' . $this->base . '/' . $result->id ) );
		}

		return $response;
	}

	/**
	 * Whether the current user has every capability given; the error tells apart "not signed in" and "not allowed".
	 *
	 * Changing and deleting need the capability to read as well, because the response carries the entry.
	 *
	 * @param string ...$capabilities Plugin capabilities.
	 *
	 * @return true|WP_Error
	 */
	private function allowed( string ...$capabilities ) {
		$missing = false;

		foreach ( $capabilities as $capability ) {
			// phpcs:ignore WordPress.WP.Capabilities.Undetermined -- Always plugin capabilities handed to the constructor.
			$missing = $missing || ! current_user_can( $capability );
		}

		if ( ! $missing ) {
			return true;
		}

		return new WP_Error( 'sponman_forbidden', __( 'You are not allowed to do this.', 'sponman' ), [ 'status' => rest_authorization_required_code() ] );
	}

	/**
	 * The id from the route.
	 *
	 * @param Request $request Request.
	 */
	private function id( WP_REST_Request $request ): int {
		return is_numeric( $request['id'] ) ? absint( $request['id'] ) : 0;
	}

	/**
	 * Error for an unknown entry.
	 */
	private function not_found(): WP_Error {
		return new WP_Error( 'sponman_not_found', __( 'This entry no longer exists.', 'sponman' ), [ 'status' => 404 ] );
	}
}
