<?php
/**
 * Display model.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Models;

/**
 * A saved configuration of a public sponsor display.
 */
final readonly class Display {

	/**
	 * Constructor.
	 *
	 * @param int                     $id       Display id.
	 * @param string                  $name     Name.
	 * @param string                  $slug     Unique slug, used in the shortcode.
	 * @param array<array-key, mixed> $settings Stored settings; validate with DisplaySettings::sanitize() before use.
	 */
	public function __construct(
		public int $id,
		public string $name,
		public string $slug,
		public array $settings,
	) {}

	/**
	 * Creates a display from a database row.
	 *
	 * @param array<string, mixed> $row Database row.
	 */
	public static function from_row( array $row ): self {
		$settings = json_decode( (string) ( $row['settings'] ?? '' ), true );

		return new self(
			(int) $row['id'],
			(string) $row['name'],
			(string) $row['slug'],
			is_array( $settings ) ? $settings : [],
		);
	}
}
