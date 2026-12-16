<?php
/**
 * Sponsors block.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Blocks;

use SponMan\SponsorManager\Database\Repositories\CategoryRepository;
use SponMan\SponsorManager\Database\Repositories\DisplayRepository;
use SponMan\SponsorManager\Database\Repositories\ProjectRepository;
use SponMan\SponsorManager\Frontend\DisplaySettings;
use SponMan\SponsorManager\Frontend\SponsorDisplay;

/**
 * The block "Sponsors": rendered on the server with the same code as the shortcode.
 *
 * The editor script is plain JavaScript without a build step; its texts and the lists of saved
 * displays and categories are handed over from PHP.
 */
final class SponsorsBlock {

	public const NAME   = 'sponsor-manager/sponsors';
	public const SCRIPT = 'sponman-block-sponsors';

	/**
	 * Constructor.
	 *
	 * @param SponsorDisplay     $display    Display renderer.
	 * @param DisplayRepository  $displays   Saved displays.
	 * @param CategoryRepository $categories Categories.
	 * @param ProjectRepository  $projects   Projects and departments.
	 */
	public function __construct(
		private SponsorDisplay $display,
		private DisplayRepository $displays,
		private CategoryRepository $categories,
		private ProjectRepository $projects,
	) {}

	/**
	 * Registers the hooks.
	 */
	public function register(): void {
		add_action( 'init', [ $this, 'register_block' ] );
		add_action( 'enqueue_block_editor_assets', [ $this, 'add_editor_data' ] );
	}

	/**
	 * Hook: init.
	 */
	public function register_block(): void {
		// The stylesheet handle from block.json must exist before the block is registered.
		$this->display->register_assets();

		$script_url = plugins_url( 'assets/js/block-sponsors.js', SPONMAN_FILE );
		if ( '' === $script_url ) {
			return;
		}

		wp_register_script(
			self::SCRIPT,
			$script_url,
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ],
			(string) filemtime( SPONMAN_DIR . '/assets/js/block-sponsors.js' ),
			[ 'in_footer' => true ]
		);

		register_block_type(
			SPONMAN_DIR . '/blocks/sponsors',
			[
				'title'           => __( 'Sponsors', 'sponman' ),
				'description'     => __( 'Shows sponsors as a logo grid or list.', 'sponman' ),
				'render_callback' => [ $this, 'render' ],
			]
		);
	}

	/**
	 * Hook: enqueue_block_editor_assets. Hands texts and choices to the editor script.
	 */
	public function add_editor_data(): void {
		$displays = [];
		foreach ( $this->displays->all() as $display ) {
			$displays[] = [
				'value' => $display->slug,
				'label' => $display->name,
			];
		}

		$categories = [];
		foreach ( $this->categories->all() as $category ) {
			$categories[] = [
				'id'    => $category->id,
				'label' => $category->name,
			];
		}

		$projects = [];
		foreach ( $this->projects->all() as $project ) {
			$projects[] = [
				'id'    => $project->id,
				'label' => $project->name,
			];
		}

		$data = [
			'block'      => self::NAME,
			'title'      => __( 'Sponsors', 'sponman' ),
			'summary'    => __( 'Shows sponsors as a logo grid or list.', 'sponman' ),
			'maxColumns' => DisplaySettings::MAX_COLUMNS,
			'displays'   => $displays,
			'categories' => $categories,
			'projects'   => $projects,
			'text'       => [
				'panelDisplay'     => __( 'Display', 'sponman' ),
				'savedDisplay'     => __( 'Saved display', 'sponman' ),
				'ownSettings'      => __( '— Settings of this block —', 'sponman' ),
				'savedDisplayHelp' => __( 'A saved display brings its own layout and design. It is managed under Sponsor Manager, Displays.', 'sponman' ),
				'layout'           => __( 'Layout', 'sponman' ),
				'grid'             => __( 'Logo grid', 'sponman' ),
				'list'             => __( 'Sponsor list', 'sponman' ),
				'columns'          => __( 'Columns', 'sponman' ),
				'panelContent'     => __( 'Selection', 'sponman' ),
				'categories'       => __( 'Categories', 'sponman' ),
				'categoriesHelp'   => __( 'Without a selection, sponsors of all categories are shown.', 'sponman' ),
				'projects'         => __( 'Projects & departments', 'sponman' ),
				'projectsHelp'     => __( 'With a selection, only sponsors assigned to one of these entries are shown.', 'sponman' ),
				'group'            => __( 'Group by category, with headings', 'sponman' ),
				'names'            => __( 'Name below the logo (the list always shows the name)', 'sponman' ),
				'description'      => __( 'Description', 'sponman' ),
				'orderby'          => __( 'Sort by', 'sponman' ),
				'orderPosition'    => __( 'Position of the sponsor', 'sponman' ),
				'orderName'        => __( 'Name', 'sponman' ),
				'limit'            => __( 'Maximum number', 'sponman' ),
				'limitHelp'        => __( '0 shows all matching sponsors.', 'sponman' ),
				'panelLinks'       => __( 'Links', 'sponman' ),
				'link'             => __( 'Link to the sponsor website', 'sponman' ),
				'newTab'           => __( 'Open links in a new tab', 'sponman' ),
				'sponsored'        => __( 'Mark links as sponsored for search engines (rel="sponsored")', 'sponman' ),
			],
		];

		wp_add_inline_script( self::SCRIPT, 'window.sponmanBlock = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Renders the block.
	 *
	 * @param array<array-key, mixed> $attributes Block attributes.
	 */
	public function render( array $attributes ): string {
		$html = $this->html( $attributes );

		if ( '' === $html ) {
			// In the editor preview an empty block would be invisible and hard to select.
			if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
				return '';
			}

			$html = '<p class="sponman-sponsors-empty">' . esc_html__( 'No published sponsors match these settings.', 'sponman' ) . '</p>';
		}

		return sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html );
	}

	/**
	 * The display for the given block attributes.
	 *
	 * @param array<array-key, mixed> $attributes Block attributes.
	 */
	private function html( array $attributes ): string {
		$slug = isset( $attributes['display'] ) && is_string( $attributes['display'] ) ? sanitize_title( $attributes['display'] ) : '';

		if ( '' !== $slug ) {
			$saved = $this->displays->find_by_slug( $slug );

			// A deleted display shows nothing instead of falling back to all sponsors.
			if ( null === $saved ) {
				return '';
			}

			$settings = DisplaySettings::sanitize( $saved->settings );
		} else {
			$raw = [
				'category_ids' => $attributes['categoryIds'] ?? [],
				'project_ids'  => $attributes['projectIds'] ?? [],
				'new_tab'      => $attributes['newTab'] ?? true,
			];

			foreach ( [ 'layout', 'columns', 'group', 'orderby', 'limit', 'names', 'description', 'link', 'sponsored' ] as $key ) {
				if ( array_key_exists( $key, $attributes ) ) {
					$raw[ $key ] = $attributes[ $key ];
				}
			}

			$settings = DisplaySettings::sanitize( $raw );
		}

		$settings['ids']        = [];
		$settings['categories'] = [];
		$settings['projects']   = [];

		return $this->display->render( $settings );
	}
}
