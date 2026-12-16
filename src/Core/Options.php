<?php
/**
 * Option names.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

/**
 * Names of the WordPress options the free plugin owns.
 */
final class Options {

	public const VERSION           = 'sponman_version';
	public const SETTINGS          = 'sponman_settings';
	public const MIGRATIONS        = 'sponman_migrations';
	public const MIGRATION_LOCK    = 'sponman_migration_lock';
	public const MIGRATION_ERROR   = 'sponman_migration_error';
	public const CAPABILITIES_HASH = 'sponman_capabilities_hash';

	/**
	 * Capabilities the installation has already handed out, so only new ones get their defaults.
	 */
	public const KNOWN_CAPABILITIES = 'sponman_known_capabilities';

	/**
	 * Tables of all modules that were ever registered on this site, for uninstall.
	 */
	public const MODULE_TABLES = 'sponman_module_tables';

	/**
	 * State of the setup assistant: "done" or "skipped"; missing while it was never used.
	 */
	public const SETUP = 'sponman_setup';

	/**
	 * Generation number of the cache for public sponsor displays.
	 */
	public const PUBLIC_CACHE_GENERATION = 'sponman_public_cache_generation';

	/**
	 * Key in the settings option that allows removing all data on uninstall.
	 */
	public const SETTING_DELETE_DATA = 'delete_data_on_uninstall';

	/**
	 * All option names, for uninstall.
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return [
			self::VERSION,
			self::SETTINGS,
			self::MIGRATIONS,
			self::MIGRATION_LOCK,
			self::MIGRATION_ERROR,
			self::CAPABILITIES_HASH,
			self::KNOWN_CAPABILITIES,
			self::MODULE_TABLES,
			self::PUBLIC_CACHE_GENERATION,
			self::SETUP,
		];
	}
}
