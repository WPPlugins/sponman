<?php
/**
 * Sponsor service.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Sponsors;

use DateTimeImmutable;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Models\Sponsor;

/**
 * Validates and saves sponsors, and archives, restores and deletes them.
 */
final class SponsorService {

	/**
	 * Single-line text fields with their maximum length.
	 */
	private const TEXT_FIELDS = [
		'sponsor_number' => 50,
		'name'           => 255,
		'legal_form'     => 100,
		'industry'       => 191,
		'street'         => 255,
		'postal_code'    => 20,
		'city'           => 191,
		'phone'          => 50,
		'email'          => 191,
		'website'        => 255,
	];

	/**
	 * Constructor.
	 *
	 * @param SponsorRepository  $sponsors   Sponsor repository.
	 * @param CategoryRepository $categories Category repository.
	 * @param ProjectRepository  $projects   Project repository.
	 */
	public function __construct( private SponsorRepository $sponsors, private CategoryRepository $categories, private ProjectRepository $projects ) {}

	/**
	 * Form values for a new sponsor.
	 *
	 * @return array<string, mixed>
	 */
	public function defaults(): array {
		return [
			'sponsor_number'     => '',
			'name'               => '',
			'legal_form'         => '',
			'sponsor_type'       => 'company',
			'industry'           => '',
			'status'             => SponsorOptions::STATUS_ACTIVE,
			'street'             => '',
			'postal_code'        => '',
			'city'               => '',
			'country'            => '',
			'phone'              => '',
			'email'              => '',
			'website'            => '',
			'logo_id'            => 0,
			'description'        => '',
			'internal_notes'     => '',
			'owner_user_id'      => 0,
			'first_contact_date' => '',
			'sponsor_since'      => '',
			'sort_order'         => 0,
			'is_public'          => false,
			'categories'         => [],
			'projects'           => [],
		];
	}

	/**
	 * Form values of an existing sponsor.
	 *
	 * @param Sponsor $sponsor Sponsor.
	 *
	 * @return array<string, mixed>
	 */
	public function form_values( Sponsor $sponsor ): array {
		return [
			'sponsor_number'     => $sponsor->sponsor_number,
			'name'               => $sponsor->name,
			'legal_form'         => $sponsor->legal_form,
			'sponsor_type'       => $sponsor->sponsor_type,
			'industry'           => $sponsor->industry,
			'status'             => $sponsor->status,
			'street'             => $sponsor->street,
			'postal_code'        => $sponsor->postal_code,
			'city'               => $sponsor->city,
			'country'            => $sponsor->country,
			'phone'              => $sponsor->phone,
			'email'              => $sponsor->email,
			'website'            => $sponsor->website,
			'logo_id'            => $sponsor->logo_id,
			'description'        => $sponsor->description,
			'internal_notes'     => $sponsor->internal_notes,
			'owner_user_id'      => $sponsor->owner_user_id,
			'first_contact_date' => $sponsor->first_contact_date,
			'sponsor_since'      => $sponsor->sponsor_since,
			'sort_order'         => $sponsor->sort_order,
			'is_public'          => $sponsor->is_public,
			'categories'         => $this->sponsors->category_ids( $sponsor->id ),
			'projects'           => $this->sponsors->project_ids( $sponsor->id ),
		];
	}

