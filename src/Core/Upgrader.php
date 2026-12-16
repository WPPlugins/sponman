<?php
/**
 * Installation upgrader.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

use SponMan\SponsorManager\Database\MigrationResult;
use SponMan\SponsorManager\Database\MigrationState;
use SponMan\SponsorManager\Database\Migrator;
use SponMan\SponsorManager\Security\Capabilities;

/**
 * Brings database tables, capabilities and the stored version up to date.
 *
 * @phpstan-import-type MigrationError from MigrationState
 */
final class Upgrader {

	/**
	 * Seconds to wait before a failed migration is retried automatically.
	 */
	private const RETRY_AFTER = 3600;

	/**
	 * Constructor.
	 *
	 * @param Container      $container    Service container, handed to modules that build their migrations.
	 * @param ModuleRegistry $modules      Registered modules.
	 * @param Migrator       $migrator     Migration runner.
	 * @param MigrationState $state        Migration state.
	 * @param Capabilities   $capabilities Capability management.
	 */
	public function __construct(
		private Container $container,
		private ModuleRegistry $modules,
		private Migrator $migrator,
		private MigrationState $state,
		private Capabilities $capabilities,
	) {}

	/**
	 * Applies everything that is pending.
	 *
	 * @param bool $force Retry a previously failed migration immediately.
	 *
	 * @return MigrationResult|null Null if a recent failure is still waiting for its automatic retry.
	 */
	public function run( bool $force ): ?MigrationResult {
		$migrations = $this->modules->migrations( $this->container );
		$result     = new MigrationResult();

		if ( [] !== $this->migrator->pending( $migrations ) ) {
			$error = $this->state->error();

			if ( ! $force && null !== $error && time() - $error['time'] < self::RETRY_AFTER ) {
				return null;
			}

			$result = $this->migrator->run( $migrations );
		}

		$this->capabilities->sync();
		$this->remember_tables();

		if ( $result->ok() && get_option( Options::VERSION ) !== SPONMAN_VERSION ) {
			update_option( Options::VERSION, SPONMAN_VERSION, true );
		}

		return $result;
	}

	/**
	 * Remembers the tables of all modules. Tables of a module that is no longer registered stay
	 * in the list: its data is still there.
	 */
	private function remember_tables(): void {
		$stored = get_option( Options::MODULE_TABLES, [] );
		$stored = is_array( $stored ) ? array_values( array_filter( $stored, 'is_string' ) ) : [];
		$tables = array_values( array_unique( array_merge( $this->modules->tables(), $stored ) ) );

		if ( $tables !== $stored ) {
			update_option( Options::MODULE_TABLES, $tables, true );
		}
	}

	/**
	 * Ids of all known migrations, in run order.
	 *
	 * @return list<string>
	 */
	public function known(): array {
		return array_map(
			static fn( $migration ): string => $migration->id(),
			$this->modules->migrations( $this->container )
		);
	}

	/**
	 * Ids of the migrations that still have to run.
	 *
	 * @return list<string>
	 */
	public function pending(): array {
		return array_map(
			static fn( $migration ): string => $migration->id(),
			$this->migrator->pending( $this->modules->migrations( $this->container ) )
		);
	}

	/**
	 * The last migration failure, if any.
	 *
	 * @return MigrationError|null
	 */
	public function error(): ?array {
		return $this->state->error();
	}
}
