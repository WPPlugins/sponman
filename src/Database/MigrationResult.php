<?php
/**
 * Migration run result.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database;

/**
 * Outcome of one migrator run.
 */
final readonly class MigrationResult {

	/**
	 * Constructor.
	 *
	 * @param list<string> $applied Ids of the migrations applied in this run.
	 * @param bool         $locked  True if nothing ran because another process holds the lock.
	 * @param string|null  $failed  Id of the migration that failed, if any.
	 * @param string|null  $error   Failure message, if any.
	 */
	public function __construct(
		public array $applied = [],
		public bool $locked = false,
		public ?string $failed = null,
		public ?string $error = null,
	) {}

	/**
	 * Whether the database is now up to date.
	 */
	public function ok(): bool {
		return ! $this->locked && null === $this->failed;
	}
}
