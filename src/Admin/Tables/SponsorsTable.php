<?php
/**
 * Sponsor list table.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Tables;

use WP_List_Table;
use SponMan\SponsorManager\Admin\Pages\SponsorsPage;
use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Models\Category;
use SponMan\SponsorManager\Models\Project;
use SponMan\SponsorManager\Sponsors\ProjectService;
use SponMan\SponsorManager\Models\Sponsor;
use SponMan\SponsorManager\Sponsors\SponsorOptions;

/**
 * The sponsor list with search, status views, category filter, sorting, paging and bulk actions.
 */
final class SponsorsTable extends WP_List_Table {

	public const PLURAL       = 'sponman-sponsors';
	public const NONCE_SINGLE = 'sponman_sponsor_action_';


	/**
	 * Categories by id.
	 *
	 * @var array<int, Category>
	 */
	private array $categories = [];

	/**
	 * Projects and departments for the filter.
	 *
	 * @var list<Project>
	 */
	private array $projects = [];

	/**
	 * Category ids per sponsor id for the current page.
	 *
	 * @var array<int, list<int>>
	 */
	private array $sponsor_categories = [];

	/**
	 * Project and department ids per sponsor id for the current page.
	 *
	 * @var array<int, list<int>>
	 */
	private array $sponsor_projects = [];

	/**
	 * Current filters.
	 *
	 * @var array{status: string, search: string, category_id: int, project_id: int, orderby: string, order: string, page: int}
	 */
	private array $filters;

	/**
	 * Constructor.
	 *
	 * @param SponsorRepository  $sponsors      Sponsor repository.
	 * @param CategoryRepository $category_repo Category repository.
	 * @param ProjectRepository  $project_repo  Project repository.
	 * @param string             $base_url      URL of the sponsors page without filters.
	 * @param bool               $can_edit      Whether the user may edit and archive sponsors.
	 * @param bool               $can_delete    Whether the user may delete sponsors permanently.
	 */
	public function __construct(
		private SponsorRepository $sponsors,
		private CategoryRepository $category_repo,
		private ProjectRepository $project_repo,
		private string $base_url,
		private bool $can_edit,
		private bool $can_delete,
	) {
		parent::__construct(
			[
				'singular' => 'sponman-sponsor',
				'plural'   => self::PLURAL,
				'ajax'     => false,
			]
		);

		$this->filters = self::filters_from_request();
	}

	/**
	 * Reads the list filters from the request.
	 *
	 * @return array{status: string, search: string, category_id: int, project_id: int, orderby: string, order: string, page: int}
	 */
	public static function filters_from_request(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list filters.
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';

		$filters = [
			'status'      => isset( SponsorOptions::statuses()[ $status ] ) ? $status : '',
			'search'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'category_id' => isset( $_GET['category'] ) ? absint( wp_unslash( $_GET['category'] ) ) : 0,
			'project_id'  => isset( $_GET['project'] ) ? absint( wp_unslash( $_GET['project'] ) ) : 0,
			'orderby'     => isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'name',
			'order'       => isset( $_GET['order'] ) && 'desc' === sanitize_key( wp_unslash( $_GET['order'] ) ) ? 'desc' : 'asc',
			'page'        => isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1,
		];
		// phpcs:enable

		return $filters;
	}

