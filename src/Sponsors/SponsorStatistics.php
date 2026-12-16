<?php
/**
 * Sponsor statistics.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Queries on the plugin's own tables; every value goes through prepare(), the conditions are fixed texts that are built together with their values.

namespace SponMan\SponsorManager\Sponsors;

use SponMan\SponsorManager\Database\Schema;
use wpdb;

/**
 * Figures for the dashboard. Archived sponsors are never counted.
 *
 * A sponsor counts as new in the year and month of "sponsor since"; without that date the day
 * the record was created is used.
 */
final class SponsorStatistics {

	/**
	 * The date a sponsor joined.
	 */
	private const START = 'COALESCE( s.sponsor_since, DATE( s.created_at ) )';

	/**
	 * Constructor.
	 *
	 * @param wpdb   $wpdb   WordPress database object.
	 * @param Schema $schema Schema helper.
	 */
	public function __construct( private wpdb $wpdb, private Schema $schema ) {}

	/**
	 * The main figures.
	 *
	 * @param int $year        Year for the number of new sponsors.
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $project_id  Only sponsors of this project or department, 0 for all.
	 *
	 * @return array{sponsors: int, active: int, public: int, added: int}
	 */
	public function figures( int $year, int $category_id = 0, int $project_id = 0 ): array {
		[ $where, $params ] = $this->where( $category_id, $project_id );

		$start = self::START;
		$row   = $this->wpdb->get_row(
			$this->wpdb->prepare(
				"SELECT COUNT(*) AS sponsors, SUM( s.status = %s ) AS active, SUM( s.is_public = 1 ) AS public, SUM( YEAR( {$start} ) = %d ) AS added FROM %i s WHERE {$where}",
				SponsorOptions::STATUS_ACTIVE,
				$year,
				$this->schema->table( 'sponsors' ),
				...$params
			),
			ARRAY_A
		);

		$row = is_array( $row ) ? $row : [];

		return [
			'sponsors' => (int) ( $row['sponsors'] ?? 0 ),
			'active'   => (int) ( $row['active'] ?? 0 ),
			'public'   => (int) ( $row['public'] ?? 0 ),
			'added'    => (int) ( $row['added'] ?? 0 ),
		];
	}

	/**
	 * New sponsors per month of a year.
	 *
	 * @param int $year        Year.
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $project_id  Only sponsors of this project or department, 0 for all.
	 *
	 * @return array<int, int> Month (1 to 12) => number.
	 */
	public function months( int $year, int $category_id = 0, int $project_id = 0 ): array {
		[ $where, $params ] = $this->where( $category_id, $project_id );

		$start  = self::START;
		$months = array_fill( 1, 12, 0 );
		$rows   = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT MONTH( {$start} ) AS item, COUNT(*) AS total FROM %i s WHERE {$where} AND YEAR( {$start} ) = %d GROUP BY item",
				$this->schema->table( 'sponsors' ),
				...[ ...$params, $year ]
			),
			ARRAY_A
		);

		foreach ( $this->pairs( $rows ) as $month => $total ) {
			if ( isset( $months[ $month ] ) ) {
				$months[ $month ] = $total;
			}
		}

		return $months;
	}

	/**
	 * New sponsors per year, oldest year first.
	 *
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $project_id  Only sponsors of this project or department, 0 for all.
	 *
	 * @return array<int, int> Year => number.
	 */
	public function years( int $category_id = 0, int $project_id = 0 ): array {
		[ $where, $params ] = $this->where( $category_id, $project_id );

		$start = self::START;
		$years = $this->pairs(
			$this->wpdb->get_results(
				$this->wpdb->prepare(
					"SELECT YEAR( {$start} ) AS item, COUNT(*) AS total FROM %i s WHERE {$where} GROUP BY item",
					$this->schema->table( 'sponsors' ),
					...$params
				),
				ARRAY_A
			)
		);

		ksort( $years );

		return $years;
	}

	/**
	 * Sponsors per status.
	 *
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $project_id  Only sponsors of this project or department, 0 for all.
	 *
	 * @return array<string, int> Status => number.
	 */
	public function statuses( int $category_id = 0, int $project_id = 0 ): array {
		[ $where, $params ] = $this->where( $category_id, $project_id );

		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT s.status AS item, COUNT(*) AS total FROM %i s WHERE {$where} GROUP BY s.status",
				$this->schema->table( 'sponsors' ),
				...$params
			),
			ARRAY_A
		);

		$counts = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$counts[ (string) $row['item'] ] = (int) $row['total'];
		}

		return $counts;
	}

	/**
	 * Sponsors per category.
	 *
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $project_id  Only sponsors of this project or department, 0 for all.
	 *
	 * @return array<int, int> Category id => number.
	 */
	public function categories( int $category_id = 0, int $project_id = 0 ): array {
		[ $where, $params ] = $this->where( $category_id, $project_id );

		return $this->pairs(
			$this->wpdb->get_results(
				$this->wpdb->prepare(
					"SELECT link.category_id AS item, COUNT(*) AS total FROM %i link INNER JOIN %i s ON s.id = link.sponsor_id WHERE {$where} GROUP BY link.category_id",
					$this->schema->table( 'sponsor_categories' ),
					$this->schema->table( 'sponsors' ),
					...$params
				),
				ARRAY_A
			)
		);
	}

	/**
	 * Sponsors per project or department.
	 *
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $project_id  Only sponsors of this project or department, 0 for all.
	 *
	 * @return array<int, int> Project id => number.
	 */
	public function projects( int $category_id = 0, int $project_id = 0 ): array {
		[ $where, $params ] = $this->where( $category_id, $project_id );

		return $this->pairs(
			$this->wpdb->get_results(
				$this->wpdb->prepare(
					"SELECT link.project_id AS item, COUNT(*) AS total FROM %i link INNER JOIN %i s ON s.id = link.sponsor_id WHERE {$where} GROUP BY link.project_id",
					$this->schema->table( 'sponsor_projects' ),
					$this->schema->table( 'sponsors' ),
					...$params
				),
				ARRAY_A
			)
		);
	}

	/**
	 * The conditions every figure shares, with the values for their placeholders.
	 *
	 * @param int $category_id Only sponsors of this category, 0 for all.
	 * @param int $project_id  Only sponsors of this project or department, 0 for all.
	 *
	 * @return array{0: literal-string, 1: list<int|string>}
	 */
	private function where( int $category_id, int $project_id ): array {
		$where  = [ 's.status <> %s' ];
		$params = [ SponsorOptions::STATUS_ARCHIVED ];

		if ( $category_id > 0 ) {
			$where[]  = 'EXISTS ( SELECT 1 FROM %i sc WHERE sc.sponsor_id = s.id AND sc.category_id = %d )';
			$params[] = $this->schema->table( 'sponsor_categories' );
			$params[] = $category_id;
		}

		if ( $project_id > 0 ) {
			$where[]  = 'EXISTS ( SELECT 1 FROM %i sp WHERE sp.sponsor_id = s.id AND sp.project_id = %d )';
			$params[] = $this->schema->table( 'sponsor_projects' );
			$params[] = $project_id;
		}

		return [ implode( ' AND ', $where ), $params ];
	}

	/**
	 * Turns rows with the columns "item" and "total" into a map of numbers.
	 *
	 * @param mixed $rows Query result.
	 *
	 * @return array<int, int>
	 */
	private function pairs( mixed $rows ): array {
		$pairs = [];

		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			if ( is_array( $row ) && isset( $row['item'], $row['total'] ) ) {
				$pairs[ (int) $row['item'] ] = (int) $row['total'];
			}
		}

		return $pairs;
	}
}
