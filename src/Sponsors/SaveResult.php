<?php
/**
 * Result of saving a form.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Sponsors;

/**
 * Outcome of saving a sponsor or category.
 */
final readonly class SaveResult {

	/**
	 * Constructor.
	 *
	 * @param int                   $id     Id of the saved record, 0 if nothing was saved.
	 * @param array<string, string> $errors Translated error messages by field name.
	 * @param array<string, mixed>  $values Cleaned form values, to show the form again after an error.
	 */
	public function __construct(
		public int $id,
		public array $errors = [],
		public array $values = [],
	) {}

	/**
	 * Whether the record was saved.
	 */
	public function ok(): bool {
		return [] === $this->errors && $this->id > 0;
	}
}
