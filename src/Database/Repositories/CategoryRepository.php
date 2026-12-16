<?php
/**
 * Category repository.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Queries on the plugin's own tables; every value goes through prepare().

namespace SponMan\SponsorManager\Database\Repositories;

use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Models\Category;
use wpdb;

/**
 * Reads and writes sponsor categories.
 */
class CategoryRepository {

	/**
	 * Constructor.
	 *
	 * @param wpdb   $wpdb   WordPress database object.
	 * @param Schema $schema Schema helper.
	 */
	public function __construct( private wpdb $wpdb, private Schema $schema ) {}

	/**
	 * All categories in display order.
	 *
	 * @return list<Category>
	 */
	public function all(): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare( 'SELECT * FROM %i ORDER BY sort_order ASC, name ASC, id ASC', $this->schema->table( 'categories' ) ),
			ARRAY_A
		);

		return array_map( [ Category::class, 'from_row' ], is_array( $rows ) ? array_values( $rows ) : [] );
	}

	/**
	 * Finds a category by id.
	 *
	 * @param int $id Category id.
	 */
	public function find( int $id ): ?Category {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $this->schema->table( 'categories' ), $id ),
			ARRAY_A
		);

		return is_array( $row ) ? Category::from_row( $row ) : null;
	}

	/**
	 * Whether a slug is used by another category.
	 *
	 * @param string $slug       Slug to check.
	 * @param int    $exclude_id Category that may keep the slug, 0 for none.
	 */
	public function slug_exists( string $slug, int $exclude_id = 0 ): bool {
		$found = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT id FROM %i WHERE slug = %s AND id <> %d LIMIT 1',
				$this->schema->table( 'categories' ),
				$slug,
				$exclude_id
			)
		);

		return null !== $found;
	}

	/**
	 * Number of categories.
	 */
	public function count(): int {
		return (int) $this->wpdb->get_var(
			$this->wpdb->prepare( 'SELECT COUNT(*) FROM %i', $this->schema->table( 'categories' ) )
		);
	}

	/**
	 * Number of sponsors (archived ones excluded) per category id.
	 *
	 * @return array<int, int>
	 */
	public function sponsor_counts(): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT sc.category_id, COUNT(*) AS total FROM %i sc INNER JOIN %i s ON s.id = sc.sponsor_id WHERE s.status <> 'archived' GROUP BY sc.category_id",
				$this->schema->table( 'sponsor_categories' ),
				$this->schema->table( 'sponsors' )
			),
			ARRAY_A
		);

		$counts = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$counts[ (int) $row['category_id'] ] = (int) $row['total'];
		}

		return $counts;
	}

	/**
	 * Creates a category.
	 *
	 * @param array{name: string, slug: string, description: string, color: string, sort_order: int} $data Clean values.
	 *
	 * @return int New category id, 0 on failure.
	 */
	public function insert( array $data ): int {
		$now = gmdate( 'Y-m-d H:i:s' );

		$inserted = $this->wpdb->insert(
			$this->schema->table( 'categories' ),
			$data + [
				'created_at' => $now,
				'updated_at' => $now,
			],
			[ '%s', '%s', '%s', '%s', '%d', '%s', '%s' ]
		);

		return false === $inserted ? 0 : (int) $this->wpdb->insert_id;
	}

	/**
	 * Updates a category.
	 *
	 * @param int                                                                                    $id   Category id.
	 * @param array{name: string, slug: string, description: string, color: string, sort_order: int} $data Clean values.
	 */
	public function update( int $id, array $data ): bool {
		$updated = $this->wpdb->update(
			$this->schema->table( 'categories' ),
			$data + [ 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ],
			[ 'id' => $id ],
			[ '%s', '%s', '%s', '%s', '%d', '%s' ],
			[ '%d' ]
		);

		return false !== $updated;
	}

	/**
	 * Deletes a category and its assignments to sponsors. The sponsors themselves stay.
	 *
	 * @param int $id Category id.
	 */
	public function delete( int $id ): bool {
		$this->wpdb->delete( $this->schema->table( 'sponsor_categories' ), [ 'category_id' => $id ], [ '%d' ] );

		return (bool) $this->wpdb->delete( $this->schema->table( 'categories' ), [ 'id' => $id ], [ '%d' ] );
	}
}