	/**
	 * Validates the submitted values and creates or updates the sponsor.
	 *
	 * @param int                  $id          Sponsor id, 0 to create a new one.
	 * @param array<string, mixed> $raw         Unslashed form values.
	 * @param bool                 $can_publish Whether the user may change the public visibility.
	 * @param bool                 $persist     False to only validate: the result then has no id, and no errors if the values are fine.
	 */
	public function save( int $id, array $raw, bool $can_publish, bool $persist = true ): SaveResult {
		$existing = $id > 0 ? $this->sponsors->find( $id ) : null;

		if ( $id > 0 && null === $existing ) {
			return new SaveResult( 0, [ 'general' => __( 'This sponsor no longer exists.', 'sponman' ) ], $this->defaults() );
		}

		$errors = [];
		$values = $this->defaults();

		foreach ( self::TEXT_FIELDS as $field => $length ) {
			$value            = $raw[ $field ] ?? '';
			$values[ $field ] = is_string( $value ) ? mb_substr( sanitize_text_field( $value ), 0, $length ) : '';
		}

		if ( '' === $values['name'] ) {
			$errors['name'] = __( 'Please enter the name of the sponsor.', 'sponman' );
		}

		if ( '' !== $values['sponsor_number'] && $this->sponsors->number_exists( $values['sponsor_number'], $id ) ) {
			$errors['sponsor_number'] = __( 'This sponsor number is already used by another sponsor.', 'sponman' );
		}

		if ( '' !== $values['email'] && false === is_email( $values['email'] ) ) {
			$errors['email'] = __( 'Please enter a valid e-mail address.', 'sponman' );
		}

		if ( '' !== $values['website'] ) {
			$url  = 1 === preg_match( '~^[a-z][a-z0-9+.\-]*://~i', $values['website'] ) ? $values['website'] : 'https://' . $values['website'];
			$url  = esc_url_raw( $url, [ 'http', 'https' ] );
			$host = '' !== $url ? wp_parse_url( $url, PHP_URL_HOST ) : null;

			// A real host name is required, which also rejects values like "javascript:alert(1)".
			if ( ! is_string( $host ) || ! str_contains( $host, '.' ) ) {
				$errors['website'] = __( 'Please enter a valid web address, for example https://www.example.com.', 'sponman' );
			} else {
				$values['website'] = mb_substr( $url, 0, 255 );
			}
		}

		$values['sponsor_type'] = $this->choice( $raw, 'sponsor_type', SponsorOptions::types(), 'company' );
		$values['status']       = $this->choice( $raw, 'status', SponsorOptions::statuses(), null !== $existing ? $existing->status : SponsorOptions::STATUS_ACTIVE );
		$values['country']      = $this->choice( $raw, 'country', SponsorOptions::countries(), '' );

		foreach ( [ 'first_contact_date', 'sponsor_since' ] as $field ) {
			$value = isset( $raw[ $field ] ) && is_string( $raw[ $field ] ) ? trim( $raw[ $field ] ) : '';

			if ( '' !== $value && ! $this->is_date( $value ) ) {
				$errors[ $field ] = __( 'Please enter a valid date.', 'sponman' );
				$value            = '';
			}

			$values[ $field ] = $value;
		}

		foreach ( [ 'description', 'internal_notes' ] as $field ) {
			$value = isset( $raw[ $field ] ) && is_string( $raw[ $field ] ) ? $raw[ $field ] : '';
			// The public description may contain simple formatting and links; internal notes are plain text.
			$values[ $field ] = 'description' === $field ? wp_kses_post( $value ) : sanitize_textarea_field( $value );
		}

		$values['sort_order'] = isset( $raw['sort_order'] ) && is_numeric( $raw['sort_order'] ) ? (int) $raw['sort_order'] : 0;

		$logo_id = isset( $raw['logo_id'] ) && is_numeric( $raw['logo_id'] ) ? absint( $raw['logo_id'] ) : 0;
		if ( $logo_id > 0 && ! wp_attachment_is_image( $logo_id ) ) {
			$errors['logo_id'] = __( 'The selected logo is not an image from the media library.', 'sponman' );
			$logo_id           = 0;
		}
		$values['logo_id'] = $logo_id;

		$owner_id                = isset( $raw['owner_user_id'] ) && is_numeric( $raw['owner_user_id'] ) ? absint( $raw['owner_user_id'] ) : 0;
		$values['owner_user_id'] = $owner_id > 0 && false !== get_userdata( $owner_id ) ? $owner_id : 0;

		// Without the publish capability the visibility stays as it is.
		$is_public = $can_publish ? ! empty( $raw['is_public'] ) : ( null !== $existing && $existing->is_public );
		if ( SponsorOptions::STATUS_ARCHIVED === $values['status'] ) {
			$is_public = false;
		}
		$values['is_public'] = $is_public;

		$known_ids            = array_map( static fn( $category ): int => $category->id, $this->categories->all() );
		$submitted            = isset( $raw['categories'] ) && is_array( $raw['categories'] ) ? array_map( 'absint', $raw['categories'] ) : [];
		$values['categories'] = array_values( array_intersect( $known_ids, $submitted ) );

		$known_projects     = array_map( static fn( $project ): int => $project->id, $this->projects->all() );
		$submitted_projects = isset( $raw['projects'] ) && is_array( $raw['projects'] ) ? array_map( 'absint', $raw['projects'] ) : [];
		$values['projects'] = array_values( array_intersect( $known_projects, $submitted_projects ) );

		if ( [] !== $errors || ! $persist ) {
			return new SaveResult( 0, $errors, $values );
		}

		$data = $this->columns( $values );

		if ( null !== $existing ) {
			$saved = $this->sponsors->update( $id, $data ) ? $id : 0;
		} else {
			$saved = $this->sponsors->insert( $data );
		}

		if ( 0 === $saved ) {
			return new SaveResult( 0, [ 'general' => __( 'The sponsor could not be saved. Please try again.', 'sponman' ) ], $values );
		}

		$this->sponsors->set_categories( $saved, $values['categories'] );
		$this->sponsors->set_projects( $saved, $values['projects'] );

		if ( null !== $existing ) {
			/**
			 * Fires after a sponsor was changed.
			 *
			 * @param int $sponsor_id Sponsor id.
			 */
			do_action( 'sponman_sponsor_updated', $saved );
		} else {
			/**
			 * Fires after a sponsor was created.
			 *
			 * @param int $sponsor_id Sponsor id.
			 */
			do_action( 'sponman_sponsor_created', $saved );
		}

		return new SaveResult( $saved );
	}

