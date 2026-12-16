<?php
/**
 * Plugin bootstrap.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

use SponMan\SponsorManager\Admin\Menu;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Database\MigrationState;
use SponMan\SponsorManager\Database\Migrator;
use SponMan\SponsorManager\Database\OptionMigrationState;
use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Security\Capabilities;
use SponMan\SponsorManager\Settings\Settings;

/**
 * Wires services and modules together and keeps the installation up to date.
 */
final class Plugin {

	/**
	 * The one plugin instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Service container.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * Registered modules.
	 *
	 * @var ModuleRegistry
	 */
	private ModuleRegistry $modules;

	/**
	 * Whether boot() has run.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->container = new Container();
		$this->modules   = new ModuleRegistry();
	}

	/**
	 * The one plugin instance.
	 */
	public static function instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Hook: plugins_loaded.
	 */
	public static function on_plugins_loaded(): void {
		self::instance()->boot();
	}

	/**
	 * Hook: plugin activation. Runs after plugins_loaded, so the plugin boots here first.
	 */
	public static function on_activation(): void {
		$plugin = self::instance();
		$plugin->boot();
		$plugin->container->get( Upgrader::class )->run( true );
	}

	/**
	 * Hook: plugin deactivation. All data is kept.
	 */
	public static function on_deactivation(): void {
		/**
		 * Fires when the free plugin is deactivated, so modules can remove their scheduled events.
		 */
		do_action( 'sponman_deactivated' );
	}

	/**
	 * Service container.
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Registered modules.
	 */
	public function modules(): ModuleRegistry {
		return $this->modules;
	}

	/**
	 * Registers services and modules and adds the runtime hooks. Runs once per request.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		$this->register_services();

		$this->modules->add( new CoreModule() );

		/**
		 * Lets extensions add their modules.
		 *
		 * Extensions must hook this action when their main plugin file is loaded.
		 *
		 * @param ModuleRegistry $modules Module registry.
		 */
		do_action( 'sponman_register_modules', $this->modules );

		$this->modules->lock();

		foreach ( $this->modules->all() as $module ) {
			$module->register( $this->container );
		}

		foreach ( $this->modules->all() as $module ) {
			$module->boot( $this->container );
		}

		add_filter( 'load_textdomain_mofile', [ $this, 'fall_back_to_german' ], 10, 2 );
		add_action( 'init', [ $this, 'on_init' ], 1 );

		if ( is_admin() ) {
			$this->container->get( Menu::class )->register();
			add_action( 'admin_notices', [ $this, 'render_migration_error' ] );
		}
	}

	/**
	 * Hook: init. Applies pending database and capability changes, for example after an update.
	 *
	 * Translations need no call here: WordPress loads language packs and the files in the folder
	 * named by the "Domain Path" header on its own.
	 */
	public function on_init(): void {
		$this->container->get( Upgrader::class )->run( false );
	}

	/**
	 * Filter: load_textdomain_mofile. Uses the bundled German translation for every German
	 * locale without a file of its own (formal German, Austria, Switzerland). Its wording
	 * avoids addressing the reader directly, so it fits formal and informal sites.
	 *
	 * @param string $mofile Path of the translation file WordPress is about to load.
	 * @param string $domain Text domain.
	 */
	public function fall_back_to_german( string $mofile, string $domain ): string {
		if ( 'sponman' !== $domain || is_readable( $mofile ) ) {
			return $mofile;
		}

		$suffix = '.mo';
		$name   = basename( $mofile, $suffix );

		if ( 1 !== preg_match( '/^sponman-de_[A-Za-z_]+$/', $name ) ) {
			return $mofile;
		}

		$german = SPONMAN_DIR . '/languages/sponman-de_DE' . $suffix;

		return is_readable( $german ) ? $german : $mofile;
	}

	/**
	 * Hook: admin_notices. Tells administrators about a failed database update.
	 */
	public function render_migration_error(): void {
		if ( ! current_user_can( Settings::CAPABILITY ) ) {
			return;
		}

		$error = $this->container->get( Upgrader::class )->error();

		if ( null === $error ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p><p><code>%3$s</code></p></div>',
			esc_html__( 'Sponsor Manager:', 'sponman' ),
			esc_html__( 'A database update failed. Your existing data was not changed. The update is retried automatically; you can also start it on the System status page.', 'sponman' ),
			esc_html( $error['migration'] . ': ' . $error['message'] )
		);
	}

	/**
	 * Registers the services of the free plugin.
	 */
	private function register_services(): void {
		$modules = $this->modules;

		$this->container->set( ModuleRegistry::class, static fn(): ModuleRegistry => $modules );

		$this->container->set(
			Schema::class,
			static function (): Schema {
				global $wpdb;
				return new Schema( $wpdb );
			}
		);

		$this->container->set(
			MigrationState::class,
			static function (): MigrationState {
				global $wpdb;
				return new OptionMigrationState( $wpdb );
			}
		);

		$this->container->set(
			Migrator::class,
			static fn( Container $c ): Migrator => new Migrator( $c->get( MigrationState::class ) )
		);

		$this->container->set(
			Capabilities::class,
			static fn( Container $c ): Capabilities => new Capabilities( $c->get( ModuleRegistry::class ) )
		);

		$this->container->set(
			Upgrader::class,
			static fn( Container $c ): Upgrader => new Upgrader(
				$c,
				$c->get( ModuleRegistry::class ),
				$c->get( Migrator::class ),
				$c->get( MigrationState::class ),
				$c->get( Capabilities::class )
			)
		);

		$this->container->set( Settings::class, static fn(): Settings => new Settings() );

		$this->container->set( View::class, static fn( Container $c ): View => new View( SPONMAN_DIR . '/templates', $c->get( Settings::class ) ) );

		$this->container->set(
			Menu::class,
			static fn( Container $c ): Menu => new Menu( $c->get( ModuleRegistry::class ), $c )
		);
	}
}
