<?php
/**
 * Capability management.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Security;

use SponMan\SponsorManager\Core\ModuleRegistry;
use SponMan\SponsorManager\Core\Options;

/**
 * Gives administrators and the plugin roles the capabilities that the registered modules
 * introduce, and stores the assignment made on the page "Roles & permissions".
 */
final class Capabilities {

	/**
	 * Raise when the plugin roles change, so sync() runs again after an update.
	 */
	private const ROLES_VERSION = '1';

	/**
	 * Constructor.
	 *
	 * @param ModuleRegistry $modules Registered modules.
	 */
	public function __construct( private ModuleRegistry $modules ) {}

	/**
	 * Registers the hooks.
	 */
	public function register(): void {
		if ( is_admin() ) {
			add_filter( 'gettext_with_context_default', [ Roles::class, 'translate_role_name' ], 10, 3 );
		}
	}

	/**
	 * All capabilities of the registered modules.
	 *
	 * @return list<string>
	 */
	public function all(): array {
		return $this->modules->capabilities();
	}

	/**
	 * Grants new capabilities when the set of capabilities has changed, for example after an
	 * update or after an extension was activated: all of them to administrators, the defaults
	 * to the plugin roles. Capabilities the installation already knew are left as they are,
	 * so the assignment made on the page "Roles & permissions" survives.
	 */
	public function sync(): void {
		$capabilities = $this->modules->capabilities();
		$hash         = md5( implode( '|', $capabilities ) . '|roles-' . self::ROLES_VERSION );

		if ( get_option( Options::CAPABILITIES_HASH ) === $hash ) {
			return;
		}

		$administrator = get_role( Roles::LOCKED );

		if ( null === $administrator ) {
			return;
		}

		foreach ( $capabilities as $capability ) {
			$administrator->add_cap( $capability );
		}

		$known = get_option( Options::KNOWN_CAPABILITIES, [] );
		$new   = array_diff( $capabilities, is_array( $known ) ? $known : [] );
		$names = Roles::names();

		foreach ( Roles::defaults() as $slug => $defaults ) {
			$defaults = array_values( array_intersect( $capabilities, $defaults ) );
			$role     = get_role( $slug );

			if ( null === $role ) {
				add_role( $slug, $names[ $slug ], array_fill_keys( array_merge( [ 'read' ], $defaults ), true ) );
				continue;
			}

			foreach ( array_intersect( $defaults, $new ) as $capability ) {
				$role->add_cap( $capability );
			}
		}

		update_option( Options::KNOWN_CAPABILITIES, $capabilities, false );
		update_option( Options::CAPABILITIES_HASH, $hash, true );
	}

	/**
	 * Which role has which plugin capability.
	 *
	 * @return array<string, array<string, bool>> Capability flags by role slug.
	 */
	public function matrix(): array {
		$capabilities = $this->modules->capabilities();
		$matrix       = [];

		foreach ( wp_roles()->role_objects as $slug => $role ) {
			foreach ( $capabilities as $capability ) {
				$matrix[ (string) $slug ][ $capability ] = Roles::LOCKED === $slug || $role->has_cap( $capability );
			}
		}

		return $matrix;
	}

	/**
	 * Stores the assignment of plugin capabilities to roles.
	 *
	 * Only existing roles and the capabilities of the registered modules are touched; everything
	 * else in $raw is ignored. A role that is missing in $raw loses its plugin capabilities.
	 * Administrators always keep all of them.
	 *
	 * @param array<array-key, mixed> $raw Submitted values: role slug => capability => anything.
	 */
	public function save_matrix( array $raw ): void {
		$capabilities = $this->modules->capabilities();

		foreach ( wp_roles()->role_objects as $slug => $role ) {
			if ( Roles::LOCKED === $slug ) {
				continue;
			}

			$row     = isset( $raw[ $slug ] ) && is_array( $raw[ $slug ] ) ? $raw[ $slug ] : [];
			$granted = [];

			foreach ( $capabilities as $capability ) {
				if ( isset( $row[ $capability ] ) ) {
					$granted[] = $capability;
				}
			}

			$this->set( $role, Roles::complete( $granted, $capabilities ), $capabilities );
		}
	}

	/**
	 * Gives the plugin roles their default capabilities again and recreates missing ones.
	 * Other roles are not changed.
	 */
	public function reset_roles(): void {
		$capabilities = $this->modules->capabilities();
		$names        = Roles::names();

		foreach ( Roles::defaults() as $slug => $defaults ) {
			$defaults = array_values( array_intersect( $capabilities, $defaults ) );
			$role     = get_role( $slug );

			if ( null === $role ) {
				add_role( $slug, $names[ $slug ], array_fill_keys( array_merge( [ 'read' ], $defaults ), true ) );
				continue;
			}

			$this->set( $role, $defaults, $capabilities );
		}
	}

	/**
	 * Removes the given capabilities from every role.
	 *
	 * @param list<string> $capabilities Capability names.
	 */
	public static function remove_from_all_roles( array $capabilities ): void {
		foreach ( array_keys( wp_roles()->roles ) as $role_name ) {
			$role = get_role( $role_name );

			if ( null === $role ) {
				continue;
			}

			foreach ( $capabilities as $capability ) {
				$role->remove_cap( $capability );
			}
		}
	}

	/**
	 * Makes a role hold exactly the given plugin capabilities. Writes only what changes.
	 *
	 * @param \WP_Role     $role         Role.
	 * @param list<string> $granted      Capabilities the role gets.
	 * @param list<string> $capabilities All plugin capabilities.
	 */
	private function set( \WP_Role $role, array $granted, array $capabilities ): void {
		foreach ( $capabilities as $capability ) {
			$wanted = in_array( $capability, $granted, true );
			$has    = true === ( $role->capabilities[ $capability ] ?? false );

			if ( $wanted && ! $has ) {
				$role->add_cap( $capability );
			} elseif ( ! $wanted && array_key_exists( $capability, $role->capabilities ) ) {
				$role->remove_cap( $capability );
			}
		}
	}
}