	/**
	 * {@inheritDoc}
	 */
	public function prepare_items(): void {
		foreach ( $this->category_repo->all() as $category ) {
			$this->categories[ $category->id ] = $category;
		}

		$this->projects = $this->project_repo->all();

		// The user's choice under "Screen Options"; get_items_per_page() falls back to the default.
		$per_page = SponsorsPage::per_page( $this->get_items_per_page( SponsorsPage::PER_PAGE_OPTION, SponsorsPage::PER_PAGE_DEFAULT ) );
		$result   = $this->sponsors->search( $this->filters + [ 'per_page' => $per_page ] );

		$this->items              = $result['items'];
		$this->sponsor_categories = $this->sponsors->category_ids_for(
			array_map( static fn( Sponsor $sponsor ): int => $sponsor->id, $result['items'] )
		);

		$this->sponsor_projects = [] !== $this->projects
			? $this->sponsors->project_ids_for( array_map( static fn( Sponsor $sponsor ): int => $sponsor->id, $result['items'] ) )
			: [];

		/**
		 * Fires after the sponsors of the current list page are known, so an extension can load the data
		 * for its own columns with one query instead of one per row.
		 *
		 * @param list<int> $sponsor_ids Ids of the sponsors on this page.
		 */
		do_action( 'sponman_sponsor_list_prepared', array_map( static fn( Sponsor $sponsor ): int => $sponsor->id, $result['items'] ) );

		$this->_column_headers = [ $this->get_columns(), [], $this->get_sortable_columns(), 'name' ];

		$this->set_pagination_args(
			[
				'total_items' => $result['total'],
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $result['total'] / $per_page ),
			]
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array<string, string>
	 */
	public function get_columns(): array {
		$columns = [
			'cb'             => '<input type="checkbox">',
			'logo'           => __( 'Logo', 'sponman' ),
			'name'           => __( 'Name', 'sponman' ),
			'sponsor_number' => __( 'Number', 'sponman' ),
			'categories'     => __( 'Categories', 'sponman' ),
			'projects'       => __( 'Projects and departments', 'sponman' ),
			'status'         => __( 'Status', 'sponman' ),
			'is_public'      => __( 'On website', 'sponman' ),
			'sponsor_since'  => __( 'Sponsor since', 'sponman' ),
			'sort_order'     => __( 'Order', 'sponman' ),
			'id'             => __( 'ID', 'sponman' ),
		];

		/**
		 * Filters the columns of the sponsor list. An extension adds its columns here; the content of a
		 * cell comes from the filter "sponman_sponsor_list_column".
		 *
		 * @param array<string, string> $columns Column labels by column key.
		 */
		$filtered = apply_filters( 'sponman_sponsor_list_columns', $columns );

		if ( ! is_array( $filtered ) ) {
			return $columns;
		}

		// Only well-formed new entries are taken over; the built-in columns cannot be changed or removed.
		$extra = [];
		foreach ( $filtered as $key => $label ) {
			if ( is_string( $key ) && is_string( $label ) && ! isset( $columns[ $key ] ) ) {
				$extra[ $key ] = $label;
			}
		}

		// New columns go in front of "Status", the rest of the order stays.
		$result = [];
		foreach ( $columns as $key => $label ) {
			if ( 'status' === $key ) {
				$result += $extra;
			}
			$result[ $key ] = $label;
		}

		return $result;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array<string, array{0: string, 1: bool}>
	 */
	protected function get_sortable_columns(): array {
		return [
			'name'          => [ 'name', false ],
			'status'        => [ 'status', false ],
			'sponsor_since' => [ 'sponsor_since', true ],
			'sort_order'    => [ 'sort_order', false ],
		];
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array<string, string>
	 */
	protected function get_views(): array {
		$counts   = $this->sponsors->count_by_status();
		$archived = $counts[ SponsorOptions::STATUS_ARCHIVED ] ?? 0;
		$all      = array_sum( $counts ) - $archived;

		$views = [
			'all' => $this->view_link( '', __( 'All', 'sponman' ), $all ),
		];

		foreach ( SponsorOptions::statuses() as $status => $label ) {
			if ( ( $counts[ $status ] ?? 0 ) > 0 ) {
				$views[ $status ] = $this->view_link( $status, $label, $counts[ $status ] );
			}
		}

		return $views;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @return array<string, string>
	 */
	protected function get_bulk_actions(): array {
		$actions = [];

		if ( SponsorOptions::STATUS_ARCHIVED === $this->filters['status'] ) {
			if ( $this->can_edit ) {
				$actions['restore'] = __( 'Restore', 'sponman' );
			}
			if ( $this->can_delete ) {
				$actions['delete'] = __( 'Delete permanently', 'sponman' );
			}
		} elseif ( $this->can_edit ) {
			$actions['archive'] = __( 'Archive', 'sponman' );
		}

		return $actions;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $which "top" or "bottom".
	 */
	protected function extra_tablenav( $which ): void {
		if ( 'top' !== $which || ( [] === $this->categories && [] === $this->projects ) ) {
			return;
		}

		echo '<div class="alignleft actions">';

		if ( [] !== $this->categories ) {
			$this->category_filter();
		}

		if ( [] !== $this->projects ) {
			$this->project_filter();
		}

		submit_button( __( 'Filter', 'sponman' ), '', 'filter_action', false );
		echo '</div>';
	}

	/**
	 * Outputs the project and department filter, grouped by kind.
	 */
	private function project_filter(): void {
		echo '<label class="screen-reader-text" for="sponman-filter-project">' . esc_html__( 'Filter by project or department', 'sponman' ) . '</label>';
		echo '<select name="project" id="sponman-filter-project">';
		echo '<option value="0">' . esc_html__( 'All projects and departments', 'sponman' ) . '</option>';

		foreach ( ProjectService::types() as $type => $label ) {
			$options = '';

			foreach ( $this->projects as $project ) {
				if ( $project->type === $type ) {
					$options .= sprintf(
						'<option value="%1$d" %2$s>%3$s</option>',
						$project->id,
						selected( $this->filters['project_id'], $project->id, false ),
						esc_html( $project->name )
					);
				}
			}

			if ( '' !== $options ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The options are escaped above.
				echo '<optgroup label="' . esc_attr( $label ) . '">' . $options . '</optgroup>';
			}
		}

		echo '</select>';
	}

	/**
	 * Outputs the category filter.
	 */
	private function category_filter(): void {
		echo '<label class="screen-reader-text" for="sponman-filter-category">' . esc_html__( 'Filter by category', 'sponman' ) . '</label>';
		echo '<select name="category" id="sponman-filter-category">';
		echo '<option value="0">' . esc_html__( 'All categories', 'sponman' ) . '</option>';

		foreach ( $this->categories as $category ) {
			printf(
				'<option value="%1$d" %2$s>%3$s</option>',
				(int) $category->id,
				selected( $this->filters['category_id'], $category->id, false ),
				esc_html( $category->name )
			);
		}

		echo '</select>';
	}

	/**
	 * {@inheritDoc}
	 */
	public function no_items(): void {
		if ( '' !== $this->filters['search'] || '' !== $this->filters['status'] || $this->filters['category_id'] > 0 || $this->filters['project_id'] > 0 ) {
			esc_html_e( 'No sponsors match your search.', 'sponman' );
			return;
		}

		esc_html_e( 'No sponsors yet. Add your first sponsor with the button above.', 'sponman' );
	}

	/**
	 * Checkbox column.
	 *
	 * @param Sponsor $item Sponsor.
	 */
	protected function column_cb( $item ): string {
		return sprintf(
			'<input type="checkbox" name="ids[]" id="sponman-select-%1$d" value="%1$d"><label class="screen-reader-text" for="sponman-select-%1$d">%2$s</label>',
			$item->id,
			/* translators: %s: sponsor name. */
			esc_html( sprintf( __( 'Select %s', 'sponman' ), $item->name ) )
		);
	}

	/**
	 * Logo column.
	 *
	 * @param Sponsor $item Sponsor.
	 */
	protected function column_logo( Sponsor $item ): string {
		if ( $item->logo_id <= 0 ) {
			return '<span class="sponman-logo-thumb sponman-logo-thumb--empty" aria-hidden="true"></span>';
		}

		$image = wp_get_attachment_image( $item->logo_id, 'thumbnail', false, [ 'alt' => '' ] );

		return '<span class="sponman-logo-thumb">' . $image . '</span>';
	}

	/**
	 * Name column with row actions.
	 *
	 * @param Sponsor $item Sponsor.
	 */
	protected function column_name( Sponsor $item ): string {
		$archived = SponsorOptions::STATUS_ARCHIVED === $item->status;
		$edit_url = add_query_arg(
			[
				'action' => 'edit',
				'id'     => $item->id,
			],
			$this->base_url
		);

		$name = esc_html( $item->name );
		if ( $this->can_edit ) {
			$name = sprintf( '<a class="row-title" href="%s">%s</a>', esc_url( $edit_url ), $name );
		}

		$actions = [];

		if ( $this->can_edit ) {
			$actions['edit'] = sprintf( '<a href="%s">%s</a>', esc_url( $edit_url ), esc_html__( 'Edit', 'sponman' ) );

			if ( $archived ) {
				$actions['restore'] = sprintf( '<a href="%s">%s</a>', esc_url( $this->action_url( 'restore', $item->id ) ), esc_html__( 'Restore', 'sponman' ) );
			} else {
				$actions['archive'] = sprintf( '<a href="%s">%s</a>', esc_url( $this->action_url( 'archive', $item->id ) ), esc_html__( 'Archive', 'sponman' ) );
			}
		}

		if ( $archived && $this->can_delete ) {
			$actions['delete'] = sprintf(
				'<a href="%s" data-sponman-confirm="%s">%s</a>',
				esc_url( $this->action_url( 'delete', $item->id ) ),
				esc_attr__( 'Delete this sponsor permanently? This cannot be undone.', 'sponman' ),
				esc_html__( 'Delete permanently', 'sponman' )
			);
		}

		$place = trim( $item->postal_code . ' ' . $item->city );

		return '<strong>' . $name . '</strong>'
			. ( '' !== $place ? '<span class="sponman-muted">' . esc_html( $place ) . '</span>' : '' )
			. $this->row_actions( $actions );
	}

	/**
	 * Categories column.
	 *
	 * @param Sponsor $item Sponsor.
	 */
	protected function column_categories( Sponsor $item ): string {
		$badges = [];

		foreach ( $this->sponsor_categories[ $item->id ] ?? [] as $category_id ) {
			$category = $this->categories[ $category_id ] ?? null;

			if ( null !== $category ) {
				$badges[ $category->sort_order . '-' . $category->id ] = sprintf(
					'<span class="sponman-tag"><span class="sponman-swatch" style="background-color: %s" aria-hidden="true"></span>%s</span>',
					esc_attr( $category->color ),
					esc_html( $category->name )
				);
			}
		}

		ksort( $badges, SORT_NATURAL );

		return [] !== $badges ? implode( ' ', $badges ) : '<span aria-hidden="true">–</span>';
	}

	/**
	 * Projects and departments column, in the order of the project list.
	 *
	 * @param Sponsor $item Sponsor.
	 */
	protected function column_projects( Sponsor $item ): string {
		$assigned = $this->sponsor_projects[ $item->id ] ?? [];
		$badges   = [];

		foreach ( $this->projects as $project ) {
			if ( in_array( $project->id, $assigned, true ) ) {
				$badges[] = '<span class="sponman-tag">' . esc_html( $project->name ) . '</span>';
			}
		}

		return [] !== $badges ? implode( ' ', $badges ) : '<span aria-hidden="true">–</span>';
	}

	/**
	 * Status column.
	 *
	 * @param Sponsor $item Sponsor.
	 */
	protected function column_status( Sponsor $item ): string {
		return sprintf(
			'<span class="sponman-status sponman-status--%s">%s</span>',
			esc_attr( $item->status ),
			esc_html( SponsorOptions::statuses()[ $item->status ] ?? $item->status )
		);
	}

	/**
	 * Visibility column.
	 *
	 * @param Sponsor $item Sponsor.
	 */
	protected function column_is_public( Sponsor $item ): string {
		return $item->is_public
			? '<span class="sponman-status sponman-status--public">' . esc_html__( 'Published', 'sponman' ) . '</span>'
			: '<span class="sponman-muted">' . esc_html__( 'Not published', 'sponman' ) . '</span>';
	}

	/**
	 * Columns without a method of their own.
	 *
	 * @param Sponsor $item        Sponsor.
	 * @param string  $column_name Column name.
	 */
	protected function column_default( $item, $column_name ): string {
		switch ( $column_name ) {
			case 'sponsor_number':
				return esc_html( $item->sponsor_number );
			case 'sponsor_since':
				$timestamp = '' !== $item->sponsor_since ? strtotime( $item->sponsor_since . ' 00:00:00 UTC' ) : false;
				return false !== $timestamp ? esc_html( (string) wp_date( (string) get_option( 'date_format' ), $timestamp, new \DateTimeZone( 'UTC' ) ) ) : '';
			case 'sort_order':
				return esc_html( (string) $item->sort_order );
			case 'id':
				return esc_html( (string) $item->id );
		}

		/**
		 * Filters the content of a column that an extension added. The value is output as it is, so the
		 * filter must escape it.
		 *
		 * @param string  $html        Escaped HTML of the cell, empty by default.
		 * @param string  $column_name Column key.
		 * @param Sponsor $item        Sponsor of the row.
		 */
		$html = apply_filters( 'sponman_sponsor_list_column', '', $column_name, $item );

		return is_string( $html ) ? $html : '';
	}

	/**
	 * A link for the status views above the table.
	 *
	 * @param string $status Status value, "" for all.
	 * @param string $label  Translated label.
	 * @param int    $count  Number of sponsors.
	 */
	private function view_link( string $status, string $label, int $count ): string {
		$url = '' !== $status ? add_query_arg( 'status', $status, $this->base_url ) : $this->base_url;

		return sprintf(
			'<a href="%s"%s>%s <span class="count">(%s)</span></a>',
			esc_url( $url ),
			$this->filters['status'] === $status ? ' class="current" aria-current="page"' : '',
			esc_html( $label ),
			esc_html( number_format_i18n( $count ) )
		);
	}

	/**
	 * URL of a row action, protected by a nonce for that sponsor.
	 *
	 * @param string $action Action name.
	 * @param int    $id     Sponsor id.
	 */
	private function action_url( string $action, int $id ): string {
		$args = [
			'action' => $action,
			'id'     => $id,
		];

		if ( '' !== $this->filters['status'] ) {
			$args['status'] = $this->filters['status'];
		}

		return wp_nonce_url( add_query_arg( $args, $this->base_url ), self::NONCE_SINGLE . $id );
	}
}
