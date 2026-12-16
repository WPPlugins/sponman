<?php
/**
 * System status page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Core\ModuleRegistry;
use SponMan\SponsorManager\Core\Options;
use SponMan\SponsorManager\Core\Upgrader;
use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Settings\Settings;
use wpdb;

/**
 * Technical overview for diagnosis: versions, environment and the state of the database updates.
 *
 * @phpstan-import-type MigrationError from \SponMan\SponsorManager\Database\MigrationState
 */
final class SystemStatusPage implements AdminPage {

	public const SLUG = 'sponman-status';

	private const ACTION = 'sponman_run_migrations';

	/**
	 * Constructor.
	 *
	 * @param View           $view     Template renderer.
	 * @param Upgrader       $upgrader Upgrader.
	 * @param ModuleRegistry $modules  Registered modules.
	 * @param wpdb           $wpdb     WordPress database object.
	 */
	public function __construct(
		private View $view,
		private Upgrader $upgrader,
		private ModuleRegistry $modules,
		private wpdb $wpdb,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return self::SLUG;
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'System status', 'sponman' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		return Settings::CAPABILITY;
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return 900;
	}

	/**
	 * {@inheritDoc}
	 *
	 * Handles the "run database update now" button.
	 */
	public function load(): void {
		if ( ! isset( $_POST[ self::ACTION ] ) ) {
			return;
		}

		check_admin_referer( self::ACTION );

		if ( ! current_user_can( $this->capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sponman' ), '', [ 'response' => 403 ] );
		}

		$result = $this->upgrader->run( true );
		$state  = 'done';

		if ( null === $result || ! $result->ok() ) {
			$state = ( null !== $result && $result->locked ) ? 'locked' : 'failed';
		}

		wp_safe_redirect( add_query_arg( 'sponman_update', $state, menu_page_url( self::SLUG, false ) ) );
		exit;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		$known   = $this->upgrader->known();
		$pending = $this->upgrader->pending();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which fixed message is shown.
		$update = isset( $_GET['sponman_update'] ) ? sanitize_key( wp_unslash( $_GET['sponman_update'] ) ) : '';

		$error  = $this->upgrader->error();
		$groups = $this->groups( count( $known ), count( $pending ) );

		$this->view->page(
			$this->title(),
			'admin/system-status',
			[
				'action'  => self::ACTION,
				'update'  => in_array( $update, [ 'done', 'locked', 'failed' ], true ) ? $update : '',
				'error'   => $error,
				'pending' => $pending,
				'groups'  => $groups,
				'report'  => $this->report( $groups, $pending, $error ),
			]
		);
	}

	/**
	 * The rows shown on the page and in the diagnostic report, by group heading.
	 *
	 * @param int $known   Number of known migrations.
	 * @param int $pending Number of pending migrations.
	 *
	 * @return array<string, array<string, string>>
	 */
	private function groups( int $known, int $pending ): array {
		$groups = [
			__( 'Plugin', 'sponman' )            => $this->plugin_rows( $known, $pending ),
			__( 'Data', 'sponman' )              => $this->data_rows(),
			__( 'Environment', 'sponman' )       => $this->environment_rows(),
			__( 'Theme and plugins', 'sponman' ) => $this->software_rows(),
		];

		/**
		 * Filters the groups of the system status page and of the diagnostic report.
		 *
		 * Extensions add their own technical details here. The report is meant to be sent to
		 * support: never add sponsor data, personal data, passwords or license keys.
		 *
		 * @param array<string, array<string, string>> $groups Rows (label => value) by group heading.
		 */
		$filtered = apply_filters( 'sponman_system_status_groups', $groups );

		$clean = [];
		foreach ( is_array( $filtered ) ? $filtered : $groups as $heading => $rows ) {
			if ( ! is_string( $heading ) || ! is_array( $rows ) ) {
				continue;
			}
			foreach ( $rows as $label => $value ) {
				if ( is_string( $label ) && is_scalar( $value ) ) {
					$clean[ $heading ][ $label ] = (string) $value;
				}
			}
		}

		return $clean;
	}

	/**
	 * The diagnostic report as plain text, for copying into a support request.
	 *
	 * It contains versions, settings of the environment and numbers of records, but no sponsor
	 * data, no personal data and no keys.
	 *
	 * @param array<string, array<string, string>> $groups  Rows by group heading.
	 * @param list<string>                         $pending Ids of pending migrations.
	 * @param MigrationError|null                  $error   Last migration failure.
	 */
	private function report( array $groups, array $pending, ?array $error ): string {
		$lines = [ '### Sponsor Manager ' . SPONMAN_VERSION . ' ###', gmdate( 'Y-m-d H:i' ) . ' UTC', '' ];

		foreach ( $groups as $heading => $rows ) {
			$lines[] = '== ' . $this->plain( $heading ) . ' ==';
			foreach ( $rows as $label => $value ) {
				$lines[] = $this->plain( $label ) . ': ' . $this->plain( $value );
			}
			$lines[] = '';
		}

		if ( [] !== $pending || null !== $error ) {
			$lines[] = '== ' . $this->plain( __( 'Database update required', 'sponman' ) ) . ' ==';
			foreach ( $pending as $id ) {
				$lines[] = $this->plain( $id );
			}
			if ( null !== $error ) {
				$lines[] = gmdate( 'Y-m-d H:i', $error['time'] ) . ' UTC - ' . $this->plain( $error['migration'] . ': ' . $error['message'] );
			}
			$lines[] = '';
		}

		return rtrim( implode( "\n", $lines ) ) . "\n";
	}

	/**
	 * One line of plain text: no markup, no line breaks.
	 *
	 * @param string $text Text.
	 */
	private function plain( string $text ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) );
	}

	/**
	 * Numbers of records. Numbers only: the report must not contain sponsor data.
	 *
	 * @return array<string, string>
	 */
	private function data_rows(): array {
		$tables = [
			'sponsors'   => __( 'Sponsors', 'sponman' ),
			'categories' => __( 'Categories', 'sponman' ),
			'projects'   => __( 'Projects & departments', 'sponman' ),
			'displays'   => __( 'Displays', 'sponman' ),
		];

		$rows = [];
		foreach ( $tables as $table => $label ) {
			$name = $this->wpdb->prefix . Schema::PREFIX . $table;

			// A missing table (failed database update) must not print a database error on this page.
			$suppressed = $this->wpdb->suppress_errors( true );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Own table, counted for the status page only; the name goes through prepare().
			$count = $this->wpdb->get_var( $this->wpdb->prepare( 'SELECT COUNT(*) FROM %i', $name ) );
			$this->wpdb->suppress_errors( $suppressed );

			$rows[ $label ] = is_numeric( $count ) ? (string) (int) $count : __( 'Table is missing', 'sponman' );
		}

		return $rows;
	}

	/**
	 * Active theme and active plugins with their versions.
	 *
	 * @return array<string, string>
	 */
	private function software_rows(): array {
		$theme = wp_get_theme();
		$rows  = [
			__( 'Active theme', 'sponman' ) => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
		];

		$parent = $theme->parent();
		if ( false !== $parent ) {
			$rows[ __( 'Parent theme', 'sponman' ) ] = $parent->get( 'Name' ) . ' ' . $parent->get( 'Version' );
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = [];
		foreach ( get_plugins() as $file => $plugin ) {
			if ( is_plugin_active( $file ) ) {
				$plugins[] = $plugin['Name'] . ' ' . $plugin['Version'];
			}
		}
		sort( $plugins );

		$rows[ __( 'Active plugins', 'sponman' ) ] = implode( ', ', $plugins );

		return $rows;
	}

	/**
	 * Rows about the plugin itself.
	 *
	 * @param int $known   Number of known migrations.
	 * @param int $pending Number of pending migrations.
	 *
	 * @return array<string, string>
	 */
	private function plugin_rows( int $known, int $pending ): array {
		$module_ids = array_map( static fn( $module ): string => $module->id(), $this->modules->all() );
		$stored     = get_option( Options::VERSION, '' );

		return [
			__( 'Plugin version', 'sponman' )         => SPONMAN_VERSION,
			__( 'Installed data version', 'sponman' ) => is_string( $stored ) && '' !== $stored ? $stored : '–',
			__( 'Active modules', 'sponman' )         => implode( ', ', $module_ids ),
			__( 'Database updates', 'sponman' )       => sprintf(
				/* translators: 1: number of applied database updates, 2: total number of database updates. */
				__( '%1$d of %2$d applied', 'sponman' ),
				$known - $pending,
				$known
			),
			__( 'Table prefix', 'sponman' )           => $this->wpdb->prefix . 'sponman_',
		];
	}

	/**
	 * Rows about the server environment.
	 *
	 * @return array<string, string>
	 */
	private function environment_rows(): array {
		$extensions = [];
		foreach ( [ 'mbstring', 'intl', 'gd', 'imagick', 'zip', 'curl' ] as $extension ) {
			if ( extension_loaded( $extension ) ) {
				$extensions[] = $extension;
			}
		}

		$cron_disabled = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;

		return [
			__( 'WordPress version', 'sponman' ) => get_bloginfo( 'version' ),
			__( 'PHP version', 'sponman' )       => PHP_VERSION,
			__( 'Database server', 'sponman' )   => $this->wpdb->db_server_info(),
			__( 'Database charset', 'sponman' )  => $this->wpdb->charset . ( '' !== (string) $this->wpdb->collate ? ' / ' . $this->wpdb->collate : '' ),
			__( 'PHP memory limit', 'sponman' )  => (string) ini_get( 'memory_limit' ),
			__( 'PHP extensions', 'sponman' )    => implode( ', ', $extensions ),
			__( 'Multisite', 'sponman' )         => is_multisite() ? __( 'Yes', 'sponman' ) : __( 'No', 'sponman' ),
			__( 'WP-Cron', 'sponman' )           => $cron_disabled
				? __( 'Disabled in wp-config.php (a server cron job must call wp-cron.php)', 'sponman' )
				: __( 'Enabled', 'sponman' ),
			__( 'Site language', 'sponman' )     => get_locale(),
			__( 'Time zone', 'sponman' )         => wp_timezone_string(),
		];
	}
}
