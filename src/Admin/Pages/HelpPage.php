<?php
/**
 * Help page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\DisplayPreview;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Frontend\Shortcodes;
use SponMan\SponsorManager\Rest\RestApi;

/**
 * Short manual: first steps, shortcodes, the REST API, and where to find what.
 */
final class HelpPage implements AdminPage {

	public const SLUG = 'sponman-help';

	/**
	 * Constructor.
	 *
	 * @param View $view Template renderer.
	 */
	public function __construct( private View $view ) {}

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
		return __( 'Help', 'sponman' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		return 'sponman_view_dashboard';
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return 950;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		$url = static fn( string $slug ): string => add_query_arg( [ 'page' => $slug ], admin_url( 'admin.php' ) );

		// Each entry: page, capability needed to open it, title, explanation.
		$areas = [
			[ SetupPage::SLUG, 'sponman_manage_settings', __( 'Setup', 'sponman' ), __( 'Leads through the first steps and can create sample data. It can be run again at any time.', 'sponman' ) ],
			[ SponsorsPage::SLUG, 'sponman_view_sponsors', __( 'Sponsors', 'sponman' ), __( 'All sponsors with contact data, logo, description, categories and projects. Only sponsors with the option "Show on the website" appear publicly. Archived sponsors are hidden everywhere and can be restored or deleted for good.', 'sponman' ) ],
			[ CategoriesPage::SLUG, 'sponman_view_sponsors', __( 'Categories', 'sponman' ), __( 'Group the sponsors, for example main sponsor and partner. On the website they serve as headings and filters.', 'sponman' ) ],
			[ ProjectsPage::SLUG, 'sponman_view_sponsors', __( 'Projects & departments', 'sponman' ), __( 'Assign sponsors to a project, an event or a department and show only those on a page.', 'sponman' ) ],
			[ DisplaysPage::SLUG, DisplayPreview::CAPABILITY, __( 'Displays', 'sponman' ), __( 'Saved designs with their own selection, layout and colours. Each display has a shortcode and can be chosen in the block.', 'sponman' ) ],
			[ TransferPage::SLUG, 'sponman_export_data', __( 'Import / Export', 'sponman' ), __( 'Exports all sponsors as a CSV file for spreadsheets and imports sponsors from a CSV file. The import shows a check before anything is saved.', 'sponman' ) ],
			[ SettingsPage::SLUG, 'sponman_manage_settings', __( 'Settings', 'sponman' ), __( 'Organization, currency and what happens to the data when the plugin is deleted.', 'sponman' ) ],
			[ RolesPage::SLUG, 'sponman_manage_settings', __( 'Roles & permissions', 'sponman' ), __( 'Decides which user role may do what in the plugin. Four roles for sponsoring staff are included.', 'sponman' ) ],
			[ SystemStatusPage::SLUG, 'sponman_manage_settings', __( 'System status', 'sponman' ), __( 'Versions and the state of the database. Useful to have at hand for support requests.', 'sponman' ) ],
		];

		$links = [];
		foreach ( $areas as [ $slug, $capability, $title, $text ] ) {
			$links[] = [
				'title' => $title,
				'text'  => $text,
				// phpcs:ignore WordPress.WP.Capabilities.Undetermined -- Always one of the plugin capabilities listed above.
				'url'   => current_user_can( $capability ) ? $url( $slug ) : '',
			];
		}

		$this->view->page(
			$this->title(),
			'admin/help',
			[
				'areas'      => $links,
				'shortcodes' => Shortcodes::examples(),
				'rest_url'   => rest_url( RestApi::ROUTE_NAMESPACE ),
				'routes'     => RestApi::overview(),
				'privacy'    => current_user_can( 'export_others_personal_data' ) ? admin_url( 'export-personal-data.php' ) : '',
				'website'    => 'https://www.wp-in.de/',
			]
		);
	}
}
