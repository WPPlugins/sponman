<?php
/**
 * Cache for public sponsor displays.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Frontend;

use SponMan\SponsorManager\Core\Options;
use Throwable;
use wpdb;

/**
 * Caches rendered sponsor displays in transients.
 *
 * Every key contains a generation number. Any change to sponsors, categories or logos raises the
 * number, so all cached displays become unreachable at once. The stored copies of older
 * generations are deleted, and page cache plugins are asked to clear their copies of the pages.
 */
final class PublicCache {

	public const PREFIX = 'sponman_pub_';

	private const LIFETIME = HOUR_IN_SECONDS;

	/**
	 * Whether the stored displays were deleted in this request and none was stored since.
	 *
	 * @var bool
	 */
	private bool $clean = false;

	/**
	 * Whether page cache plugins will already be asked to clear their cache in this request.
	 *
	 * @var bool
	 */
	private bool $purge_planned = false;

	/**
	 * Registers the hooks that invalidate the cache.
	 */
	public function register(): void {
		$hooks = [
			'sponman_sponsor_created',
			'sponman_sponsor_updated',
			'sponman_sponsor_deleted',
			'sponman_sponsors_reordered',
			'sponman_category_saved',
			'sponman_category_deleted',
			'sponman_project_saved',
			'sponman_project_deleted',
			'sponman_display_saved',
			'sponman_display_deleted',
			// Logos are attachments: a replaced, edited or deleted image changes the output.
			'attachment_updated',
			'delete_attachment',
			'wp_update_attachment_metadata',
			// The contact box shows the organization from the settings.
			'update_option_' . Options::SETTINGS,
			'add_option_' . Options::SETTINGS,
		];

		foreach ( $hooks as $hook ) {
			add_filter( $hook, [ $this, 'flush_on_hook' ] );
		}
	}

	/**
	 * Hook callback: invalidates the cache and passes the first argument through, so it works for
	 * actions and for the wp_update_attachment_metadata filter alike.
	 *
	 * @param mixed $value First hook argument.
	 *
	 * @return mixed
	 */
	public function flush_on_hook( mixed $value = null ): mixed {
		$this->flush();

		return $value;
	}

	/**
	 * Invalidates all cached displays.
	 */
	public function flush(): void {
		update_option( Options::PUBLIC_CACHE_GENERATION, $this->generation() + 1, true );

		// An import changes many sponsors in one request: delete only if something was stored since.
		if ( ! $this->clean ) {
			$this->remove_stored();
			$this->clean = true;
		}

		if ( $this->purge_planned ) {
			return;
		}

		$this->purge_planned = true;

		if ( did_action( 'shutdown' ) > 0 ) {
			$this->purge_page_caches();
		} else {
			add_action( 'shutdown', [ $this, 'purge_page_caches' ] );
		}
	}

	/**
	 * Deletes the stored displays of older generations, which nothing reads any more.
	 *
	 * With a persistent object cache transients are not kept in the database and expire there.
	 */
	private function remove_stored(): void {
		global $wpdb;

		if ( wp_using_ext_object_cache() || ! $wpdb instanceof wpdb ) {
			return;
		}

		$sql = $wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
			$wpdb->options,
			$wpdb->esc_like( '_transient_' . self::PREFIX ) . '%',
			$wpdb->esc_like( '_transient_timeout_' . self::PREFIX ) . '%'
		);

		if ( is_string( $sql ) ) {
			$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own transients, prepared above; they are not autoloaded, so no cache holds them.
		}
	}

	/**
	 * Hook: shutdown. Asks common page cache plugins to drop their copies of the pages, so visitors
	 * see the change. Only plugins that are active react; nothing is sent to other servers by this plugin.
	 */
	public function purge_page_caches(): void {
		$this->purge_planned = false;

		/**
		 * Filters whether page cache plugins are asked to clear their cache after sponsor data changed.
		 *
		 * @param bool $purge Default true.
		 */
		if ( true !== apply_filters( 'sponman_purge_page_caches', true ) ) {
			return;
		}

		// Functions of WP Rocket, W3 Total Cache, WP Super Cache, SiteGround Optimizer and WP-Optimize.
		foreach ( [ 'rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache', 'wpo_cache_flush' ] as $callback ) {
			if ( function_exists( $callback ) ) {
				try {
					$callback();
				} catch ( Throwable $error ) {
					// A failing cache plugin must not break saving a sponsor.
					unset( $error );
				}
			}
		}

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Documented hooks of LiteSpeed Cache, Cache Enabler and WP Fastest Cache.
		do_action( 'litespeed_purge_all' );
		do_action( 'cache_enabler_clear_complete_cache' );
		do_action( 'wpfc_clear_all_cache' );
		// phpcs:enable

		/**
		 * Fires after the cache of public sponsor displays was cleared, for caches not covered here.
		 */
		do_action( 'sponman_public_cache_flushed' );
	}

	/**
	 * Returns the cached HTML for the given arguments or builds and stores it.
	 *
	 * @param array<string, mixed> $args   Everything the output depends on.
	 * @param callable(): string   $render Builds the HTML.
	 */
	public function remember( array $args, callable $render ): string {
		/**
		 * Filters whether public sponsor displays are cached.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( true !== apply_filters( 'sponman_public_cache_enabled', true ) ) {
			return $render();
		}

		$key    = self::PREFIX . md5( (string) wp_json_encode( [ $this->generation(), SPONMAN_VERSION, $args ] ) );
		$cached = get_transient( $key );

		if ( is_string( $cached ) ) {
			return $cached;
		}

		$html = $render();
		set_transient( $key, $html, self::LIFETIME );
		$this->clean = false;

		return $html;
	}

	/**
	 * The current generation number.
	 */
	private function generation(): int {
		$value = get_option( Options::PUBLIC_CACHE_GENERATION, 0 );

		return is_numeric( $value ) ? (int) $value : 0;
	}
}
