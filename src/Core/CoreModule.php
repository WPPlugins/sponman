<?php
/**
 * Core module.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Core;

use SponMan\SponsorManager\Admin\Pages\CategoriesPage;
use SponMan\SponsorManager\Admin\DisplayPreview;
use SponMan\SponsorManager\Admin\ImportStep;
use SponMan\SponsorManager\Admin\Pages\DashboardPage;
use SponMan\SponsorManager\Admin\Pages\HelpPage;
use SponMan\SponsorManager\Admin\Pages\DisplaysPage;
use SponMan\SponsorManager\Admin\Pages\ProjectsPage;
use SponMan\SponsorManager\Admin\Pages\RolesPage;
use SponMan\SponsorManager\Admin\Pages\SettingsPage;
use SponMan\SponsorManager\Admin\Pages\SponsorsPage;
use SponMan\SponsorManager\Admin\Pages\SystemStatusPage;
use SponMan\SponsorManager\Admin\Pages\TransferPage;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Blocks\ContactBlock;
use SponMan\SponsorManager\Blocks\SponsorsBlock;
use SponMan\SponsorManager\Database\Migrations\CreateCategoryTables;
use SponMan\SponsorManager\Database\Migrations\AddProjectVisibility;
use SponMan\SponsorManager\Database\Migrations\CreateDisplaysTable;
use SponMan\SponsorManager\Database\Migrations\CreateProjectTables;
use SponMan\SponsorManager\Database\Migrations\CreateSponsorsTable;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\DisplayRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\PublicSponsorRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Frontend\ContactBox;
use SponMan\SponsorManager\Frontend\DisplayService;
use SponMan\SponsorManager\Frontend\PublicCache;
use SponMan\SponsorManager\Frontend\Shortcodes;
use SponMan\SponsorManager\Frontend\SponsorDisplay;
use SponMan\SponsorManager\Settings\Settings;
use SponMan\SponsorManager\Sponsors\CategoryService;
use SponMan\SponsorManager\Sponsors\ProjectService;
use SponMan\SponsorManager\Admin\Pages\SetupPage;
use SponMan\SponsorManager\Admin\SetupNotice;
use SponMan\SponsorManager\Privacy\PrivacyTools;
use SponMan\SponsorManager\Rest\RestApi;
use SponMan\SponsorManager\Security\Capabilities;
use SponMan\SponsorManager\Setup\SampleData;
use SponMan\SponsorManager\Sponsors\SponsorService;
use SponMan\SponsorManager\Sponsors\SponsorStatistics;
use SponMan\SponsorManager\Transfer\SponsorExporter;
use SponMan\SponsorManager\Transfer\SponsorImporter;

/**
 * The module of the free plugin: sponsors, categories, projects and displays.
 */
final class CoreModule implements Module {

	/**
	 * Short names of the tables this module owns, children first.
	 */
	public const TABLES = [
		'sponsor_categories',
		'sponsor_projects',
		'displays',
		'projects',
		'categories',
		'sponsors',
	];

