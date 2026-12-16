<?php
/**
 * Migration runner.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database;

use LogicException;
use Throwable;
use SponMan\SponsorManager\Database\Migrations\Migration;

/**
 * Applies pending migrations in order, one process at a time.
 */
final class Migrator {

	/**
	 * Constructor.
	 *
	 * @param MigrationState $state Where applied migrations, lock and errors are kept.
	 */
	public function __construct( private MigrationState $state ) {}

	/**
	 * Migrations that have not been applied yet, in the given order.
	 *
	 * @param list<Migration> $migrations All known migrations.
	 *
	 * @return list<Migration>
	 *
	 * @throws LogicException If two migrations share an id.
	 */
	public function pending( array $migrations ): array {
		$applied = $this->state->applied();
		$seen    = [];
		$pending = [];

		foreach ( $migrations as $migration ) {
			$id = $migration->id();

			if ( isset( $seen[ $id ] ) ) {
				throw new LogicException( sprintf( 'Duplicate migration id "%s".', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
			}
			$seen[ $id ] = true;

			if ( ! isset( $applied[ $id ] ) ) {
				$pending[] = $migration;
			}
		}

		return $pending;
	}

	/**
	 * Applies all pending migrations and stops at the first failure.
	 *
	 * @param list<Migration> $migrations All known migrations.
	 */
	public function run( array $migrations ): MigrationResult {
		if ( [] === $this->pending( $migrations ) ) {
			return new MigrationResult();
		}

		if ( ! $this->state->acquire_lock() ) {
			return new MigrationResult( locked: true );
		}

		$done = [];

		try {
			// Read again under the lock: another process may have finished in the meantime.
			foreach ( $this->pending( $migrations ) as $migration ) {
				$id = $migration->id();

				try {
					$migration->up();
				} catch ( Throwable $e ) {
					$this->state->set_error(
						[
							'migration' => $id,
							'message'   => $e->getMessage(),
							'time'      => time(),
						]
					);

					return new MigrationResult( applied: $done, failed: $id, error: $e->getMessage() );
				}

				$this->state->mark_applied( $id );
				$done[] = $id;
			}

			$this->state->set_error( null );

			return new MigrationResult( applied: $done );
		} finally {
			$this->state->release_lock();
		}
	}
}
