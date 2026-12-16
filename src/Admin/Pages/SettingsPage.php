<?php
/**
 * Settings page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Core\Options;
use SponMan\SponsorManager\Settings\Settings;

/**
 * General settings. Saving goes through the WordPress Settings API (options.php).
 */
final class SettingsPage implements AdminPage {

	public const SLUG = 'sponman-settings';

	/**
	 * Constructor.
	 *
	 * @param View     $view     Template renderer.
	 * @param Settings $settings Settings.
	 */
	public function __construct( private View $view, private Settings $settings ) {}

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
		return __( 'Settings', 'sponman' );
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
		return 800;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {
		// The media library is needed for the logo.
		add_action( 'admin_enqueue_scripts', 'wp_enqueue_media' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		$this->view->page(
			$this->title(),
			'admin/settings',
			[
				'group'              => Settings::GROUP,
				'option'             => Options::SETTINGS,
				'delete_key'         => Options::SETTING_DELETE_DATA,
				'values'             => $this->settings->all(),
				'organization_types' => $this->settings->organization_types(),
				'currencies'         => $this->settings->currencies(),
				'site_name'          => (string) get_bloginfo( 'name' ),
			]
		);
	}
}
