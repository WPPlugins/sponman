<?php
/**
 * Schema helper.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Schema changes on the plugin's own tables cannot use the WordPress data APIs or caching.

namespace SponMan\SponsorManager\Database;

use RuntimeException;
use wpdb;

/**
 * Table names and table creation for the plugin's own tables.
 */
final class Schema {

	/**
	 * Prefix of all plugin tables, placed after the WordPress table prefix.
	 */
	public const PREFIX = 'sponman_';

	/**
	 * Constructor.
	 *
	 * @param wpdb $wpdb WordPress database object.
	 */
	public function __construct( private wpdb $wpdb ) {}

	/**
	 * Full table name including the WordPress prefix of the current site.
	 *
	 * @param string $name Short table name, e.g. "sponsors".
	 */
	public function table( string $name ): string {
		return $this->wpdb->prefix . self::PREFIX . $name;
	}

	/**
	 * Whether a plugin table exists.
	 *
	 * @param string $name Short table name.
	 */
	public function table_exists( string $name ): bool {
		$table = $this->table( $name );
		return $this->wpdb->get_var( $this->wpdb->prepare( 'SHOW TABLES LIKE %s', $this->wpdb->esc_like( $table ) ) ) === $table;
	}

	/**
	 * Creates a table, or brings an existing one up to the given definition.
	 *
	 * The definition follows the dbDelta() rules: one column or key per line,
	 * two spaces after PRIMARY KEY, KEY instead of INDEX.
	 *
	 * @param string $name       Short table name.
	 * @param string $definition Column and key definitions without the surrounding parentheses.
	 *
	 * @throws RuntimeException If the table does not exist afterwards or the database reported an error.
	 */
	public function create_table( string $name, string $definition ): void {
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$table = $this->table( $name );
		$sql   = "CREATE TABLE {$table} (\n" . trim( $definition ) . "\n) " . $this->wpdb->get_charset_collate() . ';';

		$this->wpdb->last_error = '';
		$show_errors            = $this->wpdb->hide_errors();

		dbDelta( $sql );

		$this->wpdb->show_errors( $show_errors );

		$error = $this->last_error();

		if ( '' !== $error ) {
			throw new RuntimeException( sprintf( 'Could not create or update table %s: %s', $table, $error ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		if ( ! $this->table_exists( $name ) ) {
			throw new RuntimeException( sprintf( 'Table %s was not created.', $table ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}
	}

	/**
	 * Drops a plugin table if it exists.
	 *
	 * @param string $name Short table name.
	 */
	public function drop_table( string $name ): void {
		$table = $this->table( $name );
		$this->wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
	}

	/**
	 * The error message of the most recent query, or an empty string.
	 */
	private function last_error(): string {
		return $this->wpdb->last_error;
	}
}