	/**
	 * Archives a sponsor: it disappears from the normal list and from the website, all data is kept.
	 *
	 * @param int $id Sponsor id.
	 */
	public function archive( int $id ): bool {
		return $this->change_status( $id, SponsorOptions::STATUS_ARCHIVED );
	}

	/**
	 * Restores an archived sponsor as active. It stays unpublished until someone publishes it again.
	 *
	 * @param int $id Sponsor id.
	 */
	public function restore( int $id ): bool {
		$sponsor = $this->sponsors->find( $id );

		if ( null === $sponsor || SponsorOptions::STATUS_ARCHIVED !== $sponsor->status ) {
			return false;
		}

		return $this->change_status( $id, SponsorOptions::STATUS_ACTIVE );
	}

	/**
	 * Permanently deletes a sponsor. Only archived sponsors can be deleted.
	 *
	 * @param int $id Sponsor id.
	 */
	public function delete( int $id ): bool {
		$sponsor = $this->sponsors->find( $id );

		if ( null === $sponsor || SponsorOptions::STATUS_ARCHIVED !== $sponsor->status ) {
			return false;
		}

		if ( ! $this->sponsors->delete( $id ) ) {
			return false;
		}

		/**
		 * Fires after a sponsor was permanently deleted.
		 *
		 * @param int $sponsor_id Sponsor id.
		 */
		do_action( 'sponman_sponsor_deleted', $id );

		return true;
	}

	/**
	 * Most sponsors that can be put in order at once.
	 */
	public const ORDER_LIMIT = 1000;

	/**
	 * Sponsors for the order view, in their current order.
	 *
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 *
	 * @return list<Sponsor>
	 */
	public function ordered( int $category_id ): array {
		return $this->sponsors->in_display_order( $category_id, self::ORDER_LIMIT );
	}

	/**
	 * Whether there are more sponsors than can be put in order at once.
	 */
	public function order_truncated(): bool {
		return count( $this->sponsors->in_display_order( 0, self::ORDER_LIMIT + 1 ) ) > self::ORDER_LIMIT;
	}

	/**
	 * Stores a new order of the sponsors.
	 *
	 * With a category, only its sponsors change places: they take the places they had among all
	 * sponsors, in the new order. Afterwards all sponsors that are not archived are numbered
	 * 10, 20, 30 and so on. Unknown ids are ignored, sponsors that are not in the list keep their place.
	 *
	 * @param list<int> $ids         Sponsor ids in the new order.
	 * @param int       $category_id Category the list was limited to, 0 for all sponsors.
	 *
	 * @return int Number of sponsors whose position changed, -1 if there are too many sponsors.
	 */
	public function reorder( array $ids, int $category_id ): int {
		$all = $this->sponsors->in_display_order( 0, self::ORDER_LIMIT + 1 );

		if ( count( $all ) > self::ORDER_LIMIT ) {
			return -1;
		}

		$subset = [];
		foreach ( $category_id > 0 ? $this->sponsors->in_display_order( $category_id, self::ORDER_LIMIT ) : $all as $sponsor ) {
			$subset[ $sponsor->id ] = true;
		}

		// The new order of the subset: submitted ids first, the rest as before.
		$queue = [];
		foreach ( $ids as $id ) {
			if ( isset( $subset[ $id ] ) ) {
				$queue[ $id ] = $id;
			}
		}
		foreach ( array_keys( $subset ) as $id ) {
			$queue[ $id ] = $id;
		}
		$queue = array_values( $queue );

		$positions = [];
		foreach ( $all as $sponsor ) {
			$positions[ $sponsor->id ] = $sponsor->sort_order;
		}

		$changed  = 0;
		$position = 0;
		$next     = 0;

		foreach ( $all as $sponsor ) {
			$position += 10;
			$id        = $sponsor->id;

			// A place of the subset goes to the next sponsor of the new order.
			if ( isset( $subset[ $id ] ) && isset( $queue[ $next ] ) ) {
				$id = $queue[ $next ];
				++$next;
			}

			if ( ( $positions[ $id ] ?? null ) !== $position && $this->sponsors->set_sort_order( $id, $position ) ) {
				++$changed;
			}
		}

		if ( $changed > 0 ) {
			/**
			 * Fires after the order of the sponsors was changed.
			 *
			 * @param int $changed Number of sponsors with a new position.
			 */
			do_action( 'sponman_sponsors_reordered', $changed );
		}

		return $changed;
	}

