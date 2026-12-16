<?php
/**
 * Placeholder page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use Closure;
use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\View;

/**
 * A menu entry for an area that is planned but not built yet.
 */
final class PlaceholderPage implements AdminPage {

	/**
	 * Constructor.
	 *
	 * @param View              $view       Template renderer.
	 * @param non-falsy-string  $slug       Page slug.
	 * @param Closure(): string $title      Returns the translated title. Lazy, because translations load late.
	 * @param string            $capability Required capability.
	 * @param int               $position   Menu position.
	 */
	public function __construct(
		private View $view,
		private string $slug,
		private Closure $title,
		private string $capability,
		private int $position,
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return $this->slug;
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return ( $this->title )();
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		return $this->capability;
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return $this->position;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		$this->view->page( $this->title(), 'admin/placeholder' );
	}
}
