<?php
/**
 * Module contract.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Database\Migrations\Migration;

/**
 * A self-contained feature area of the plugin.
 *
 * The free plugin and extensions such as the Pro plugin contribute their
 * database migrations, capabilities, admin pages and runtime hooks through modules.
 */
interface Module {

	/**
	 * Unique, stable identifier, e.g. "core" or "contracts".
	 */
	public function id(): string;

	/**
	 * Registers the module's services. Called once, before any module boots.
	 *
	 * @param Container $container Service container.
	 */
	public function register( Container $container ): void;

	/**
	 * Database migrations in the order they must run.
	 *
	 * @param Container $container Service container.
	 *
	 * @return list<Migration>
	 */
	public function migrations( Container $container ): array;

	/**
	 * Short names of the database tables the module owns, without the prefix, children first.
	 * The plugin remembers them, so removing all data on uninstall also reaches the tables of an
	 * extension that is no longer active.
	 *
	 * @return list<string>
	 */
	public function tables(): array;

	/**
	 * Capabilities the module introduces. Administrators receive them automatically; other roles
	 * get them on the page "Roles & permissions" or through the filter sponman_role_capabilities.
	 *
	 * @return list<string>
	 */
	public function capabilities(): array;

	/**
	 * Pages below the "Sponsor Manager" menu. Only called in the admin area, after translations are available.
	 *
	 * @param Container $container Service container.
	 *
	 * @return list<AdminPage>
	 */
	public function admin_pages( Container $container ): array;

	/**
	 * Adds the module's WordPress hooks. Called on every request after all modules are registered.
	 *
	 * @param Container $container Service container.
	 */
	public function boot( Container $container ): void;
}
