<?php
/**
 * Sponsor export.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Transfer;

use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Models\Sponsor;
use SponMan\SponsorManager\Sponsors\SponsorOptions;

/**
 * Writes all sponsors as CSV. The file contains internal data and is only offered to users with
 * the export capability; the columns match what the import reads.
 */
final class SponsorExporter {

	private const BATCH = 200;

	/**
	 * Constructor.
	 *
	 * @param SponsorRepository  $sponsors   Sponsor repository.
	 * @param CategoryRepository $categories Category repository.
	 * @param ProjectRepository  $projects   Project repository.
	 */
	public function __construct( private SponsorRepository $sponsors, private CategoryRepository $categories, private ProjectRepository $projects ) {}

	/**
	 * Writes the CSV to a stream.
	 *
	 * @param resource                                                    $stream    Open stream.
	 * @param string                                                      $delimiter One of Csv::DELIMITERS.
	 * @param array{status?: string, category_id?: int, project_id?: int} $filter Only sponsors with this status, category or project; empty for all.
	 *
	 * @return int Number of sponsors written.
	 */
	public function write( $stream, string $delimiter, array $filter = [] ): int {
		$status      = isset( SponsorOptions::statuses()[ $filter['status'] ?? '' ] ) ? (string) ( $filter['status'] ?? '' ) : '';
		$category_id = max( 0, $filter['category_id'] ?? 0 );
		$project_id  = max( 0, $filter['project_id'] ?? 0 );

		$delimiter = in_array( $delimiter, Csv::DELIMITERS, true ) ? $delimiter : ';';

		$category_names = [];
		foreach ( $this->categories->all() as $category ) {
			$category_names[ $category->id ] = $category->name;
		}

		$project_names = [];
		foreach ( $this->projects->all() as $project ) {
			$project_names[ $project->id ] = $project->name;
		}

		$statuses = SponsorOptions::statuses();
		$types    = SponsorOptions::types();

		// The byte order mark makes spreadsheet programs read the file as UTF-8.
		fwrite( $stream, "\xEF\xBB\xBF" . Csv::line( array_values( SponsorFields::all() ), $delimiter ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writes to the download stream.

		$count    = 0;
		$after_id = 0;

		do {
			$batch = $this->sponsors->batch( $after_id, self::BATCH );
			$full  = count( $batch ) === self::BATCH;

			foreach ( $batch as $sponsor ) {
				$after_id = $sponsor->id;

				if ( '' !== $status && $sponsor->status !== $status ) {
					continue;
				}
				if ( $category_id > 0 && ! in_array( $category_id, $this->sponsors->category_ids( $sponsor->id ), true ) ) {
					continue;
				}
				if ( $project_id > 0 && ! in_array( $project_id, $this->sponsors->project_ids( $sponsor->id ), true ) ) {
					continue;
				}

				++$count;

				fwrite( $stream, Csv::line( $this->cells( $sponsor, $statuses, $types, $category_names, $project_names ), $delimiter ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Writes to the download stream.
			}
		} while ( $full );

		return $count;
	}

	/**
	 * The choices for the export filter.
	 *
	 * @return array{statuses: array<string, string>, categories: array<int, string>, projects: array<int, string>}
	 */
	public function filter_options(): array {
		$categories = [];
		foreach ( $this->categories->all() as $category ) {
			$categories[ $category->id ] = $category->name;
		}

		$projects = [];
		foreach ( $this->projects->all() as $project ) {
			$projects[ $project->id ] = $project->name;
		}

		return [
			'statuses'   => SponsorOptions::statuses(),
			'categories' => $categories,
			'projects'   => $projects,
		];
	}

	/**
	 * The cells of one sponsor, in the order of SponsorFields::all().
	 *
	 * @param Sponsor               $sponsor        Sponsor.
	 * @param array<string, string> $statuses       Status labels.
	 * @param array<string, string> $types          Type labels.
	 * @param array<int, string>    $category_names Category names by id.
	 * @param array<int, string>    $project_names  Project names by id.
	 *
	 * @return list<string>
	 */
	private function cells( Sponsor $sponsor, array $statuses, array $types, array $category_names, array $project_names ): array {
		$names = static function ( array $ids, array $lookup ): string {
			$found = [];
			foreach ( $ids as $id ) {
				if ( isset( $lookup[ $id ] ) ) {
					$found[] = $lookup[ $id ];
				}
			}

			return implode( ' ' . SponsorFields::LIST_SEPARATOR . ' ', $found );
		};

		$values = [
			'sponsor_number'     => $sponsor->sponsor_number,
			'name'               => $sponsor->name,
			'legal_form'         => $sponsor->legal_form,
			'sponsor_type'       => $types[ $sponsor->sponsor_type ] ?? $sponsor->sponsor_type,
			'industry'           => $sponsor->industry,
			'status'             => $statuses[ $sponsor->status ] ?? $sponsor->status,
			'street'             => $sponsor->street,
			'postal_code'        => $sponsor->postal_code,
			'city'               => $sponsor->city,
			'country'            => $sponsor->country,
			'phone'              => $sponsor->phone,
			'email'              => $sponsor->email,
			'website'            => $sponsor->website,
			'description'        => $sponsor->description,
			'internal_notes'     => $sponsor->internal_notes,
			'first_contact_date' => $sponsor->first_contact_date,
			'sponsor_since'      => $sponsor->sponsor_since,
			'sort_order'         => (string) $sponsor->sort_order,
			'is_public'          => $sponsor->is_public ? __( 'Yes', 'sponman' ) : __( 'No', 'sponman' ),
			'categories'         => $names( $this->sponsors->category_ids( $sponsor->id ), $category_names ),
			'projects'           => $names( $this->sponsors->project_ids( $sponsor->id ), $project_names ),
		];

		$cells = [];
		foreach ( array_keys( SponsorFields::all() ) as $field ) {
			$cells[] = $values[ $field ];
		}

		return $cells;
	}
}
