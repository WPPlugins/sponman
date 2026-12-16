<?php
/**
 * Public sponsor display.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Frontend;

use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\PublicSponsorRepository;
use SponMan\SponsorManager\Models\Category;

/**
 * Builds the HTML of a sponsor display (logo grid or sponsor list) from display settings.
 *
 * @phpstan-import-type Settings from DisplaySettings
 */
final class SponsorDisplay {

	public const STYLE = 'sponman-public';

	/**
	 * Constructor.
	 *
	 * @param PublicSponsorRepository $sponsors   Public sponsor repository.
	 * @param CategoryRepository      $categories Category repository.
	 * @param PublicCache             $cache      Cache.
	 * @param View                    $view       Template renderer.
	 * @param ProjectRepository       $projects   Project repository.
	 */
	public function __construct(
		private PublicSponsorRepository $sponsors,
		private CategoryRepository $categories,
		private PublicCache $cache,
		private View $view,
		private ProjectRepository $projects,
	) {}

	/**
	 * Registers the stylesheet. It is only loaded on pages that actually show a display.
	 */
	public function register_assets(): void {
		wp_register_style(
			self::STYLE,
			plugins_url( 'assets/css/public.css', SPONMAN_FILE ),
			[],
			(string) filemtime( SPONMAN_DIR . '/assets/css/public.css' )
		);
	}

	/**
	 * Loads the stylesheet on the current page.
	 */
	public function enqueue_assets(): void {
		// Shortcodes can run before or without wp_enqueue_scripts (widgets, previews, command line).
		if ( ! wp_style_is( self::STYLE, 'registered' ) ) {
			$this->register_assets();
		}
		wp_enqueue_style( self::STYLE );
	}

	/**
	 * Returns the HTML of a display. Empty if no sponsor matches.
	 *
	 * @param Settings $settings Clean display settings.
	 * @param bool     $only_ids Whether the display is restricted to $settings['ids'].
	 * @param bool     $cached   False to bypass the cache, e.g. for the preview.
	 */
	public function render( array $settings, bool $only_ids = false, bool $cached = true ): string {
		$this->enqueue_assets();

		if ( ! $cached ) {
			return $this->build( $settings, $only_ids );
		}

		return $this->cache->remember(
			[
				'settings' => $settings,
				'only_ids' => $only_ids,
			],
			fn(): string => $this->build( $settings, $only_ids )
		);
	}

	/**
	 * Builds the HTML without the cache.
	 *
	 * @param Settings $settings Clean display settings.
	 * @param bool     $only_ids Whether the display is restricted to $settings['ids'].
	 */
	private function build( array $settings, bool $only_ids ): string {
		$all_categories = $this->categories->all();
		$category_ids   = null;

		// A selection that matches no existing category shows nothing instead of silently showing all sponsors.
		if ( [] !== $settings['category_ids'] ) {
			$category_ids = [];
			foreach ( $all_categories as $category ) {
				if ( in_array( $category->id, $settings['category_ids'], true ) ) {
					$category_ids[] = $category->id;
				}
			}
		} elseif ( [] !== $settings['categories'] ) {
			$category_ids = [];
			foreach ( $all_categories as $category ) {
				if ( in_array( $category->slug, $settings['categories'], true ) ) {
					$category_ids[] = $category->id;
				}
			}
		}

		// Projects and departments narrow the selection further; the same rule applies to unknown ones.
		$project_ids = null;
		if ( [] !== $settings['project_ids'] || [] !== $settings['projects'] ) {
			$project_ids = [];
			foreach ( $this->projects->all() as $project ) {
				$selected = [] !== $settings['project_ids']
					? in_array( $project->id, $settings['project_ids'], true )
					: in_array( $project->slug, $settings['projects'], true );

				if ( $selected ) {
					$project_ids[] = $project->id;
				}
			}
		}

		$sponsors = $this->sponsors->find(
			[
				'category_ids'  => $category_ids,
				'project_ids'   => $project_ids,
				'ids'           => $only_ids ? $settings['ids'] : null,
				'orderby'       => $settings['orderby'],
				'limit'         => $settings['limit'],
				'with_projects' => $settings['group'] && 'project' === $settings['group_by'],
			]
		);

		if ( [] === $sponsors ) {
			return '';
		}

		if ( ! $settings['group'] ) {
			$groups = [
				[
					'category' => null,
					'title'    => '',
					'sponsors' => $sponsors,
				],
			];
		} elseif ( 'project' === $settings['group_by'] ) {
			$groups = $this->group_by_project( $sponsors, $project_ids );
		} else {
			$groups = $this->group( $sponsors, $all_categories, $category_ids );
		}

		ob_start();
		$this->view->render(
			'public/sponsors',
			[
				'settings' => $settings,
				'groups'   => $groups,
			]
		);

		return trim( (string) ob_get_clean() );
	}

