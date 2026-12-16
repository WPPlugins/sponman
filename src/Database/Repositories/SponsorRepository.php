<?php
/**
 * Sponsor repository.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Queries on the plugin's own tables; every value goes through prepare(), column and direction names come from fixed lists, and the placeholders are built together with their values.

namespace SponMan\SponsorManager\Database\Repositories;

use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Models\Sponsor;
use SponMan\SponsorManager\Sponsors\SponsorOptions;
use wpdb;

/**
 * Reads and writes sponsors and their category assignments.
 *
 * @phpstan-type SponsorQuery array{status?: string, search?: string, category_id?: int, project_id?: int, orderby?: string, order?: string, per_page?: int, page?: int}
 */
class SponsorRepository {

	/**
	 * Columns the list may be sorted by: request value => SQL column.
	 */
	private const SORTABLE = [
		'name'          => 's.name',
		'status'        => 's.status',
		'sponsor_since' => 's.sponsor_since',
		'sort_order'    => 's.sort_order',
		'created_at'    => 's.created_at',
	];

	/**
	 * Column formats for insert and update, in the order SponsorService builds the data.
	 */
	private const FORMATS = [
		'sponsor_number'     => '%s',
		'name'               => '%s',
		'legal_form'         => '%s',
		'sponsor_type'       => '%s',
		'industry'           => '%s',
		'status'             => '%s',
		'street'             => '%s',
		'postal_code'        => '%s',
		'city'               => '%s',
		'country'            => '%s',
		'phone'              => '%s',
		'email'              => '%s',
		'website'            => '%s',
		'logo_id'            => '%d',
		'description'        => '%s',
		'internal_notes'     => '%s',
		'owner_user_id'      => '%d',
		'first_contact_date' => '%s',
		'sponsor_since'      => '%s',
		'sort_order'         => '%d',
		'is_public'          => '%d',
		'created_at'         => '%s',
		'created_by'         => '%d',
		'updated_at'         => '%s',
		'updated_by'         => '%d',
	];

	/**
	 * Constructor.
	 *
	 * @param wpdb   $wpdb   WordPress database object.
	 * @param Schema $schema Schema helper.
	 */
	public function __construct( private wpdb $wpdb, private Schema $schema ) {}

