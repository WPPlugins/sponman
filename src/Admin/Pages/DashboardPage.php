<?php
/**
 * Dashboard page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\DisplayPreview;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Frontend\Shortcodes;
use SponMan\SponsorManager\Sponsors\SponsorOptions;
use SponMan\SponsorManager\Sponsors\SponsorStatistics;

/**
 * Overview with the most important figures, filtered by year, category and project.
 *
 * @phpstan-type Figures array{sponsors: int, active: int, public: int, added: int}
 * @phpstan-type Bar array{label: string, value: int, percent: int}
 * @phpstan-type Line array{label: string, value: int, url: string}
 */
final class DashboardPage implements AdminPage {

	public const SLUG = 'sponman';

	/**
	 * Capability for the sponsor list the figures link to.
	 */
	private const CAP_LIST = 'sponman_view_sponsors';

	/**
	 * Capability for adding and editing sponsors.
	 */
	private const CAP_EDIT = 'sponman_edit_sponsors';

	/**
	 * Most years offered in the filter and shown in the development chart.
	 */
	private const YEARS = 12;

	/**
	 * Number of sponsors in the list of recently added ones.
	 */
	private const RECENT = 5;

	/**
	 * Constructor.
	 *
	 * @param View               $view       Template renderer.
	 * @param Schema             $schema     Schema helper.
	 * @param SponsorStatistics  $statistics Sponsor figures.
	 * @param CategoryRepository $categories Category repository.
	 * @param ProjectRepository  $projects   Project repository.
	 * @param SponsorRepository  $sponsors   Sponsor repository.
	 */
	public function __construct(
		private View $view,
		private Schema $schema,
		private SponsorStatistics $statistics,
		private CategoryRepository $categories,
		private ProjectRepository $projects,
		private SponsorRepository $sponsors,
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
		return __( 'Dashboard', 'sponman' );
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
		return 10;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		$current = (int) wp_date( 'Y' );
		$data    = [
			'ready'       => false,
			'shortcodes'  => Shortcodes::examples(),
			'page'        => self::SLUG,
			'reset_url'   => add_query_arg( [ 'page' => self::SLUG ], admin_url( 'admin.php' ) ),
			'filtered'    => false,
			'year'        => $current,
			'years'       => [ $current ],
			'category_id' => 0,
			'project_id'  => 0,
			'categories'  => [],
			'projects'    => [],
			'figures'     => [
				'sponsors' => 0,
				'active'   => 0,
				'public'   => 0,
				'added'    => 0,
			],
			'total'       => 0,
			'months'      => [],
			'development' => [],
			'statuses'    => [],
			'by_category' => [],
			'by_project'  => [],
			'actions'     => $this->quick_actions(),
			'recent'      => [],
			'extra'       => [],
			'context'     => [
				'year'        => $current,
				'category_id' => 0,
				'project_id'  => 0,
			],
		];

		// The tables are missing while a database update is still pending or has failed.
		foreach ( [ 'sponsors', 'categories', 'sponsor_categories', 'projects', 'sponsor_projects' ] as $table ) {
			if ( ! $this->schema->table_exists( $table ) ) {
				$this->view->page( $this->title(), 'admin/dashboard', $data );
				return;
			}
		}

		$categories = [];
		foreach ( $this->categories->all() as $category ) {
			$categories[ $category->id ] = $category->name;
		}

		$projects = [];
		foreach ( $this->projects->all() as $project ) {
			$projects[ $project->id ] = $project->name;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only filters what is shown; nothing is changed.
		$year        = isset( $_GET['year'] ) ? absint( wp_unslash( $_GET['year'] ) ) : $current;
		$category_id = isset( $_GET['category'] ) ? absint( wp_unslash( $_GET['category'] ) ) : 0;
		$project_id  = isset( $_GET['project'] ) ? absint( wp_unslash( $_GET['project'] ) ) : 0;
		// phpcs:enable

		$category_id = isset( $categories[ $category_id ] ) ? $category_id : 0;
		$project_id  = isset( $projects[ $project_id ] ) ? $project_id : 0;

		// Years to choose from: from the first sponsor to today, the newest ones if there are many.
		$all_years = array_keys( $this->statistics->years() );
		$first     = [] !== $all_years ? min( $current, max( 1900, min( $all_years ) ) ) : $current;
		$last      = [] !== $all_years ? max( $current, min( $current + 5, max( $all_years ) ) ) : $current;
		$years     = range( max( $first, $last - self::YEARS + 1 ), $last );
		$year      = in_array( $year, $years, true ) ? $year : $current;

		$figures  = $this->statistics->figures( $year, $category_id, $project_id );
		$statuses = $this->statistics->statuses( $category_id, $project_id );
		$can_list = current_user_can( self::CAP_LIST );
		$list_url = static function ( array $args ) use ( $can_list, $category_id, $project_id ): string {
			if ( ! $can_list ) {
				return '';
			}

			$args += [
				'category' => $category_id,
				'project'  => $project_id,
			];

			return add_query_arg( [ 'page' => SponsorsPage::SLUG ] + array_filter( $args ), admin_url( 'admin.php' ) );
		};

		$status_lines = [];
		foreach ( SponsorOptions::statuses() as $status => $label ) {
			if ( SponsorOptions::STATUS_ARCHIVED !== $status ) {
				$status_lines[] = [
					'label' => $label,
					'value' => $statuses[ $status ] ?? 0,
					'url'   => $list_url( [ 'status' => $status ] ),
				];
			}
		}

		$month_bars = [];
		foreach ( $this->statistics->months( $year, $category_id, $project_id ) as $month => $value ) {
			$name = wp_date( 'M', (int) gmmktime( 12, 0, 0, $month, 15, $year ), new \DateTimeZone( 'UTC' ) );

			$month_bars[] = [
				'label' => is_string( $name ) ? $name : (string) $month,
				'value' => $value,
			];
		}

		// Sponsors at the end of each year: everything that joined up to then.
		$per_year    = $this->statistics->years( $category_id, $project_id );
		$development = [];
		foreach ( $years as $item ) {
			$total = 0;
			foreach ( $per_year as $joined => $number ) {
				if ( $joined <= $item ) {
					$total += $number;
				}
			}

			$development[] = [
				'label' => (string) $item,
				'value' => $total,
			];
		}

		$data = [
			'ready'       => true,
			'filtered'    => $category_id > 0 || $project_id > 0 || $year !== $current,
			'year'        => $year,
			'years'       => array_reverse( $years ),
			'category_id' => $category_id,
			'project_id'  => $project_id,
			'categories'  => $categories,
			'projects'    => $projects,
			'figures'     => $figures,
			'total'       => $this->categories->count(),
			'months'      => $this->bars( $month_bars ),
			'development' => $this->bars( $development ),
			'statuses'    => $status_lines,
			'by_category' => $this->lines( $categories, $this->statistics->categories( $category_id, $project_id ), 'category', $list_url ),
			'by_project'  => $this->lines( $projects, $this->statistics->projects( $category_id, $project_id ), 'project', $list_url ),
			'recent'      => $can_list ? $this->recent() : [],
			'context'     => [
				'year'        => $year,
				'category_id' => $category_id,
				'project_id'  => $project_id,
			],
		] + $data;

		$data['extra'] = $this->extra_figures( $data['context'] );

		$this->view->page( $this->title(), 'admin/dashboard', $data );
	}

	/**
	 * Buttons for the most common next steps, limited to what the user may do.
	 *
	 * @return list<array{label: string, url: string, primary: bool}>
	 */
	private function quick_actions(): array {
		$actions = [];
		$url     = static fn( string $page, array $args = [] ): string => add_query_arg( [ 'page' => $page ] + $args, admin_url( 'admin.php' ) );

		if ( current_user_can( self::CAP_EDIT ) ) {
			$actions[] = [
				'label'   => __( 'Add sponsor', 'sponman' ),
				'url'     => $url( SponsorsPage::SLUG, [ 'action' => 'new' ] ),
				'primary' => true,
			];
		}

		if ( current_user_can( self::CAP_LIST ) ) {
			$actions[] = [
				'label'   => __( 'All sponsors', 'sponman' ),
				'url'     => $url( SponsorsPage::SLUG ),
				'primary' => false,
			];
		}

		if ( current_user_can( TransferPage::CAP_IMPORT ) ) {
			$actions[] = [
				'label'   => __( 'Import sponsors', 'sponman' ),
				'url'     => $url( TransferPage::SLUG ),
				'primary' => false,
			];
		}

		if ( current_user_can( DisplayPreview::CAPABILITY ) ) {
			$actions[] = [
				'label'   => __( 'Displays', 'sponman' ),
				'url'     => $url( DisplaysPage::SLUG ),
				'primary' => false,
			];
		}

		return $actions;
	}

	/**
	 * The sponsors added last, archived ones left out. Only name, status and date are passed on.
	 *
	 * @return list<array{name: string, status: string, date: string, url: string}>
	 */
	private function recent(): array {
		$found = $this->sponsors->search(
			[
				'orderby'  => 'created_at',
				'order'    => 'desc',
				'per_page' => self::RECENT,
			]
		);

		$can_edit = current_user_can( self::CAP_EDIT );
		$statuses = SponsorOptions::statuses();
		$rows     = [];

		foreach ( $found['items'] as $sponsor ) {
			$created = strtotime( $sponsor->created_at . ' UTC' );
			$date    = false !== $created ? wp_date( (string) get_option( 'date_format' ), $created ) : false;

			$rows[] = [
				'name'   => $sponsor->name,
				'status' => $statuses[ $sponsor->status ] ?? $sponsor->status,
				'date'   => is_string( $date ) ? $date : '',
				'url'    => $can_edit
					? add_query_arg(
						[
							'page'   => SponsorsPage::SLUG,
							'action' => 'edit',
							'id'     => $sponsor->id,
						],
						admin_url( 'admin.php' )
					)
					: '',
			];
		}

		return $rows;
	}

	/**
	 * Figures that extensions add to the cards at the top.
	 *
	 * @param array{year: int, category_id: int, project_id: int} $context Current filters.
	 *
	 * @return array<string, int>
	 */
	private function extra_figures( array $context ): array {
		/**
		 * Filters additional figures shown as cards on the dashboard.
		 *
		 * @param array<string, int>                                  $figures Translated label => number.
		 * @param array{year: int, category_id: int, project_id: int} $context Current filters of the dashboard.
		 */
		$figures = apply_filters( 'sponman_dashboard_figures', [], $context );

		$clean = [];
		foreach ( is_array( $figures ) ? $figures : [] as $label => $value ) {
			if ( is_string( $label ) && '' !== $label && is_numeric( $value ) ) {
				$clean[ $label ] = (int) $value;
			}
		}

		return $clean;
	}

	/**
	 * Adds the height of each bar, relative to the largest value.
	 *
	 * @param list<array{label: string, value: int}> $bars Bars.
	 *
	 * @return list<Bar>
	 */
	private function bars( array $bars ): array {
		$max = max( 1, ...array_column( $bars, 'value' ) );

		return array_map(
			static fn( array $bar ): array => $bar + [ 'percent' => (int) round( 100 * $bar['value'] / $max ) ],
			$bars
		);
	}

	/**
	 * Lines of a breakdown, in the order of the names, entries without sponsors left out.
	 *
	 * @param array<int, string>                          $names    Id => name.
	 * @param array<int, int>                             $counts   Id => number of sponsors.
	 * @param string                                      $argument Name of the filter in the sponsor list.
	 * @param callable(array<string, int|string>): string $list_url Builds the link to the sponsor list.
	 *
	 * @return list<Line>
	 */
	private function lines( array $names, array $counts, string $argument, callable $list_url ): array {
		$lines = [];

		foreach ( $names as $id => $name ) {
			if ( ( $counts[ $id ] ?? 0 ) > 0 ) {
				$lines[] = [
					'label' => $name,
					'value' => $counts[ $id ],
					'url'   => $list_url( [ $argument => $id ] ),
				];
			}
		}

		return $lines;
	}
}
