<?php
/**
 * Project repository.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Queries on the plugin's own tables; every value goes through prepare().

namespace SponMan\SponsorManager\Database\Repositories;

use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Models\Project;
use wpdb;

/**
 * Reads and writes projects and departments.
 *
 * @phpstan-type ProjectData array{type: string, name: string, slug: string, description: string, is_active: int, sort_order: int, is_public: int}
 */
class ProjectRepository {

	/**
	 * Constructor.
	 *
	 * @param wpdb   $wpdb   WordPress database object.
	 * @param Schema $schema Schema helper.
	 */
	public function __construct( private wpdb $wpdb, private Schema $schema ) {}

	/**
	 * All projects and departments: projects first, then in display order.
	 *
	 * @return list<Project>
	 */
	public function all(): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare( 'SELECT * FROM %i ORDER BY type DESC, sort_order ASC, name ASC, id ASC', $this->schema->table( 'projects' ) ),
			ARRAY_A
		);

		return array_map( [ Project::class, 'from_row' ], is_array( $rows ) ? array_values( $rows ) : [] );
	}

	/**
	 * Finds a project or department by id.
	 *
	 * @param int $id Project id.
	 */
	public function find( int $id ): ?Project {
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $this->schema->table( 'projects' ), $id ),
			ARRAY_A
		);

		return is_array( $row ) ? Project::from_row( $row ) : null;
	}

	/**
	 * Whether a slug is used by another project or department.
	 *
	 * @param string $slug       Slug to check.
	 * @param int    $exclude_id Entry that may keep the slug, 0 for none.
	 */
	public function slug_exists( string $slug, int $exclude_id = 0 ): bool {
		$found = $this->wpdb->get_var(
			$this->wpdb->prepare(
				'SELECT id FROM %i WHERE slug = %s AND id <> %d LIMIT 1',
				$this->schema->table( 'projects' ),
				$slug,
				$exclude_id
			)
		);

		return null !== $found;
	}

	/**
	 * Number of sponsors (archived ones excluded) per project id.
	 *
	 * @return array<int, int>
	 */
	public function sponsor_counts(): array {
		$rows = $this->wpdb->get_results(
			$this->wpdb->prepare(
				"SELECT sp.project_id, COUNT(*) AS total FROM %i sp INNER JOIN %i s ON s.id = sp.sponsor_id WHERE s.status <> 'archived' GROUP BY sp.project_id",
				$this->schema->table( 'sponsor_projects' ),
				$this->schema->table( 'sponsors' )
			),
			ARRAY_A
		);

		$counts = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$counts[ (int) $row['project_id'] ] = (int) $row['total'];
		}

		return $counts;
	}

	/**
	 * Creates a project or department.
	 *
	 * @param ProjectData $data Clean values.
	 *
	 * @return int New id, 0 on failure.
	 */
	public function insert( array $data ): int {
		$now = gmdate( 'Y-m-d H:i:s' );

		$inserted = $this->wpdb->insert(
			$this->schema->table( 'projects' ),
			$data + [
				'created_at' => $now,
				'updated_at' => $now,
			],
			[ '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s' ]
		);

		return false === $inserted ? 0 : (int) $this->wpdb->insert_id;
	}

	/**
	 * Updates a project or department.
	 *
	 * @param int         $id   Project id.
	 * @param ProjectData $data Clean values.
	 */
	public function update( int $id, array $data ): bool {
		$updated = $this->wpdb->update(
			$this->schema->table( 'projects' ),
			$data + [ 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ],
			[ 'id' => $id ],
			[ '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s' ],
			[ '%d' ]
		);

		return false !== $updated;
	}

	/**
	 * Deletes a project or department and its assignments to sponsors. The sponsors themselves stay.
	 *
	 * @param int $id Project id.
	 */
	public function delete( int $id ): bool {
		$this->wpdb->delete( $this->schema->table( 'sponsor_projects' ), [ 'project_id' => $id ], [ '%d' ] );

		return (bool) $this->wpdb->delete( $this->schema->table( 'projects' ), [ 'id' => $id ], [ '%d' ] );
	}
}
