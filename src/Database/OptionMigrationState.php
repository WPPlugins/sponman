<?php
/**
 * Migration state stored in WordPress options.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- The lock needs atomic queries on the options table; all values go through prepare().

namespace SponMan\SponsorManager\Database;

use RuntimeException;
use SponMan\SponsorManager\Core\Options;
use wpdb;

/**
 * Keeps the migration state in the options table of the current site.
 *
 * @phpstan-import-type MigrationError from MigrationState
 */
final class OptionMigrationState implements MigrationState {

	/**
	 * Seconds after which a lock is treated as left behind by a crashed run.
	 */
	private const LOCK_TTL = 600;

	/**
	 * Constructor.
	 *
	 * @param wpdb $wpdb WordPress database object.
	 */
	public function __construct( private wpdb $wpdb ) {}

	/**
	 * {@inheritDoc}
	 */
	public function applied(): array {
		$applied = get_option( Options::MIGRATIONS, [] );

		if ( ! is_array( $applied ) ) {
			return [];
		}

		$clean = [];
		foreach ( $applied as $id => $time ) {
			if ( is_string( $id ) && is_string( $time ) ) {
				$clean[ $id ] = $time;
			}
		}

		return $clean;
	}

	/**
	 * {@inheritDoc}
	 */
	public function mark_applied( string $id ): void {
		$applied        = $this->applied();
		$applied[ $id ] = gmdate( 'Y-m-d H:i:s' );

		update_option( Options::MIGRATIONS, $applied, true );
	}

	/**
	 * {@inheritDoc}
	 */
	public function acquire_lock(): bool {
		// A plain INSERT IGNORE is atomic; add_option() is not, because it checks the cache first.
		$inserted = $this->wpdb->query(
			$this->sql(
				"INSERT IGNORE INTO %i ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )",
				$this->wpdb->options,
				Options::MIGRATION_LOCK,
				(string) time()
			)
		);

		if ( $inserted ) {
			return true;
		}
		$locked_at = (int) $this->wpdb->get_var(
			$this->sql(
				'SELECT option_value FROM %i WHERE option_name = %s',
				$this->wpdb->options,
				Options::MIGRATION_LOCK
			)
		);

		if ( time() - $locked_at < self::LOCK_TTL ) {
			return false;
		}

		// Take over a stale lock, but only if nobody else took it over in the meantime.
		$taken = $this->wpdb->query(
			$this->sql(
				'UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value = %s',
				$this->wpdb->options,
				(string) time(),
				Options::MIGRATION_LOCK,
				(string) $locked_at
			)
		);

		return (bool) $taken;
	}

	/**
	 * {@inheritDoc}
	 */
	public function release_lock(): void {
		$this->wpdb->delete( $this->wpdb->options, [ 'option_name' => Options::MIGRATION_LOCK ] );
	}

	/**
	 * {@inheritDoc}
	 */
	public function error(): ?array {
		$error = get_option( Options::MIGRATION_ERROR, null );

		if ( ! is_array( $error ) || ! isset( $error['migration'], $error['message'], $error['time'] ) ) {
			return null;
		}

		return [
			'migration' => (string) $error['migration'],
			'message'   => (string) $error['message'],
			'time'      => (int) $error['time'],
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function set_error( ?array $error ): void {
		if ( null === $error ) {
			delete_option( Options::MIGRATION_ERROR );
			return;
		}

		update_option( Options::MIGRATION_ERROR, $error, true );
	}

	/**
	 * Prepares a query and fails loudly instead of running an empty one.
	 *
	 * @param literal-string $query   Query with placeholders.
	 * @param string         ...$args Placeholder values.
	 *
	 * @throws RuntimeException If the query could not be prepared.
	 */
	private function sql( string $query, string ...$args ): string {
		$sql = $this->wpdb->prepare( $query, ...$args );

		if ( null === $sql ) {
			throw new RuntimeException( 'Could not prepare a migration state query.' );
		}

		return $sql;
	}
}
