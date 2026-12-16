<?php
/**
 * Sample data.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Queries on the plugin's own tables; every value goes through prepare().

namespace SponMan\SponsorManager\Setup;

use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Frontend\DisplayService;
use SponMan\SponsorManager\Models\Project;
use SponMan\SponsorManager\Sponsors\CategoryService;
use SponMan\SponsorManager\Sponsors\ProjectService;
use SponMan\SponsorManager\Sponsors\SponsorService;
use WP_Post;
use wpdb;

/**
 * Creates clearly marked sample records (sponsors with logos, categories, a project and a display)
 * and removes exactly those again.
 *
 * Sample records carry is_sample = 1 in the database, sample logos a post meta entry. Removing
 * them never touches records or images the user created.
 */
final class SampleData {

	/**
	 * Post meta key that marks a logo in the media library as sample.
	 */
	public const LOGO_META = '_sponman_sample';

	/**
	 * Constructor.
	 *
	 * @param wpdb              $wpdb             WordPress database object.
	 * @param Schema            $schema           Schema helper.
	 * @param SponsorService    $sponsor_service  Sponsor service.
	 * @param CategoryService   $category_service Category service.
	 * @param SponsorRepository $sponsors         Sponsor repository.
	 * @param ProjectService    $project_service  Project service.
	 * @param DisplayService    $display_service  Display service.
	 */
	public function __construct(
		private wpdb $wpdb,
		private Schema $schema,
		private SponsorService $sponsor_service,
		private CategoryService $category_service,
		private SponsorRepository $sponsors,
		private ProjectService $project_service,
		private DisplayService $display_service,
	) {}

	/**
	 * Number of sample records.
	 *
	 * @return array{sponsors: int, categories: int, projects: int, displays: int, logos: int}
	 */
	public function count(): array {
		return [
			'sponsors'   => count( $this->ids( 'sponsors' ) ),
			'categories' => count( $this->ids( 'categories' ) ),
			'projects'   => count( $this->ids( 'projects' ) ),
			'displays'   => count( $this->ids( 'displays' ) ),
			'logos'      => count( self::logo_ids() ),
		];
	}

	/**
	 * Whether any sample record exists.
	 */
	public function present(): bool {
		return array_sum( $this->count() ) > 0;
	}

	/**
	 * Creates the sample records, unless there are some already.
	 *
	 * @param bool $can_publish Whether the sample sponsors may be shown on the website.
	 *
	 * @return int Number of sponsors created.
	 */
	public function create( bool $can_publish ): int {
		if ( $this->present() ) {
			return 0;
		}

		$category_ids = [];
		$categories   = [
			[ __( 'Main sponsor (sample)', 'sponman' ), '#b8860b' ],
			[ __( 'Partner (sample)', 'sponman' ), '#0f4c81' ],
		];

		foreach ( $categories as $index => [ $name, $color ] ) {
			$result = $this->category_service->save(
				0,
				[
					'name'       => $name,
					'color'      => $color,
					'sort_order' => (string) ( 900 + $index ),
				]
			);

			if ( $result->id > 0 && $result->ok() ) {
				$category_ids[] = $result->id;
				$this->mark( 'categories', $result->id );
			}
		}

		$project_id = 0;
		$result     = $this->project_service->save(
			0,
			[
				'type'        => Project::TYPE_PROJECT,
				'name'        => __( 'Summer festival (sample)', 'sponman' ),
				'description' => __( 'Sample project created by the setup assistant.', 'sponman' ),
				'is_active'   => '1',
				'sort_order'  => '900',
			]
		);

		if ( $result->id > 0 && $result->ok() ) {
			$project_id = $result->id;
			$this->mark( 'projects', $project_id );
		}

		// Name, description, category, logo file, part of the sample project.
		$sponsors = [
			[ __( 'Sample sponsor: Miller Bakery', 'sponman' ), __( 'Family bakery that has supported us for many years.', 'sponman' ), 0, 'a', true ],
			[ __( 'Sample sponsor: Becker Cycles', 'sponman' ), __( 'Bicycle shop and workshop in the town centre.', 'sponman' ), 1, 'b', true ],
			[ __( 'Sample sponsor: Town Savings Bank', 'sponman' ), __( 'Regional bank and partner of our youth work.', 'sponman' ), 1, 'c', false ],
		];

		$created = 0;
		foreach ( $sponsors as $index => [ $name, $description, $category, $logo, $in_project ] ) {
			$result = $this->sponsor_service->save(
				0,
				[
					'name'           => $name,
					'status'         => 'active',
					'description'    => $description,
					'website'        => 'https://example.com/',
					'sponsor_since'  => gmdate( 'Y' ) . '-01-01',
					'internal_notes' => __( 'Sample record created by the setup assistant.', 'sponman' ),
					'sort_order'     => (string) ( 900 + $index ),
					'is_public'      => '1',
					'logo_id'        => (string) $this->import_logo( $logo, $name ),
					'categories'     => isset( $category_ids[ $category ] ) ? [ (string) $category_ids[ $category ] ] : [],
					'projects'       => $in_project && $project_id > 0 ? [ (string) $project_id ] : [],
				],
				$can_publish
			);

			if ( $result->id > 0 && $result->ok() ) {
				$this->mark( 'sponsors', $result->id );
				++$created;
			}
		}

		$result = $this->display_service->save(
			0,
			[
				'name'     => __( 'Sample display', 'sponman' ),
				'settings' => [
					'layout'       => 'grid',
					'columns'      => '3',
					'names'        => '1',
					'group'        => '1',
					'category_ids' => array_map( 'strval', $category_ids ),
				],
			]
		);

		if ( $result->id > 0 && $result->ok() ) {
			$this->mark( 'displays', $result->id );
		}

		return $created;
	}

