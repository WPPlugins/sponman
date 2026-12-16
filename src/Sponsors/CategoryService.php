<?php
/**
 * Category service.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Sponsors;

use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Models\Category;

/**
 * Validates and saves sponsor categories.
 *
 * @phpstan-type CategoryForm array{name: string, slug: string, description: string, color: string, sort_order: int}
 */
final class CategoryService {

	public const DEFAULT_COLOR = '#50575e';

	/**
	 * Constructor.
	 *
	 * @param CategoryRepository $categories Category repository.
	 */
	public function __construct( private CategoryRepository $categories ) {}

	/**
	 * Form values for a new category.
	 *
	 * @return CategoryForm
	 */
	public function defaults(): array {
		return [
			'name'        => '',
			'slug'        => '',
			'description' => '',
			'color'       => self::DEFAULT_COLOR,
			'sort_order'  => 0,
		];
	}

	/**
	 * Form values of an existing category.
	 *
	 * @param Category $category Category.
	 *
	 * @return CategoryForm
	 */
	public function form_values( Category $category ): array {
		return [
			'name'        => $category->name,
			'slug'        => $category->slug,
			'description' => $category->description,
			'color'       => '' !== $category->color ? $category->color : self::DEFAULT_COLOR,
			'sort_order'  => $category->sort_order,
		];
	}

	/**
	 * Validates the submitted values and creates or updates the category.
	 *
	 * @param int                  $id  Category id, 0 to create a new one.
	 * @param array<string, mixed> $raw Unslashed form values.
	 */
	public function save( int $id, array $raw ): SaveResult {
		$errors = [];

		$name        = $this->text( $raw, 'name', 191 );
		$slug_input  = $this->text( $raw, 'slug', 191 );
		$description = isset( $raw['description'] ) && is_string( $raw['description'] ) ? sanitize_textarea_field( $raw['description'] ) : '';
		$color       = sanitize_hex_color( $this->text( $raw, 'color', 7 ) );
		$color       = is_string( $color ) && 7 === strlen( $color ) ? $color : self::DEFAULT_COLOR;
		$sort_order  = isset( $raw['sort_order'] ) && is_numeric( $raw['sort_order'] ) ? (int) $raw['sort_order'] : 0;

		if ( '' === $name ) {
			$errors['name'] = __( 'Please enter a name.', 'sponman' );
		}

		$slug = sanitize_title( '' !== $slug_input ? $slug_input : $name );

		if ( '' !== $name && '' === $slug ) {
			$errors['slug'] = __( 'Please enter a short name using letters or digits.', 'sponman' );
		} elseif ( '' !== $slug && $this->categories->slug_exists( $slug, $id ) ) {
			if ( '' !== $slug_input ) {
				$errors['slug'] = __( 'This short name is already used by another category.', 'sponman' );
			} else {
				$slug = $this->unique_slug( $slug, $id );
			}
		}

		$values = [
			'name'        => $name,
			'slug'        => '' !== $slug_input ? $slug : '',
			'description' => $description,
			'color'       => $color,
			'sort_order'  => $sort_order,
		];

		if ( [] !== $errors ) {
			return new SaveResult( 0, $errors, $values );
		}

		$data = [
			'name'        => $name,
			'slug'        => $slug,
			'description' => $description,
			'color'       => $color,
			'sort_order'  => $sort_order,
		];

		if ( $id > 0 ) {
			$saved = $this->categories->update( $id, $data ) ? $id : 0;
		} else {
			$saved = $this->categories->insert( $data );
		}

		if ( 0 === $saved ) {
			return new SaveResult( 0, [ 'general' => __( 'The category could not be saved. Please try again.', 'sponman' ) ], $values );
		}

		/**
		 * Fires after a category was created or changed.
		 *
		 * @param int $category_id Category id.
		 */
		do_action( 'sponman_category_saved', $saved );

		return new SaveResult( $saved );
	}

	/**
	 * Deletes a category. Sponsors of the category are kept.
	 *
	 * @param int $id Category id.
	 */
	public function delete( int $id ): bool {
		if ( ! $this->categories->delete( $id ) ) {
			return false;
		}

		/**
		 * Fires after a category was deleted.
		 *
		 * @param int $category_id Category id.
		 */
		do_action( 'sponman_category_deleted', $id );

		return true;
	}

	/**
	 * Appends a number to a slug until it is free.
	 *
	 * @param string $slug Base slug.
	 * @param int    $id   Category that may keep its slug.
	 */
	private function unique_slug( string $slug, int $id ): string {
		$base   = mb_substr( $slug, 0, 180 );
		$suffix = 2;

		do {
			$candidate = $base . '-' . $suffix;
			++$suffix;
		} while ( $this->categories->slug_exists( $candidate, $id ) );

		return $candidate;
	}

	/**
	 * A single-line text value from the form.
	 *
	 * @param array<string, mixed> $raw    Form values.
	 * @param string               $key    Field name.
	 * @param int                  $length Maximum length.
	 */
	private function text( array $raw, string $key, int $length ): string {
		$value = $raw[ $key ] ?? '';

		return is_string( $value ) ? mb_substr( sanitize_text_field( $value ), 0, $length ) : '';
	}
}
