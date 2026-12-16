<?php
/**
 * Migration state contract.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database;

/**
 * Persists which migrations have run, the run lock and the last failure.
 *
 * @phpstan-type MigrationError array{migration: string, message: string, time: int}
 */
interface MigrationState {

	/**
	 * Ids of all applied migrations with the UTC time they were applied.
	 *
	 * @return array<string, string>
	 */
	public function applied(): array;

	/**
	 * Records a migration as applied.
	 *
	 * @param string $id Migration id.
	 */
	public function mark_applied( string $id ): void;

	/**
	 * Tries to take the exclusive run lock.
	 *
	 * @return bool False if another process holds it.
	 */
	public function acquire_lock(): bool;

	/**
	 * Releases the run lock.
	 */
	public function release_lock(): void;

	/**
	 * The last failure, or null if the last run succeeded.
	 *
	 * @return MigrationError|null
	 */
	public function error(): ?array;

	/**
	 * Stores or clears the last failure.
	 *
	 * @param MigrationError|null $error Failure details, or null to clear.
	 */
	public function set_error( ?array $error ): void;
}
