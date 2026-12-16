<?php
/**
 * Shortcodes.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Frontend;

use SponMan\SponsorManager\Database\Repositories\DisplayRepository;

/**
 * The shortcodes [sponsor_manager] and [sponsor_manager_single].
 *
 * [sponsor_manager] attributes:
 *   display="main"         A saved display (short name). Other attributes override its settings.
 *   layout="grid|list"     Logo grid (default) or list with name and description.
 *   columns="1-8"          Columns of the grid, default 4.
 *   columns_tablet="1-8"   Columns on medium screens (up to 900px); default automatic.
 *   columns_mobile="1-8"   Columns on small screens (up to 600px); default automatic.
 *   category="gold,silver" Category short names; default all categories.
 *   project="festival"     Short names of projects or departments; default no restriction.
 *   group="category"       Group by category with headings.
 *   group="project"        Group by project or department; only those released for the website get a heading.
 *   orderby="order|name"   Sort by position (default) or name.
 *   limit="12"             Maximum number of sponsors.
 *   link="yes|no"          Link logos to the sponsor website, default yes.
 *   new_tab="yes|no"       Open links in a new tab, default yes.
 *   sponsored="yes|no"     Mark links with rel="sponsored", default yes.
 *   names="yes|no"         Show the name below the logo in the grid, default no.
 *   description="yes|no"   Show the description; default yes for the list, no for the grid.
 *
 * [sponsor_manager_single id="15"] shows one sponsor and accepts the link attributes as well as
 * names and description.
 */
final class Shortcodes {

	public const LIST   = 'sponsor_manager';
	public const SINGLE = 'sponsor_manager_single';

	/**
	 * Attributes of [sponsor_manager] that are passed on as display settings.
	 */
	private const SETTING_ATTRIBUTES = [ 'layout', 'columns', 'columns_tablet', 'columns_mobile', 'orderby', 'limit', 'link', 'new_tab', 'sponsored', 'names', 'description' ];

	/**
	 * Constructor.
	 *
	 * @param SponsorDisplay    $display  Display renderer.
	 * @param DisplayRepository $displays Saved displays.
	 */
	public function __construct( private SponsorDisplay $display, private DisplayRepository $displays ) {}

	/**
	 * Example shortcodes with an explanation, for the dashboard and the help page.
	 *
	 * @return array<string, string>
	 */
	public static function examples(): array {
		return [
			'[sponsor_manager]'                          => __( 'Logo grid with all published sponsors.', 'sponman' ),
			'[sponsor_manager columns="3" names="yes"]'  => __( 'Three columns, with the name below each logo.', 'sponman' ),
			'[sponsor_manager category="gold"]'          => __( 'Only one category; use the short name of the category. Several are separated by commas.', 'sponman' ),
			'[sponsor_manager project="festival"]'       => __( 'Only sponsors of one project or department; use its short name.', 'sponman' ),
			'[sponsor_manager group="category"]'         => __( 'Grouped by category, with headings.', 'sponman' ),
			'[sponsor_manager group="project"]'          => __( 'Grouped by project or department. Only names released for the website become headings.', 'sponman' ),
			'[sponsor_manager layout="list"]'            => __( 'List with logo, name and description.', 'sponman' ),
			'[sponsor_manager orderby="name" limit="8"]' => __( 'Sorted by name instead of position, at most eight sponsors.', 'sponman' ),
			'[sponsor_manager link="no"]'                => __( 'Logos without a link to the sponsor website.', 'sponman' ),
			'[sponsor_manager_single id="15"]'           => __( 'A single sponsor; the ID is shown in the sponsor list.', 'sponman' ),
			'[sponsor_manager_contact]'                  => __( 'Contact box with logo, name, address, e-mail, phone and website of the organization from the settings and a button to get in touch, for example below the sponsors. Also available as the block "Sponsor contact".', 'sponman' ),
			'[sponsor_manager display="main"]'           => __( 'A saved display with its own design; create it under Displays and copy the shortcode from there.', 'sponman' ),
		];
	}

