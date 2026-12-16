<?php
/**
 * Display service.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Frontend;

use SponMan\SponsorManager\Database\Repositories\DisplayRepository;
use SponMan\SponsorManager\Models\Display;
use SponMan\SponsorManager\Sponsors\SaveResult;

/**
 * Validates and saves display configurations.
 *
 * @phpstan-import-type Settings from DisplaySettings
 */
final class DisplayService {

	public const DEFAULT_BACKGROUND = '#ffffff';
	public const DEFAULT_BORDER     = '#dcdcde';

	/**
	 * Constructor.
	 *
	 * @param DisplayRepository $displays Display repository.
	 */
	public function __construct( private DisplayRepository $displays ) {}

	/**
	 * Form values for a new display.
	 *
	 * @return array{name: string, slug: string, settings: Settings}
	 */
	public function defaults(): array {
		return [
			'name'     => '',
			'slug'     => '',
			'settings' => DisplaySettings::defaults(),
		];
	}

	/**
	 * Form values of an existing display.
	 *
	 * @param Display $display Display.
	 *
	 * @return array{name: string, slug: string, settings: Settings}
	 */
	public function form_values( Display $display ): array {
		return [
			'name'     => $display->name,
			'slug'     => $display->slug,
			'settings' => DisplaySettings::sanitize( $display->settings ),
		];
	}

	/**
	 * Turns the settings part of the form into clean settings.
	 *
	 * The form sends a checkbox next to each color; an unchecked box means "no color".
	 *
	 * @param array<array-key, mixed> $raw Unslashed form values.
	 *
	 * @return Settings
	 */
	public function settings_from_form( array $raw ): array {
		foreach ( [ 'background', 'border' ] as $color ) {
			if ( true !== DisplaySettings::to_bool( $raw[ $color . '_enabled' ] ?? false ) ) {
				$raw[ $color ] = '';
			}
		}

		// Saved displays select categories and projects by id, so renaming one does not break them.
		$raw['categories'] = [];
		$raw['projects']   = [];
		$raw['ids']        = [];
		foreach ( [ 'category_ids', 'project_ids' ] as $key ) {
			if ( ! isset( $raw[ $key ] ) || ! is_array( $raw[ $key ] ) ) {
				$raw[ $key ] = [];
			}
		}

		return DisplaySettings::sanitize( $raw );
	}

	/**
	 * Validates the submitted values and creates or updates the display.
	 *
	 * @param int                  $id  Display id, 0 to create a new one.
	 * @param array<string, mixed> $raw Unslashed form values: name, slug, settings.
	 */
	public function save( int $id, array $raw ): SaveResult {
		$errors = [];

		$name       = isset( $raw['name'] ) && is_string( $raw['name'] ) ? mb_substr( sanitize_text_field( $raw['name'] ), 0, 191 ) : '';
		$slug_input = isset( $raw['slug'] ) && is_string( $raw['slug'] ) ? mb_substr( sanitize_text_field( $raw['slug'] ), 0, 191 ) : '';
		$settings   = $this->settings_from_form( isset( $raw['settings'] ) && is_array( $raw['settings'] ) ? $raw['settings'] : [] );

		if ( '' === $name ) {
			$errors['name'] = __( 'Please enter a name.', 'sponman' );
		}

		$slug = sanitize_title( '' !== $slug_input ? $slug_input : $name );

		if ( '' !== $name && '' === $slug ) {
			$errors['slug'] = __( 'Please enter a short name using letters or digits.', 'sponman' );
		} elseif ( '' !== $slug && $this->displays->slug_exists( $slug, $id ) ) {
			if ( '' !== $slug_input ) {
				$errors['slug'] = __( 'This short name is already used by another display.', 'sponman' );
			} else {
				$slug = $this->unique_slug( $slug, $id );
			}
		}

		$values = [
			'name'     => $name,
			'slug'     => '' !== $slug_input ? $slug : '',
			'settings' => $settings,
		];

		if ( [] !== $errors ) {
			return new SaveResult( 0, $errors, $values );
		}

		$stored = $settings;
		unset( $stored['ids'], $stored['categories'], $stored['projects'] );

		$data = [
			'name'     => $name,
			'slug'     => $slug,
			'layout'   => $settings['layout'],
			'settings' => (string) wp_json_encode( $stored ),
		];

		if ( $id > 0 ) {
			$saved = $this->displays->update( $id, $data ) ? $id : 0;
		} else {
			$saved = $this->displays->insert( $data );
		}

		if ( 0 === $saved ) {
			return new SaveResult( 0, [ 'general' => __( 'The display could not be saved. Please try again.', 'sponman' ) ], $values );
		}

		/**
		 * Fires after a display configuration was created or changed.
		 *
		 * @param int $display_id Display id.
		 */
		do_action( 'sponman_display_saved', $saved );

		return new SaveResult( $saved );
	}

	/**
	 * Creates a copy of a display with all its settings, as a starting point for a new one.
	 *
	 * @param int $id Display to copy.
	 *
	 * @return int Id of the copy, 0 if the display does not exist or the copy could not be saved.
	 */
	public function duplicate( int $id ): int {
		$display = $this->displays->find( $id );

		if ( null === $display ) {
			return 0;
		}

		/* translators: %s: name of the display that was copied. */
		$name = mb_substr( sprintf( __( '%s (copy)', 'sponman' ), $display->name ), 0, 191 );
		$slug = $this->unique_slug( $display->slug, 0 );

		// Stored settings go through the same validation as on every read.
		$settings = DisplaySettings::sanitize( $display->settings );
		unset( $settings['ids'], $settings['categories'], $settings['projects'] );

		$copy = $this->displays->insert(
			[
				'name'     => $name,
				'slug'     => $slug,
				'layout'   => $settings['layout'],
				'settings' => (string) wp_json_encode( $settings ),
			]
		);

		if ( $copy > 0 ) {
			/** This action is documented in src/Frontend/DisplayService.php */
			do_action( 'sponman_display_saved', $copy );
		}

		return $copy;
	}

	/**
	 * Deletes a display. Shortcodes that use it show nothing afterwards.
	 *
	 * @param int $id Display id.
	 */
	public function delete( int $id ): bool {
		if ( ! $this->displays->delete( $id ) ) {
			return false;
		}

		/**
		 * Fires after a display configuration was deleted.
		 *
		 * @param int $display_id Display id.
		 */
		do_action( 'sponman_display_deleted', $id );

		return true;
	}

	/**
	 * Appends a number to a slug until it is free.
	 *
	 * @param string $slug Base slug.
	 * @param int    $id   Display that may keep its slug.
	 */
	private function unique_slug( string $slug, int $id ): string {
		$base   = mb_substr( $slug, 0, 180 );
		$suffix = 2;

		do {
			$candidate = $base . '-' . $suffix;
			++$suffix;
		} while ( $this->displays->slug_exists( $candidate, $id ) );

		return $candidate;
	}
}