	/**
	 * Groups sponsors by category, in category order. A sponsor appears in each of its categories;
	 * sponsors without a (selected) category come last without a heading.
	 *
	 * @param list<PublicSponsor> $sponsors       Sponsors in display order.
	 * @param list<Category>      $all_categories All categories in display order.
	 * @param list<int>|null      $category_ids   Selected category ids, null for all.
	 *
	 * @return list<array{category: Category|null, title: string, sponsors: list<PublicSponsor>}>
	 */
	private function group( array $sponsors, array $all_categories, ?array $category_ids ): array {
		$groups  = [];
		$grouped = [];

		foreach ( $all_categories as $category ) {
			if ( null !== $category_ids && ! in_array( $category->id, $category_ids, true ) ) {
				continue;
			}

			$members = array_values(
				array_filter( $sponsors, static fn( PublicSponsor $sponsor ): bool => in_array( $category->id, $sponsor->category_ids, true ) )
			);

			if ( [] === $members ) {
				continue;
			}

			$groups[] = [
				'category' => $category,
				'title'    => $category->name,
				'sponsors' => $members,
			];

			foreach ( $members as $member ) {
				$grouped[ $member->id ] = true;
			}
		}

		$rest = array_values( array_filter( $sponsors, static fn( PublicSponsor $sponsor ): bool => ! isset( $grouped[ $sponsor->id ] ) ) );

		if ( [] !== $rest ) {
			$groups[] = [
				'category' => null,
				'title'    => '',
				'sponsors' => $rest,
			];
		}

		return $groups;
	}

	/**
	 * Groups sponsors by project or department, in the order of the project list. Only entries
	 * released for the website become a heading; sponsors of other entries come last without one,
	 * so an internal project name never reaches the page.
	 *
	 * @param list<PublicSponsor> $sponsors    Sponsors in display order.
	 * @param list<int>|null      $project_ids Selected project ids, null for all.
	 *
	 * @return list<array{category: Category|null, title: string, sponsors: list<PublicSponsor>}>
	 */
	private function group_by_project( array $sponsors, ?array $project_ids ): array {
		$groups  = [];
		$grouped = [];

		foreach ( $this->projects->all() as $project ) {
			if ( ! $project->is_public || ( null !== $project_ids && ! in_array( $project->id, $project_ids, true ) ) ) {
				continue;
			}

			$members = array_values(
				array_filter( $sponsors, static fn( PublicSponsor $sponsor ): bool => in_array( $project->id, $sponsor->project_ids, true ) )
			);

			if ( [] === $members ) {
				continue;
			}

			$groups[] = [
				'category' => null,
				'title'    => $project->name,
				'sponsors' => $members,
			];

			foreach ( $members as $member ) {
				$grouped[ $member->id ] = true;
			}
		}

		$rest = array_values( array_filter( $sponsors, static fn( PublicSponsor $sponsor ): bool => ! isset( $grouped[ $sponsor->id ] ) ) );

		if ( [] !== $rest ) {
			$groups[] = [
				'category' => null,
				'title'    => '',
				'sponsors' => $rest,
			];
		}

		return $groups;
	}
}
