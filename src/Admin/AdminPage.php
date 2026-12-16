<?php
/**
 * Admin page contract.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin;

/**
 * One page below the "Sponsor Manager" menu.
 */
interface AdminPage {

	/**
	 * Unique page slug, used in the URL (`admin.php?page=<slug>`).
	 *
	 * @return non-falsy-string
	 */
	public function slug(): string;

	/**
	 * Translated title for the menu and the page heading.
	 */
	public function title(): string;

	/**
	 * Capability required to see and use the page.
	 */
	public function capability(): string;

	/**
	 * Sort position within the menu. Lower numbers come first.
	 */
	public function position(): int;

	/**
	 * Runs before any output when the page is requested. Handles form submissions and redirects.
	 */
	public function load(): void;

	/**
	 * Outputs the page.
	 */
	public function render(): void;
}