	/**
	 * Finds a sponsor by id.
	 *
	 * @param int $id Sponsor id.
	 */
	public function find( int $id ): ?Sponsor {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $this->schema->table( 'sponsors' ), $id ),
			ARRAY_A
		);

		return is_array( $row ) ? Sponsor::from_row( $row ) : null;
	}

	/**
	 * Whether a sponsor number is used by another sponsor.
	 *
	 * @param string $number     Sponsor number.
	 * @param int    $exclude_id Sponsor that may keep the number, 0 for none.
	 */
	public function number_exists( string $number, int $exclude_id = 0 ): bool {
		$found = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT id FROM %i WHERE sponsor_number = %s AND id <> %d LIMIT 1',
				$this->schema->table( 'sponsors' ),
				$number,
				$exclude_id
			)
		);

		return null !== $found;
	}

	/**
	 * Searches sponsors for the admin list.
	 *
	 * Status "" means all sponsors except archived ones; any other value filters by that status.
	 *
	 * @param SponsorQuery $query Filters, sorting and paging.
	 *
	 * @return array{items: list<Sponsor>, total: int}
	 */
	public function search( array $query ): array {
		$where  = [];
		$params = [ $this->schema->table( 'sponsors' ) ];

		$status = $query['status'] ?? '';
		if ( '' === $status ) {
			$where[]  = 's.status <> %s';
			$params[] = SponsorOptions::STATUS_ARCHIVED;
		} else {
			$where[]  = 's.status = %s';
			$params[] = $status;
		}

		$search = trim( $query['search'] ?? '' );
		if ( '' !== $search ) {
			$like     = '%' . $this->wpdb->esc_like( $search ) . '%';
			$where[]  = '( s.name LIKE %s OR s.sponsor_number LIKE %s OR s.city LIKE %s OR s.email LIKE %s )';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$category_id = $query['category_id'] ?? 0;
		if ( $category_id > 0 ) {
			$where[]  = 'EXISTS ( SELECT 1 FROM %i sc WHERE sc.sponsor_id = s.id AND sc.category_id = %d )';
			$params[] = $this->schema->table( 'sponsor_categories' );
			$params[] = $category_id;
		}

		$project_id = $query['project_id'] ?? 0;
		if ( $project_id > 0 ) {
			$where[]  = 'EXISTS ( SELECT 1 FROM %i sp WHERE sp.sponsor_id = s.id AND sp.project_id = %d )';
			$params[] = $this->schema->table( 'sponsor_projects' );
			$params[] = $project_id;
		}

		$where_sql = implode( ' AND ', $where );

		$total = (int) $this->wpdb->get_var(
			$this->wpdb->prepare( "SELECT COUNT(*) FROM %i s WHERE {$where_sql}", ...$params )
		);

		$orderby  = self::SORTABLE[ $query['orderby'] ?? 'name' ] ?? self::SORTABLE['name'];
		$order    = 'desc' === strtolower( $query['order'] ?? 'asc' ) ? 'DESC' : 'ASC';
		$per_page = max( 1, min( 200, $query['per_page'] ?? 20 ) );
		$page     = max( 1, $query['page'] ?? 1 );

		$params[] = $per_page;
		$params[] = ( $page - 1 ) * $per_page;

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT s.* FROM %i s WHERE {$where_sql} ORDER BY {$orderby} {$order}, s.id ASC LIMIT %d OFFSET %d",
				...$params
			),
			ARRAY_A
		);

		return [
			'items' => array_map( [ Sponsor::class, 'from_row' ], is_array( $rows ) ? array_values( $rows ) : [] ),
			'total' => $total,
		];
	}

	/**
	 * Sponsors in id order, for the export: all statuses, a batch at a time.
	 *
	 * @param int $after_id Return sponsors with a higher id than this.
	 * @param int $limit    Batch size.
	 *
	 * @return list<Sponsor>
	 */
	public function batch( int $after_id, int $limit ): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare( 'SELECT * FROM %i WHERE id > %d ORDER BY id ASC LIMIT %d', $this->schema->table( 'sponsors' ), $after_id, $limit ),
			ARRAY_A
		);

		return array_map( [ Sponsor::class, 'from_row' ], is_array( $rows ) ? array_values( $rows ) : [] );
	}

	/**
	 * Id of the sponsor with a sponsor number, 0 if there is none.
	 *
	 * @param string $number Sponsor number.
	 */
	public function id_by_number( string $number ): int {
		return (int) $this->wpdb->get_var(
			$this->wpdb->prepare( 'SELECT id FROM %i WHERE sponsor_number = %s LIMIT 1', $this->schema->table( 'sponsors' ), $number )
		);
	}

	/**
	 * Ids of the sponsors with exactly this name (the database compares without case).
	 *
	 * @param string $name Sponsor name.
	 *
	 * @return list<int>
	 */
	public function ids_by_name( string $name ): array {
		$ids = $this->wpdb->get_col(
			$this->wpdb->prepare( 'SELECT id FROM %i WHERE name = %s ORDER BY id ASC LIMIT 5', $this->schema->table( 'sponsors' ), $name )
		);

		return array_map( 'intval', array_values( $ids ) );
	}

	/**
	 * Sponsors with exactly this e-mail address (the database compares without case), in id order.
	 *
	 * @param string $email  E-mail address.
	 * @param int    $limit  Largest number of sponsors.
	 * @param int    $offset Sponsors to skip.
	 *
	 * @return list<Sponsor>
	 */
	public function by_email( string $email, int $limit, int $offset = 0 ): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				'SELECT * FROM %i WHERE email = %s ORDER BY id ASC LIMIT %d OFFSET %d',
				$this->schema->table( 'sponsors' ),
				$email,
				max( 1, $limit ),
				max( 0, $offset )
			),
			ARRAY_A
		);

		return array_map( [ Sponsor::class, 'from_row' ], is_array( $rows ) ? array_values( $rows ) : [] );
	}

	/**
	 * Number of sponsors per status.
	 *
	 * @return array<string, int>
	 */
	public function count_by_status(): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare( 'SELECT status, COUNT(*) AS total FROM %i GROUP BY status', $this->schema->table( 'sponsors' ) ),
			ARRAY_A
		);

		$counts = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$counts[ (string) $row['status'] ] = (int) $row['total'];
		}

		return $counts;
	}

	/**
	 * Number of published sponsors (archived ones excluded).
	 */
	public function count_public(): int {
		return (int) $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE is_public = 1 AND status <> %s',
				$this->schema->table( 'sponsors' ),
				SponsorOptions::STATUS_ARCHIVED
			)
		);
	}

	/**
	 * Creates a sponsor.
	 *
	 * @param array<string, string|int|null> $data Clean column values.
	 *
	 * @return int New sponsor id, 0 on failure.
	 */
	public function insert( array $data ): int {
		$now     = gmdate( 'Y-m-d H:i:s' );
		$user_id = get_current_user_id();

		$data += [
			'created_at' => $now,
			'created_by' => $user_id,
			'updated_at' => $now,
			'updated_by' => $user_id,
		];

		$inserted = $this->wpdb->insert( $this->schema->table( 'sponsors' ), $data, $this->formats( $data ) );

		return false === $inserted ? 0 : (int) $this->wpdb->insert_id;
	}

	/**
	 * Updates columns of a sponsor.
	 *
	 * @param int                            $id   Sponsor id.
	 * @param array<string, string|int|null> $data Clean column values.
	 */
	public function update( int $id, array $data ): bool {
		$data += [
			'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			'updated_by' => get_current_user_id(),
		];

		$updated = $this->wpdb->update( $this->schema->table( 'sponsors' ), $data, [ 'id' => $id ], $this->formats( $data ), [ '%d' ] );

		return false !== $updated;
	}

	/**
	 * Permanently deletes a sponsor with its category and project assignments.
	 *
	 * @param int $id Sponsor id.
	 */
	public function delete( int $id ): bool {
		$this->wpdb->delete( $this->schema->table( 'sponsor_categories' ), [ 'sponsor_id' => $id ], [ '%d' ] );
		$this->wpdb->delete( $this->schema->table( 'sponsor_projects' ), [ 'sponsor_id' => $id ], [ '%d' ] );

		return (bool) $this->wpdb->delete( $this->schema->table( 'sponsors' ), [ 'id' => $id ], [ '%d' ] );
	}

	/**
	 * Category ids of one sponsor.
	 *
	 * @param int $sponsor_id Sponsor id.
	 *
	 * @return list<int>
	 */
	public function category_ids( int $sponsor_id ): array {
		$ids = $this->wpdb->get_col(
			$this->wpdb->prepare(
				'SELECT category_id FROM %i WHERE sponsor_id = %d ORDER BY category_id ASC',
				$this->schema->table( 'sponsor_categories' ),
				$sponsor_id
			)
		);

		return array_map( 'intval', array_values( $ids ) );
	}

	/**
	 * Category ids for several sponsors at once, for the list.
	 *
	 * @param list<int> $sponsor_ids Sponsor ids.
	 *
	 * @return array<int, list<int>> Sponsor id => category ids.
	 */
	public function category_ids_for( array $sponsor_ids ): array {
		if ( [] === $sponsor_ids ) {
			return [];
		}

		$placeholders = implode( ',', array_fill( 0, count( $sponsor_ids ), '%d' ) );

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT sponsor_id, category_id FROM %i WHERE sponsor_id IN ( {$placeholders} )",
				$this->schema->table( 'sponsor_categories' ),
				...$sponsor_ids
			),
			ARRAY_A
		);

		$map = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$map[ (int) $row['sponsor_id'] ][] = (int) $row['category_id'];
		}

		return $map;
	}

	/**
	 * Project and department ids for several sponsors at once, for the list.
	 *
	 * @param list<int> $sponsor_ids Sponsor ids.
	 *
	 * @return array<int, list<int>> Sponsor id => project ids.
	 */
	public function project_ids_for( array $sponsor_ids ): array {
		if ( [] === $sponsor_ids ) {
			return [];
		}

		$placeholders = implode( ',', array_fill( 0, count( $sponsor_ids ), '%d' ) );

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT sponsor_id, project_id FROM %i WHERE sponsor_id IN ( {$placeholders} )",
				$this->schema->table( 'sponsor_projects' ),
				...$sponsor_ids
			),
			ARRAY_A
		);

		$map = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$map[ (int) $row['sponsor_id'] ][] = (int) $row['project_id'];
		}

		return $map;
	}

	/**
	 * Sponsors that are not archived, in the order of the public displays sorted by position.
	 *
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $limit       Most sponsors to return.
	 *
	 * @return list<Sponsor>
	 */
	public function in_display_order( int $category_id, int $limit ): array {
		$where  = 's.status <> %s';
		$params = [ $this->schema->table( 'sponsors' ), SponsorOptions::STATUS_ARCHIVED ];

		if ( $category_id > 0 ) {
			$where   .= ' AND EXISTS ( SELECT 1 FROM %i sc WHERE sc.sponsor_id = s.id AND sc.category_id = %d )';
			$params[] = $this->schema->table( 'sponsor_categories' );
			$params[] = $category_id;
		}

		$params[] = max( 1, $limit );

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare( "SELECT s.* FROM %i s WHERE {$where} ORDER BY s.sort_order ASC, s.name ASC, s.id ASC LIMIT %d", ...$params ),
			ARRAY_A
		);

		return array_map( [ Sponsor::class, 'from_row' ], is_array( $rows ) ? array_values( $rows ) : [] );
	}

	/**
	 * Sets the position of a sponsor.
	 *
	 * @param int $id         Sponsor id.
	 * @param int $sort_order New position.
	 */
	public function set_sort_order( int $id, int $sort_order ): bool {
		return false !== $this->wpdb->update( $this->schema->table( 'sponsors' ), [ 'sort_order' => $sort_order ], [ 'id' => $id ], [ '%d' ], [ '%d' ] );
	}

	/**
	 * Replaces the categories of a sponsor.
	 *
	 * @param int       $sponsor_id   Sponsor id.
	 * @param list<int> $category_ids Category ids.
	 */
	public function set_categories( int $sponsor_id, array $category_ids ): void {
		$table = $this->schema->table( 'sponsor_categories' );

		$this->wpdb->delete( $table, [ 'sponsor_id' => $sponsor_id ], [ '%d' ] );

		foreach ( array_unique( $category_ids ) as $category_id ) {
			$this->wpdb->insert(
				$table,
				[
					'sponsor_id'  => $sponsor_id,
					'category_id' => $category_id,
				],
				[ '%d', '%d' ]
			);
		}
	}

	/**
	 * Ids of the projects and departments of one sponsor.
	 *
	 * @param int $sponsor_id Sponsor id.
	 *
	 * @return list<int>
	 */
	public function project_ids( int $sponsor_id ): array {
		$ids = $this->wpdb->get_col(
			$this->wpdb->prepare(
				'SELECT project_id FROM %i WHERE sponsor_id = %d ORDER BY project_id ASC',
				$this->schema->table( 'sponsor_projects' ),
				$sponsor_id
			)
		);

		return array_map( 'intval', array_values( $ids ) );
	}

	/**
	 * Replaces the projects and departments of a sponsor.
	 *
	 * @param int       $sponsor_id  Sponsor id.
	 * @param list<int> $project_ids Project ids.
	 */
	public function set_projects( int $sponsor_id, array $project_ids ): void {
		$table = $this->schema->table( 'sponsor_projects' );

		$this->wpdb->delete( $table, [ 'sponsor_id' => $sponsor_id ], [ '%d' ] );

		foreach ( array_unique( $project_ids ) as $project_id ) {
			$this->wpdb->insert(
				$table,
				[
					'sponsor_id' => $sponsor_id,
					'project_id' => $project_id,
				],
				[ '%d', '%d' ]
			);
		}
	}

	/**
	 * Formats for the given columns.
	 *
	 * @param array<string, string|int|null> $data Column values.
	 *
	 * @return list<string>
	 */
	private function formats( array $data ): array {
		$formats = [];
		foreach ( array_keys( $data ) as $column ) {
			$formats[] = self::FORMATS[ $column ] ?? '%s';
		}

		return $formats;
	}
}
