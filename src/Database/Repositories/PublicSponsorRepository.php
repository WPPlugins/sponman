<?php
/**
 * Public sponsor repository.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Queries on the plugin's own tables; every value goes through prepare(), the placeholders are built together with their values, results are cached by PublicCache.

namespace SponMan\SponsorManager\Database\Repositories;

use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Frontend\PublicSponsor;
use SponMan\SponsorManager\Sponsors\SponsorOptions;
use wpdb;

/**
 * Reads sponsors for the website: only published, not archived ones, and only public columns.
 */
final class PublicSponsorRepository {

	/**
	 * Constructor.
	 *
	 * @param wpdb   $wpdb   WordPress database object.
	 * @param Schema $schema Schema helper.
	 */
	public function __construct( private wpdb $wpdb, private Schema $schema ) {}

	/**
	 * Ids of published sponsors that extensions keep off the website for now.
	 *
	 * @return list<int>
	 */
	private function hidden_ids(): array {
		/**
		 * Filters the ids of published sponsors that are not shown on the website at the moment.
		 *
		 * Extensions can only hide sponsors here, for example while no contract is running; a
		 * sponsor that is not published stays hidden whatever this filter returns. Whoever
		 * changes the result must clear the cache of the public displays (PublicCache::flush()).
		 *
		 * @param list<int> $sponsor_ids Sponsor ids to hide. Default none.
		 */
		$ids = apply_filters( 'sponman_public_hidden_sponsor_ids', [] );

		$clean = [];
		foreach ( is_array( $ids ) ? $ids : [] as $id ) {
			if ( is_numeric( $id ) && (int) $id > 0 ) {
				$clean[ (int) $id ] = (int) $id;
			}
		}

		return array_values( $clean );
	}

	/**
	 * Published sponsors.
	 *
	 * For category_ids, project_ids and ids, null means no restriction and an empty list matches nothing.
	 * orderby is "order" (position, then name) or "name"; limit 0 returns all.
	 *
	 * @param array{category_ids?: list<int>|null, project_ids?: list<int>|null, ids?: list<int>|null, orderby?: string, limit?: int, with_projects?: bool} $query Filters.
	 *
	 * @return list<PublicSponsor>
	 */
	public function find( array $query = [] ): array {
		$where  = [ 's.is_public = 1', 's.status <> %s' ];
		$params = [ $this->schema->table( 'sponsors' ), SponsorOptions::STATUS_ARCHIVED ];

		$ids = $query['ids'] ?? null;
		if ( null !== $ids ) {
			if ( [] === $ids ) {
				return [];
			}
			$where[] = 's.id IN ( ' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ' )';
			array_push( $params, ...$ids );
		}

		$hidden = $this->hidden_ids();
		if ( [] !== $hidden ) {
			$where[] = 's.id NOT IN ( ' . implode( ',', array_fill( 0, count( $hidden ), '%d' ) ) . ' )';
			array_push( $params, ...$hidden );
		}

		$category_ids = $query['category_ids'] ?? null;
		if ( null !== $category_ids ) {
			if ( [] === $category_ids ) {
				return [];
			}
			$where[]  = 'EXISTS ( SELECT 1 FROM %i sc WHERE sc.sponsor_id = s.id AND sc.category_id IN ( ' . implode( ',', array_fill( 0, count( $category_ids ), '%d' ) ) . ' ) )';
			$params[] = $this->schema->table( 'sponsor_categories' );
			array_push( $params, ...$category_ids );
		}

		$project_ids = $query['project_ids'] ?? null;
		if ( null !== $project_ids ) {
			if ( [] === $project_ids ) {
				return [];
			}
			$where[]  = 'EXISTS ( SELECT 1 FROM %i sp WHERE sp.sponsor_id = s.id AND sp.project_id IN ( ' . implode( ',', array_fill( 0, count( $project_ids ), '%d' ) ) . ' ) )';
			$params[] = $this->schema->table( 'sponsor_projects' );
			array_push( $params, ...$project_ids );
		}

		$order = 'name' === ( $query['orderby'] ?? 'order' ) ? 's.name ASC, s.id ASC' : 's.sort_order ASC, s.name ASC, s.id ASC';
		$limit = '';
		if ( ( $query['limit'] ?? 0 ) > 0 ) {
			$limit    = ' LIMIT %d';
			$params[] = $query['limit'];
		}

		$where_sql = implode( ' AND ', $where );

		// The column list is the first half of the public field list (see PublicSponsor).
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT s.id, s.name, s.website, s.logo_id, s.description FROM %i s WHERE {$where_sql} ORDER BY {$order}{$limit}",
				...$params
			),
			ARRAY_A
		);

		$rows = is_array( $rows ) ? array_values( $rows ) : [];
		$ids  = array_map( static fn( array $row ): int => (int) $row['id'], $rows );
		$map  = $this->category_ids_for( $ids );
		// Only looked up when a display groups by project: nothing else uses them.
		$pmap = ! empty( $query['with_projects'] ) ? $this->public_project_ids_for( $ids ) : [];

		return array_map(
			static fn( array $row ): PublicSponsor => new PublicSponsor(
				(int) $row['id'],
				(string) $row['name'],
				(string) ( $row['website'] ?? '' ),
				(int) ( $row['logo_id'] ?? 0 ),
				(string) ( $row['description'] ?? '' ),
				$map[ (int) $row['id'] ] ?? [],
				$pmap[ (int) $row['id'] ] ?? [],
			),
			$rows
		);
	}

	/**
	 * Ids of the projects and departments per sponsor, limited to those released for the website.
	 *
	 * @param list<int> $sponsor_ids Sponsor ids.
	 *
	 * @return array<int, list<int>>
	 */
	private function public_project_ids_for( array $sponsor_ids ): array {
		if ( [] === $sponsor_ids ) {
			return [];
		}

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				'SELECT sp.sponsor_id, sp.project_id FROM %i sp INNER JOIN %i p ON p.id = sp.project_id WHERE p.is_public = 1 AND sp.sponsor_id IN ( ' . implode( ',', array_fill( 0, count( $sponsor_ids ), '%d' ) ) . ' )',
				$this->schema->table( 'sponsor_projects' ),
				$this->schema->table( 'projects' ),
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
	 * Category ids per sponsor.
	 *
	 * @param list<int> $sponsor_ids Sponsor ids.
	 *
	 * @return array<int, list<int>>
	 */
	private function category_ids_for( array $sponsor_ids ): array {
		if ( [] === $sponsor_ids ) {
			return [];
		}

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				'SELECT sponsor_id, category_id FROM %i WHERE sponsor_id IN ( ' . implode( ',', array_fill( 0, count( $sponsor_ids ), '%d' ) ) . ' )',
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
}
