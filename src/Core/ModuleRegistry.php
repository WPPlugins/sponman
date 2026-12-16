<?php
/**
 * Module registry.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

use LogicException;
use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Database\Migrations\Migration;

/**
 * Holds all modules of the free plugin and its extensions.
 *
 * Extensions add their modules on the `sponman_register_modules` action.
 * After that action the registry is locked.
 */
final class ModuleRegistry {

	/**
	 * Modules by id, in registration order.
	 *
	 * @var array<string, Module>
	 */
	private array $modules = [];

	/**
	 * Whether further modules are rejected.
	 *
	 * @var bool
	 */
	private bool $locked = false;

	/**
	 * Adds a module.
	 *
	 * @param Module $module Module to add.
	 *
	 * @throws LogicException If the registry is locked or the id is taken.
	 */
	public function add( Module $module ): void {
		$id = $module->id();

		if ( $this->locked ) {
			throw new LogicException( sprintf( 'Module "%s" was registered too late. Use the sponman_register_modules action.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		if ( isset( $this->modules[ $id ] ) ) {
			throw new LogicException( sprintf( 'A module with the id "%s" is already registered.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$this->modules[ $id ] = $module;
	}

	/**
	 * Rejects all further modules.
	 */
	public function lock(): void {
		$this->locked = true;
	}

	/**
	 * Whether a module is registered.
	 *
	 * @param string $id Module id.
	 */
	public function has( string $id ): bool {
		return isset( $this->modules[ $id ] );
	}

	/**
	 * All modules in registration order.
	 *
	 * @return list<Module>
	 */
	public function all(): array {
		return array_values( $this->modules );
	}

	/**
	 * Migrations of all modules: modules in registration order, each module's migrations in its own order.
	 *
	 * @param Container $container Service container.
	 *
	 * @return list<Migration>
	 */
	public function migrations( Container $container ): array {
		$migrations = [];

		foreach ( $this->modules as $module ) {
			foreach ( $module->migrations( $container ) as $migration ) {
				$migrations[] = $migration;
			}
		}

		return $migrations;
	}

	/**
	 * Admin pages of all modules, sorted by their menu position. Pages with the same position keep module order.
	 *
	 * @param Container $container Service container.
	 *
	 * @return list<AdminPage>
	 */
	public function admin_pages( Container $container ): array {
		$pages = [];

		foreach ( $this->modules as $module ) {
			foreach ( $module->admin_pages( $container ) as $page ) {
				$pages[] = $page;
			}
		}

		// usort() is stable since PHP 8.0.
		usort( $pages, static fn( AdminPage $a, AdminPage $b ): int => $a->position() <=> $b->position() );

		return $pages;
	}

	/**
	 * Tables of all modules, without duplicates: modules in reverse registration order, so the
	 * tables of extensions come before the tables they refer to.
	 *
	 * @return list<string>
	 */
	public function tables(): array {
		$tables = [];

		foreach ( array_reverse( $this->modules ) as $module ) {
			foreach ( $module->tables() as $table ) {
				if ( 1 === preg_match( '/^[a-z0-9_]{1,40}$/', $table ) ) {
					$tables[ $table ] = true;
				}
			}
		}

		return array_keys( $tables );
	}

	/**
	 * Capabilities of all modules, without duplicates, sorted.
	 *
	 * @return list<string>
	 */
	public function capabilities(): array {
		$capabilities = [];

		foreach ( $this->modules as $module ) {
			foreach ( $module->capabilities() as $capability ) {
				$capabilities[ $capability ] = true;
			}
		}

		$capabilities = array_keys( $capabilities );
		sort( $capabilities );

		return $capabilities;
	}
}