	/**
	 * Sets the status of a sponsor. Archiving also unpublishes it.
	 *
	 * @param int    $id     Sponsor id.
	 * @param string $status New status.
	 */
	private function change_status( int $id, string $status ): bool {
		if ( null === $this->sponsors->find( $id ) ) {
			return false;
		}

		$data = [ 'status' => $status ];
		if ( SponsorOptions::STATUS_ARCHIVED === $status ) {
			$data['is_public'] = 0;
		}

		if ( ! $this->sponsors->update( $id, $data ) ) {
			return false;
		}

		/** This action is documented in src/Sponsors/SponsorService.php */
		do_action( 'sponman_sponsor_updated', $id );

		return true;
	}

	/**
	 * Turns form values into database columns. Empty optional values become NULL.
	 *
	 * @param array<string, mixed> $values Cleaned form values.
	 *
	 * @return array<string, string|int|null>
	 */
	private function columns( array $values ): array {
		$nullable = static fn( string $value ): ?string => '' !== $value ? $value : null;

		$data = [];
		foreach ( array_keys( self::TEXT_FIELDS ) as $field ) {
			$data[ $field ] = 'name' === $field ? (string) $values[ $field ] : $nullable( (string) $values[ $field ] );
		}

		return [
			'sponsor_number'     => $data['sponsor_number'],
			'name'               => $data['name'],
			'legal_form'         => $data['legal_form'],
			'sponsor_type'       => (string) $values['sponsor_type'],
			'industry'           => $data['industry'],
			'status'             => (string) $values['status'],
			'street'             => $data['street'],
			'postal_code'        => $data['postal_code'],
			'city'               => $data['city'],
			'country'            => $nullable( (string) $values['country'] ),
			'phone'              => $data['phone'],
			'email'              => $data['email'],
			'website'            => $data['website'],
			'logo_id'            => (int) $values['logo_id'] > 0 ? (int) $values['logo_id'] : null,
			'description'        => $nullable( (string) $values['description'] ),
			'internal_notes'     => $nullable( (string) $values['internal_notes'] ),
			'owner_user_id'      => (int) $values['owner_user_id'] > 0 ? (int) $values['owner_user_id'] : null,
			'first_contact_date' => $nullable( (string) $values['first_contact_date'] ),
			'sponsor_since'      => $nullable( (string) $values['sponsor_since'] ),
			'sort_order'         => (int) $values['sort_order'],
			'is_public'          => true === $values['is_public'] ? 1 : 0,
		];
	}

	/**
	 * A value from a fixed list of choices.
	 *
	 * @param array<string, mixed>  $raw      Form values.
	 * @param string                $key      Field name.
	 * @param array<string, string> $choices  Allowed values.
	 * @param string                $fallback Value used when the submitted one is not allowed.
	 */
	private function choice( array $raw, string $key, array $choices, string $fallback ): string {
		$value = $raw[ $key ] ?? '';

		return is_string( $value ) && isset( $choices[ $value ] ) ? $value : $fallback;
	}

	/**
	 * Whether a string is a real calendar date in the form Y-m-d.
	 *
	 * @param string $value Value to check.
	 */
	private function is_date( string $value ): bool {
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );

		return false !== $date && $date->format( 'Y-m-d' ) === $value;
	}
}
