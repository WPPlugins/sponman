<?php
/**
 * Category model.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Models;

/**
 * A sponsor category, e.g. "Gold partner".
 */
final readonly class Category {

	/**
	 * Constructor.
	 *
	 * @param int    $id          Category id.
	 * @param string $name        Name.
	 * @param string $slug        Unique slug, used in shortcodes.
	 * @param string $description Description.
	 * @param string $color       Color as #rrggbb.
	 * @param int    $sort_order  Position in lists and public displays.
	 */
	public function __construct(
		public int $id,
		public string $name,
		public string $slug,
		public string $description,
		public string $color,
		public int $sort_order,
	) {}

	/**
	 * Creates a category from a database row.
	 *
	 * @param array<string, mixed> $row Database row.
	 */
	public static function from_row( array $row ): self {
		return new self(
			(int) $row['id'],
			(string) $row['name'],
			(string) $row['slug'],
			(string) ( $row['description'] ?? '' ),
			(string) ( $row['color'] ?? '' ),
			(int) $row['sort_order'],
		);
	}
}
