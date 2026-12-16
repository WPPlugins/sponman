<?php
/**
 * Project service.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Sponsors;

use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Models\Project;

/**
 * Validates and saves projects and departments.
 *
 * @phpstan-type ProjectForm array{type: string, name: string, slug: string, description: string, is_active: bool, sort_order: int, is_public: bool}
 */
final class ProjectService {

	/**
	 * Constructor.
	 *
	 * @param ProjectRepository $projects Project repository.
	 */
	public function __construct( private ProjectRepository $projects ) {}

	/**
	 * The kinds of entries with their labels.
	 *
	 * @return array<string, string>
	 */
	public static function types(): array {
		return [
			Project::TYPE_PROJECT    => __( 'Project', 'sponman' ),
			Project::TYPE_DEPARTMENT => __( 'Department', 'sponman' ),
		];
	}

	/**
	 * Form values for a new entry.
	 *
	 * @return ProjectForm
	 */
	public function defaults(): array {
		return [
			'type'        => Project::TYPE_PROJECT,
			'name'        => '',
			'slug'        => '',
			'description' => '',
			'is_active'   => true,
			'sort_order'  => 0,
			'is_public'   => false,
		];
	}

	/**
	 * Form values of an existing entry.
	 *
	 * @param Project $project Project or department.
	 *
	 * @return ProjectForm
	 */
	public function form_values( Project $project ): array {
		return [
			'type'        => $project->type,
			'name'        => $project->name,
			'slug'        => $project->slug,
			'description' => $project->description,
			'is_active'   => $project->is_active,
			'sort_order'  => $project->sort_order,
			'is_public'   => $project->is_public,
		];
	}

	/**
	 * Validates the submitted values and creates or updates the entry.
	 *
	 * @param int                  $id  Project id, 0 to create a new one.
	 * @param array<string, mixed> $raw Unslashed form values.
	 */
	public function save( int $id, array $raw ): SaveResult {
		$errors = [];

		$type        = isset( $raw['type'] ) && Project::TYPE_DEPARTMENT === $raw['type'] ? Project::TYPE_DEPARTMENT : Project::TYPE_PROJECT;
		$name        = $this->text( $raw, 'name' );
		$slug_input  = $this->text( $raw, 'slug' );
		$description = isset( $raw['description'] ) && is_string( $raw['description'] ) ? sanitize_textarea_field( $raw['description'] ) : '';
		$is_active   = ! empty( $raw['is_active'] );
		$is_public   = ! empty( $raw['is_public'] );
		$sort_order  = isset( $raw['sort_order'] ) && is_numeric( $raw['sort_order'] ) ? (int) $raw['sort_order'] : 0;

		if ( '' === $name ) {
			$errors['name'] = __( 'Please enter a name.', 'sponman' );
		}

		$slug = sanitize_title( '' !== $slug_input ? $slug_input : $name );

		if ( '' !== $name && '' === $slug ) {
			$errors['slug'] = __( 'Please enter a short name using letters or digits.', 'sponman' );
		} elseif ( '' !== $slug && $this->projects->slug_exists( $slug, $id ) ) {
			if ( '' !== $slug_input ) {
				$errors['slug'] = __( 'This short name is already used by another project or department.', 'sponman' );
			} else {
				$slug = $this->unique_slug( $slug, $id );
			}
		}

		$values = [
			'type'        => $type,
			'name'        => $name,
			'slug'        => '' !== $slug_input ? $slug : '',
			'description' => $description,
			'is_active'   => $is_active,
			'sort_order'  => $sort_order,
			'is_public'   => $is_public,
		];

		if ( [] !== $errors ) {
			return new SaveResult( 0, $errors, $values );
		}

		$data = [
			'type'        => $type,
			'name'        => $name,
			'slug'        => $slug,
			'description' => $description,
			'is_active'   => $is_active ? 1 : 0,
			'sort_order'  => $sort_order,
			'is_public'   => $is_public ? 1 : 0,
		];

		if ( $id > 0 ) {
			$saved = $this->projects->update( $id, $data ) ? $id : 0;
		} else {
			$saved = $this->projects->insert( $data );
		}

		if ( 0 === $saved ) {
			return new SaveResult( 0, [ 'general' => __( 'The entry could not be saved. Please try again.', 'sponman' ) ], $values );
		}

		/**
		 * Fires after a project or department was created or changed.
		 *
		 * @param int $project_id Project id.
		 */
		do_action( 'sponman_project_saved', $saved );

		return new SaveResult( $saved );
	}

	/**
	 * Deletes a project or department. Its sponsors are kept.
	 *
	 * @param int $id Project id.
	 */
	public function delete( int $id ): bool {
		if ( ! $this->projects->delete( $id ) ) {
			return false;
		}

		/**
		 * Fires after a project or department was deleted.
		 *
		 * @param int $project_id Project id.
		 */
		do_action( 'sponman_project_deleted', $id );

		return true;
	}

	/**
	 * Appends a number to a slug until it is free.
	 *
	 * @param string $slug Base slug.
	 * @param int    $id   Entry that may keep its slug.
	 */
	private function unique_slug( string $slug, int $id ): string {
		$base   = mb_substr( $slug, 0, 180 );
		$suffix = 2;

		do {
			$candidate = $base . '-' . $suffix;
			++$suffix;
		} while ( $this->projects->slug_exists( $candidate, $id ) );

		return $candidate;
	}

	/**
	 * A single-line text value from the form.
	 *
	 * @param array<string, mixed> $raw Form values.
	 * @param string               $key Field name.
	 */
	private function text( array $raw, string $key ): string {
		$value = $raw[ $key ] ?? '';

		return is_string( $value ) ? mb_substr( sanitize_text_field( $value ), 0, 191 ) : '';
	}
}