	/**
	 * Registers the shortcodes and the stylesheet.
	 */
	public function register(): void {
		add_shortcode( self::LIST, [ $this, 'render_list' ] );
		add_shortcode( self::SINGLE, [ $this, 'render_single' ] );
		add_action( 'wp_enqueue_scripts', [ $this->display, 'register_assets' ] );
		// The shortcode can also run where wp_enqueue_scripts never fires, e.g. in the block editor preview.
		add_action( 'admin_enqueue_scripts', [ $this->display, 'register_assets' ] );
	}

	/**
	 * Shortcode [sponsor_manager].
	 *
	 * @param array<array-key, mixed>|string $atts Shortcode attributes.
	 */
	public function render_list( $atts ): string {
		$atts = is_array( $atts ) ? $atts : [];
		$base = null;

		$display_slug = isset( $atts['display'] ) && is_string( $atts['display'] ) ? sanitize_title( $atts['display'] ) : '';
		if ( isset( $atts['display'] ) ) {
			$saved = '' !== $display_slug ? $this->displays->find_by_slug( $display_slug ) : null;

			// An unknown display shows nothing instead of a default grid with all sponsors.
			if ( null === $saved ) {
				return '';
			}

			$base = DisplaySettings::sanitize( $saved->settings );
		}

		$raw = [];
		foreach ( self::SETTING_ATTRIBUTES as $attribute ) {
			if ( isset( $atts[ $attribute ] ) && is_scalar( $atts[ $attribute ] ) ) {
				$raw[ $attribute ] = strtolower( trim( (string) $atts[ $attribute ] ) );
			}
		}

		if ( isset( $atts['group'] ) && is_scalar( $atts['group'] ) ) {
			$group        = strtolower( trim( (string) $atts['group'] ) );
			$raw['group'] = in_array( $group, [ 'category', 'project' ], true ) ? true : $group;

			if ( 'category' === $group || 'project' === $group ) {
				$raw['group_by'] = $group;
			}
		}

		if ( isset( $atts['category'] ) && is_scalar( $atts['category'] ) ) {
			$slugs             = array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) $atts['category'] ) ) ) );
			$raw['categories'] = $slugs;
			// An attribute that was given but contains no usable short name must not show everything:
			// an id that cannot exist selects nothing.
			$raw['category_ids'] = [] !== $slugs ? [] : [ PHP_INT_MAX ];
		}

		if ( isset( $atts['project'] ) && is_scalar( $atts['project'] ) ) {
			$slugs              = array_values( array_filter( array_map( 'sanitize_title', explode( ',', (string) $atts['project'] ) ) ) );
			$raw['projects']    = $slugs;
			$raw['project_ids'] = [] !== $slugs ? [] : [ PHP_INT_MAX ];
		}

		$settings = DisplaySettings::sanitize( $raw, $base );

		// Without a saved display, the list shows the description unless told otherwise.
		if ( null === $base && ! isset( $raw['description'] ) ) {
			$settings['description'] = 'list' === $settings['layout'];
		}

		$settings['ids'] = [];

		return $this->display->render( $settings );
	}

	/**
	 * Shortcode [sponsor_manager_single id="15"].
	 *
	 * @param array<array-key, mixed>|string $atts Shortcode attributes.
	 */
	public function render_single( $atts ): string {
		$atts = is_array( $atts ) ? $atts : [];
		$id   = isset( $atts['id'] ) && is_scalar( $atts['id'] ) ? absint( $atts['id'] ) : 0;

		if ( 0 === $id ) {
			return '';
		}

		$raw = [
			'layout'      => 'list',
			'columns'     => 1,
			'ids'         => [ $id ],
			'names'       => true,
			'description' => true,
		];

		foreach ( [ 'link', 'new_tab', 'sponsored', 'names', 'description' ] as $attribute ) {
			if ( isset( $atts[ $attribute ] ) && is_scalar( $atts[ $attribute ] ) ) {
				$raw[ $attribute ] = strtolower( trim( (string) $atts[ $attribute ] ) );
			}
		}

		return $this->display->render( DisplaySettings::sanitize( $raw ), true );
	}
}
