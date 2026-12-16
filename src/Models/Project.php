<?php
/**
 * Project model.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Models;

/**
 * A project or a department that sponsors can be assigned to.
 */
final readonly class Project {

	public const TYPE_PROJECT    = 'project';
	public const TYPE_DEPARTMENT = 'department';

	/**
	 * Constructor.
	 *
	 * @param int    $id          Project id.
	 * @param string $type        TYPE_PROJECT or TYPE_DEPARTMENT.
	 * @param string $name        Name.
	 * @param string $slug        Unique slug, used in shortcodes.
	 * @param string $description Description.
	 * @param bool   $is_active   Whether it is offered for new assignments.
	 * @param int    $sort_order  Position in lists.
	 * @param bool   $is_public   Whether its name may appear as a heading on the website.
	 */
	public function __construct(
		public int $id,
		public string $type,
		public string $name,
		public string $slug,
		public string $description,
		public bool $is_active,
		public int $sort_order,
		public bool $is_public = false,
	) {}

	/**
	 * Creates a project from a database row.
	 *
	 * @param array<string, mixed> $row Database row.
	 */
	public static function from_row( array $row ): self {
		return new self(
			(int) $row['id'],
			self::TYPE_DEPARTMENT === $row['type'] ? self::TYPE_DEPARTMENT : self::TYPE_PROJECT,
			(string) $row['name'],
			(string) $row['slug'],
			(string) ( $row['description'] ?? '' ),
			(bool) $row['is_active'],
			(int) $row['sort_order'],
			(bool) ( $row['is_public'] ?? false ),
		);
	}
}
