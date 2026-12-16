<?php
/**
 * Service container.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

use LogicException;

/**
 * Minimal service container: one shared instance per class name, created on first use.
 */
final class Container {

	/**
	 * Factories by service id.
	 *
	 * @var array<string, callable(Container): object>
	 */
	private array $factories = [];

	/**
	 * Created services by service id.
	 *
	 * @var array<string, object>
	 */
	private array $instances = [];

	/**
	 * Registers the factory for a service. Replaces an earlier factory for the same id.
	 *
	 * @template T of object
	 *
	 * @param class-string<T>        $id      Class or interface name the service is requested by.
	 * @param callable(Container): T $factory Creates the service.
	 *
	 * @throws LogicException If the service has already been created.
	 */
	public function set( string $id, callable $factory ): void {
		if ( isset( $this->instances[ $id ] ) ) {
			throw new LogicException( sprintf( 'Service "%s" is already in use and cannot be replaced.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$this->factories[ $id ] = $factory;
	}

	/**
	 * Whether a service is registered.
	 *
	 * @param string $id Service id.
	 */
	public function has( string $id ): bool {
		return isset( $this->factories[ $id ] );
	}

	/**
	 * Returns the shared instance of a service.
	 *
	 * @template T of object
	 *
	 * @param class-string<T> $id Class or interface name.
	 *
	 * @return T
	 *
	 * @throws LogicException If the service is unknown or the factory returns the wrong type.
	 */
	public function get( string $id ): object {
		if ( isset( $this->instances[ $id ] ) ) {
			/**
			 * Checked when the instance was created.
			 *
			 * @var T
			 */
			return $this->instances[ $id ];
		}

		if ( ! isset( $this->factories[ $id ] ) ) {
			throw new LogicException( sprintf( 'Service "%s" is not registered.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$instance = ( $this->factories[ $id ] )( $this );

		if ( ! $instance instanceof $id ) {
			throw new LogicException( sprintf( 'Factory for "%s" returned an incompatible object.', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$this->instances[ $id ] = $instance;

		return $instance;
	}
}
