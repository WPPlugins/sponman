<?php
/**
 * Admin menu.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin;

use SponMan\SponsorManager\Core\Container;
use SponMan\SponsorManager\Core\ModuleRegistry;

/**
 * Builds the "Sponsor Manager" menu from the pages of all modules and loads the admin styles and scripts on those pages only.
 */
final class Menu {

	/**
	 * Pages by the hook suffix WordPress assigned to them.
	 *
	 * @var array<string, AdminPage>
	 */
	private array $pages = [];

	/**
	 * Constructor.
	 *
	 * @param ModuleRegistry $modules   Registered modules.
	 * @param Container      $container Service container.
	 */
	public function __construct( private ModuleRegistry $modules, private Container $container ) {}

	/**
	 * Adds the WordPress hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', [ $this, 'add_pages' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	/**
	 * Hook: admin_menu.
	 */
	public function add_pages(): void {
		$pages = $this->modules->admin_pages( $this->container );

		if ( [] === $pages ) {
			return;
		}

		// The first page doubles as the target of the top-level menu entry.
		$parent = $pages[0];

		add_menu_page(
			'Sponsor Manager',
			'Sponsor Manager',
			$parent->capability(),
			$parent->slug(),
			'',
			'dashicons-groups',
			26
		);

		foreach ( $pages as $page ) {
			$hook = add_submenu_page(
				$parent->slug(),
				$page->title() . ' – Sponsor Manager',
				$page->title(),
				$page->capability(),
				$page->slug(),
				[ $this, 'render_current_page' ]
			);

			if ( false === $hook ) {
				continue;
			}

			$this->pages[ $hook ] = $page;
			add_action( 'load-' . $hook, [ $page, 'load' ] );
		}
	}

	/**
	 * Page callback: renders the page that belongs to the current hook.
	 */
	public function render_current_page(): void {
		$page = $this->pages[ (string) current_action() ] ?? null;

		if ( null === $page ) {
			return;
		}

		if ( ! current_user_can( $page->capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to view this page.', 'sponman' ), '', [ 'response' => 403 ] );
		}

		$page->render();
	}

	/**
	 * Hook: admin_enqueue_scripts. Loads the styles on the plugin's own pages only.
	 *
	 * @param string $hook Hook suffix of the current admin page.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( ! isset( $this->pages[ $hook ] ) ) {
			return;
		}

		wp_enqueue_style(
			'sponman-admin',
			plugins_url( 'assets/css/admin.css', SPONMAN_FILE ),
			[],
			SPONMAN_VERSION
		);

		wp_enqueue_script(
			'sponman-admin',
			plugins_url( 'assets/js/admin.js', SPONMAN_FILE ),
			[],
			(string) filemtime( SPONMAN_DIR . '/assets/js/admin.js' ),
			[ 'in_footer' => true ]
		);
	}
}
