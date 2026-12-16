<?php
/**
 * Uninstall routine.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

use SponMan\SponsorManager\Admin\Pages\SponsorsPage;
use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Frontend\PublicCache;
use SponMan\SponsorManager\Transfer\SponsorImporter;
use SponMan\SponsorManager\Security\Capabilities;
use SponMan\SponsorManager\Security\Roles;
use SponMan\SponsorManager\Setup\SampleData;
use wpdb;

/**
 * Removes the data of the free plugin, but only on sites where this was explicitly enabled.
 */
final class Uninstaller {

	/**
	 * Constructor.
	 *
	 * @param wpdb $wpdb WordPress database object.
	 */
	public function __construct( private wpdb $wpdb ) {}

	/**
	 * Runs the uninstall on the current site, or on every site of a multisite network.
	 */
	public function run(): void {
		if ( ! is_multisite() ) {
			$this->uninstall_site();
			return;
		}

		$site_ids = get_sites(
			[
				'fields' => 'ids',
				'number' => 0,
			]
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			$this->uninstall_site();
			restore_current_blog();
		}
	}

	/**
	 * Removes tables, options and capabilities of the current site if its settings allow it.
	 */
	private function uninstall_site(): void {
		$settings = get_option( Options::SETTINGS, [] );

		if ( ! is_array( $settings ) || true !== ( $settings[ Options::SETTING_DELETE_DATA ] ?? false ) ) {
			return;
		}

		// A new Schema per site: the table prefix changes with switch_to_blog().
		$schema = new Schema( $this->wpdb );

		// Tables of extensions first: they refer to the tables of this plugin.
		foreach ( array_unique( array_merge( $this->stored_names( Options::MODULE_TABLES ), CoreModule::TABLES ) ) as $table ) {
			$schema->drop_table( $table );
		}

		// Sample logos the setup assistant copied into the media library; images of the user stay.
		SampleData::remove_logos();

		Capabilities::remove_from_all_roles( array_values( array_unique( array_merge( CoreModule::CAPABILITIES, $this->stored_names( Options::KNOWN_CAPABILITIES ) ) ) ) );
		Roles::remove();

		foreach ( Options::all() as $option ) {
			delete_option( $option );
		}

		// Per-user choice of the list length ("Screen Options").
		delete_metadata( 'user', 0, SponsorsPage::PER_PAGE_OPTION, '', true );

		// Cached public displays and staged imports (transients).
		$sql = $this->wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
			$this->wpdb->options,
			$this->wpdb->esc_like( '_transient_' . SponsorImporter::TRANSIENT_PREFIX ) . '%',
			$this->wpdb->esc_like( '_transient_timeout_' . SponsorImporter::TRANSIENT_PREFIX ) . '%',
			$this->wpdb->esc_like( '_transient_' . PublicCache::PREFIX ) . '%',
			$this->wpdb->esc_like( '_transient_timeout_' . PublicCache::PREFIX ) . '%'
		);

		if ( is_string( $sql ) ) {
			$this->wpdb->query( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Prepared above.
		}
	}

	/**
	 * Names of tables or capabilities the plugin remembered in an option. Only plain names with
	 * the plugin prefix rules are returned, whatever the option holds.
	 *
	 * @param string $option Option name.
	 *
	 * @return list<string>
	 */
	private function stored_names( string $option ): array {
		$stored = get_option( $option, [] );
		$names  = [];

		foreach ( is_array( $stored ) ? $stored : [] as $name ) {
			if ( is_string( $name ) && 1 === preg_match( '/^[a-z0-9_]{1,60}$/', $name ) ) {
				$names[] = $name;
			}
		}

		// Capabilities always carry the plugin prefix; table names are short names behind it.
		return Options::KNOWN_CAPABILITIES === $option
			? array_values( array_filter( $names, static fn( string $name ): bool => str_starts_with( $name, 'sponman_' ) ) )
			: $names;
	}
}