	/**
	 * Removes all sample records and sample logos.
	 *
	 * @return int Number of records removed.
	 */
	public function remove(): int {
		$removed = 0;

		foreach ( $this->ids( 'displays' ) as $id ) {
			if ( $this->display_service->delete( $id ) ) {
				++$removed;
			}
		}

		foreach ( $this->ids( 'sponsors' ) as $id ) {
			if ( $this->sponsors->delete( $id ) ) {
				++$removed;

				/** This action is documented in src/Sponsors/SponsorService.php */
				do_action( 'sponman_sponsor_deleted', $id );
			}
		}

		foreach ( $this->ids( 'projects' ) as $id ) {
			if ( $this->project_service->delete( $id ) ) {
				++$removed;
			}
		}

		foreach ( $this->ids( 'categories' ) as $id ) {
			if ( $this->category_service->delete( $id ) ) {
				++$removed;
			}
		}

		return $removed + self::remove_logos();
	}

	/**
	 * Ids of the sample logos in the media library.
	 *
	 * @return list<int>
	 */
	public static function logo_ids(): array {
		$ids = get_posts(
			[
				'post_type'        => 'attachment',
				'post_status'      => 'any',
				'posts_per_page'   => 50,
				'fields'           => 'ids',
				'meta_key'         => self::LOGO_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A handful of images, run on a few admin pages only.
				'orderby'          => 'ID',
				'order'            => 'ASC',
				// get_posts() switches the query filters off by default, which Plugin Check does not accept.
				'suppress_filters' => false,
			]
		);

		return array_map( 'intval', array_values( $ids ) );
	}

	/**
	 * Deletes the sample logos together with their files.
	 *
	 * @return int Number of logos deleted.
	 */
	public static function remove_logos(): int {
		$removed = 0;

		foreach ( self::logo_ids() as $id ) {
			if ( wp_delete_attachment( $id, true ) instanceof WP_Post ) {
				++$removed;
			}
		}

		return $removed;
	}

	/**
	 * Copies a bundled sample logo into the media library.
	 *
	 * @param string $logo  Letter of the bundled file.
	 * @param string $title Title and alternative text.
	 *
	 * @return int Attachment id, 0 if the logo could not be added.
	 */
	private function import_logo( string $logo, string $title ): int {
		$source = SPONMAN_DIR . '/assets/img/sample-logo-' . $logo . '.png';

		if ( ! current_user_can( 'upload_files' ) || ! is_readable( $source ) ) {
			return 0;
		}

		$content = file_get_contents( $source ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file shipped with the plugin.
		$upload  = false !== $content ? wp_upload_bits( 'sponsor-manager-sample-logo-' . $logo . '.png', null, $content ) : [ 'error' => true ];

		if ( ! empty( $upload['error'] ) || ! isset( $upload['file'], $upload['url'] ) ) {
			return 0;
		}

		$id = wp_insert_attachment(
			[
				'post_title'     => $title,
				'post_mime_type' => 'image/png',
				'post_status'    => 'inherit',
				'guid'           => $upload['url'],
			],
			$upload['file']
		);

		if ( 0 === $id ) {
			wp_delete_file( $upload['file'] );

			return 0;
		}

		// Marked first, so the logo is removed with the sample data whatever happens next.
		update_post_meta( $id, self::LOGO_META, '1' );
		update_post_meta( $id, '_wp_attachment_image_alt', $title );

		// Loaded on every admin page already; only other callers (REST, WP-CLI) need the file.
		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );

		return $id;
	}

	/**
	 * Ids of the sample records in a table.
	 *
	 * @param 'sponsors'|'categories'|'projects'|'displays' $table Short table name.
	 *
	 * @return list<int>
	 */
	private function ids( string $table ): array {
		if ( ! $this->schema->table_exists( $table ) ) {
			return [];
		}

		$ids = $this->wpdb->get_col(
			$this->wpdb->prepare( 'SELECT id FROM %i WHERE is_sample = 1 ORDER BY id ASC', $this->schema->table( $table ) )
		);

		return array_map( 'intval', array_values( $ids ) );
	}

	/**
	 * Marks a record as sample.
	 *
	 * @param 'sponsors'|'categories'|'projects'|'displays' $table Short table name.
	 * @param int                                           $id    Record id.
	 */
	private function mark( string $table, int $id ): void {
		$this->wpdb->update( $this->schema->table( $table ), [ 'is_sample' => 1 ], [ 'id' => $id ], [ '%d' ], [ '%d' ] );
	}
}
