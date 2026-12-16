<?php
/**
 * Display repository.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Queries on the plugin's own tables; every value goes through prepare().

namespace SponMan\SponsorManager\Database\Repositories;

use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Models\Display;
use wpdb;

/**
 * Reads and writes saved display configurations.
 */
final class DisplayRepository {

	/**
	 * Constructor.
	 *
	 * @param wpdb   $wpdb   WordPress database object.
	 * @param Schema $schema Schema helper.
	 */
	public function __construct( private wpdb $wpdb, private Schema $schema ) {}

	/**
	 * All displays by name.
	 *
	 * @return list<Display>
	 */
	public function all(): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare( 'SELECT * FROM %i ORDER BY name ASC, id ASC', $this->schema->table( 'displays' ) ),
			ARRAY_A
		);

		return array_map( [ Display::class, 'from_row' ], is_array( $rows ) ? array_values( $rows ) : [] );
	}

	/**
	 * Finds a display by id.
	 *
	 * @param int $id Display id.
	 */
	public function find( int $id ): ?Display {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $this->schema->table( 'displays' ), $id ),
			ARRAY_A
		);

		return is_array( $row ) ? Display::from_row( $row ) : null;
	}

	/**
	 * Finds a display by slug.
	 *
	 * @param string $slug Slug.
	 */
	public function find_by_slug( string $slug ): ?Display {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM %i WHERE slug = %s', $this->schema->table( 'displays' ), $slug ),
			ARRAY_A
		);

		return is_array( $row ) ? Display::from_row( $row ) : null;
	}

	/**
	 * Whether a slug is used by another display.
	 *
	 * @param string $slug       Slug to check.
	 * @param int    $exclude_id Display that may keep the slug, 0 for none.
	 */
	public function slug_exists( string $slug, int $exclude_id = 0 ): bool {
		$found = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT id FROM %i WHERE slug = %s AND id <> %d LIMIT 1',
				$this->schema->table( 'displays' ),
				$slug,
				$exclude_id
			)
		);

		return null !== $found;
	}

	/**
	 * Creates a display.
	 *
	 * @param array{name: string, slug: string, layout: string, settings: string} $data Clean values; settings as JSON.
	 *
	 * @return int New display id, 0 on failure.
	 */
	public function insert( array $data ): int {
		$now     = gmdate( 'Y-m-d H:i:s' );
		$user_id = get_current_user_id();

		$inserted = $this->wpdb->insert(
			$this->schema->table( 'displays' ),
			$data + [
				'created_at' => $now,
				'created_by' => $user_id,
				'updated_at' => $now,
				'updated_by' => $user_id,
			],
			[ '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d' ]
		);

		return false === $inserted ? 0 : (int) $this->wpdb->insert_id;
	}

	/**
	 * Updates a display.
	 *
	 * @param int                                                                 $id   Display id.
	 * @param array{name: string, slug: string, layout: string, settings: string} $data Clean values; settings as JSON.
	 */
	public function update( int $id, array $data ): bool {
		$updated = $this->wpdb->update(
			$this->schema->table( 'displays' ),
			$data + [
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
				'updated_by' => get_current_user_id(),
			],
			[ 'id' => $id ],
			[ '%s', '%s', '%s', '%s', '%s', '%d' ],
			[ '%d' ]
		);

		return false !== $updated;
	}

	/**
	 * Deletes a display.
	 *
	 * @param int $id Display id.
	 */
	public function delete( int $id ): bool {
		return (bool) $this->wpdb->delete( $this->schema->table( 'displays' ), [ 'id' => $id ], [ '%d' ] );
	}
}