	/**
	 * Capabilities this module introduces.
	 */
	public const CAPABILITIES = [
		'sponman_view_dashboard',
		'sponman_view_sponsors',
		'sponman_edit_sponsors',
		'sponman_publish_sponsors',
		'sponman_delete_sponsors',
		'sponman_export_data',
		'sponman_import_data',
		'sponman_manage_settings',
	];

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'core';
	}

	/**
	 * {@inheritDoc}
	 */
	public function tables(): array {
		return self::TABLES;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $container ): void {
		$container->set(
			CategoryRepository::class,
			static function ( Container $c ): CategoryRepository {
				global $wpdb;
				return new CategoryRepository( $wpdb, $c->get( Schema::class ) );
			}
		);

		$container->set(
			SponsorRepository::class,
			static function ( Container $c ): SponsorRepository {
				global $wpdb;
				return new SponsorRepository( $wpdb, $c->get( Schema::class ) );
			}
		);

		$container->set(
			SponsorStatistics::class,
			static function ( Container $c ): SponsorStatistics {
				global $wpdb;
				return new SponsorStatistics( $wpdb, $c->get( Schema::class ) );
			}
		);

		$container->set(
			ProjectRepository::class,
			static function ( Container $c ): ProjectRepository {
				global $wpdb;
				return new ProjectRepository( $wpdb, $c->get( Schema::class ) );
			}
		);

		$container->set(
			ProjectService::class,
			static fn( Container $c ): ProjectService => new ProjectService( $c->get( ProjectRepository::class ) )
		);

		$container->set(
			CategoryService::class,
			static fn( Container $c ): CategoryService => new CategoryService( $c->get( CategoryRepository::class ) )
		);

		$container->set(
			SponsorService::class,
			static fn( Container $c ): SponsorService => new SponsorService(
				$c->get( SponsorRepository::class ),
				$c->get( CategoryRepository::class ),
				$c->get( ProjectRepository::class )
			)
		);

		$container->set(
			SponsorExporter::class,
			static fn( Container $c ): SponsorExporter => new SponsorExporter(
				$c->get( SponsorRepository::class ),
				$c->get( CategoryRepository::class ),
				$c->get( ProjectRepository::class )
			)
		);

		$container->set(
			SponsorImporter::class,
			static fn( Container $c ): SponsorImporter => new SponsorImporter(
				$c->get( SponsorService::class ),
				$c->get( SponsorRepository::class ),
				$c->get( CategoryRepository::class ),
				$c->get( ProjectRepository::class ),
				$c->get( CategoryService::class ),
				$c->get( ProjectService::class )
			)
		);

		$container->set(
			SampleData::class,
			static function ( Container $c ): SampleData {
				global $wpdb;
				return new SampleData( $wpdb, $c->get( Schema::class ), $c->get( SponsorService::class ), $c->get( CategoryService::class ), $c->get( SponsorRepository::class ), $c->get( ProjectService::class ), $c->get( DisplayService::class ) );
			}
		);

		$container->set( SetupNotice::class, static fn( Container $c ): SetupNotice => new SetupNotice( $c->get( Schema::class ), $c->get( SponsorRepository::class ), $c->get( SampleData::class ) ) );

		$container->set(
			RestApi::class,
			static fn( Container $c ): RestApi => new RestApi(
				$c->get( SponsorRepository::class ),
				$c->get( SponsorService::class ),
				$c->get( PublicSponsorRepository::class ),
				$c->get( CategoryRepository::class ),
				$c->get( SponsorStatistics::class ),
				$c->get( CategoryService::class ),
				$c->get( ProjectRepository::class ),
				$c->get( ProjectService::class ),
				$c->get( DisplayRepository::class ),
				$c->get( DisplayService::class ),
				$c->get( Settings::class )
			)
		);
		$container->set( PrivacyTools::class, static fn( Container $c ): PrivacyTools => new PrivacyTools( $c->get( SponsorRepository::class ) ) );

		$container->set( ImportStep::class, static fn( Container $c ): ImportStep => new ImportStep( $c->get( SponsorImporter::class ) ) );

		$container->set(
			PublicSponsorRepository::class,
			static function ( Container $c ): PublicSponsorRepository {
				global $wpdb;
				return new PublicSponsorRepository( $wpdb, $c->get( Schema::class ) );
			}
		);

		$container->set( PublicCache::class, static fn(): PublicCache => new PublicCache() );

		$container->set(
			SponsorDisplay::class,
			static fn( Container $c ): SponsorDisplay => new SponsorDisplay(
				$c->get( PublicSponsorRepository::class ),
				$c->get( CategoryRepository::class ),
				$c->get( PublicCache::class ),
				$c->get( View::class ),
				$c->get( ProjectRepository::class )
			)
		);

		$container->set(
			DisplayRepository::class,
			static function ( Container $c ): DisplayRepository {
				global $wpdb;
				return new DisplayRepository( $wpdb, $c->get( Schema::class ) );
			}
		);

		$container->set( DisplayService::class, static fn( Container $c ): DisplayService => new DisplayService( $c->get( DisplayRepository::class ) ) );

		$container->set(
			Shortcodes::class,
			static fn( Container $c ): Shortcodes => new Shortcodes( $c->get( SponsorDisplay::class ), $c->get( DisplayRepository::class ) )
		);

		$container->set(
			ContactBox::class,
			static fn( Container $c ): ContactBox => new ContactBox( $c->get( Settings::class ), $c->get( View::class ), $c->get( SponsorDisplay::class ) )
		);

		$container->set(
			SponsorsBlock::class,
			static fn( Container $c ): SponsorsBlock => new SponsorsBlock(
				$c->get( SponsorDisplay::class ),
				$c->get( DisplayRepository::class ),
				$c->get( CategoryRepository::class ),
				$c->get( ProjectRepository::class )
			)
		);

		$container->set(
			ContactBlock::class,
			static fn( Container $c ): ContactBlock => new ContactBlock( $c->get( ContactBox::class ), $c->get( SponsorDisplay::class ) )
		);

		$container->set(
			DisplayPreview::class,
			static fn( Container $c ): DisplayPreview => new DisplayPreview( $c->get( DisplayService::class ), $c->get( SponsorDisplay::class ) )
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function migrations( Container $container ): array {
		$schema = $container->get( Schema::class );

		return [
			new CreateSponsorsTable( $schema ),
			new CreateCategoryTables( $schema ),
			new CreateProjectTables( $schema ),
			new CreateDisplaysTable( $schema ),
			new AddProjectVisibility( $schema ),
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function capabilities(): array {
		return self::CAPABILITIES;
	}

	/**
	 * {@inheritDoc}
	 */
	public function admin_pages( Container $container ): array {
		global $wpdb;

		$view       = $container->get( View::class );
		$sponsors   = $container->get( SponsorRepository::class );
		$categories = $container->get( CategoryRepository::class );
		$projects   = $container->get( ProjectRepository::class );

		return [
			new DashboardPage( $view, $container->get( Schema::class ), $container->get( SponsorStatistics::class ), $categories, $projects, $sponsors ),
			new SponsorsPage( $view, $sponsors, $categories, $container->get( SponsorService::class ), $projects ),
			new CategoriesPage( $view, $categories, $container->get( CategoryService::class ) ),
			new ProjectsPage( $view, $projects, $container->get( ProjectService::class ) ),
			new DisplaysPage(
				$view,
				$container->get( DisplayRepository::class ),
				$container->get( DisplayService::class ),
				$categories,
				$container->get( SponsorDisplay::class ),
				$projects
			),
			new TransferPage( $view, $container->get( SponsorExporter::class ), $container->get( SponsorImporter::class ) ),
			new SettingsPage( $view, $container->get( Settings::class ) ),
			new RolesPage( $view, $container->get( Capabilities::class ) ),
			new SetupPage( $view, $container->get( Settings::class ), $categories, $container->get( CategoryService::class ), $container->get( SponsorService::class ), $container->get( SampleData::class ) ),
			new HelpPage( $view ),
			new SystemStatusPage( $view, $container->get( Upgrader::class ), $container->get( ModuleRegistry::class ), $wpdb ),
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $container ): void {
		$container->get( Settings::class )->register();
		$container->get( Capabilities::class )->register();
		$container->get( PublicCache::class )->register();
		$container->get( Shortcodes::class )->register();

		if ( is_admin() ) {
			SponsorsPage::register_screen_option();
		}

		$container->get( ContactBox::class )->register();
		$container->get( DisplayPreview::class )->register();
		$container->get( ImportStep::class )->register();
		$container->get( PrivacyTools::class )->register();
		$container->get( SetupNotice::class )->register();
		$container->get( SponsorsBlock::class )->register();
		$container->get( ContactBlock::class )->register();
		$container->get( RestApi::class )->register();
	}
}
