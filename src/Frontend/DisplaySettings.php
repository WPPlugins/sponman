<?php
/**
 * Display settings.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Frontend;

/**
 * Defaults and validation for the settings of a public sponsor display.
 *
 * The same settings come from shortcode attributes, from saved displays and from the preview.
 *
 * @phpstan-type Settings array{
 *     layout: string,
 *     columns: int,
 *     columns_tablet: int,
 *     columns_mobile: int,
 *     categories: list<string>,
 *     category_ids: list<int>,
 *     projects: list<string>,
 *     project_ids: list<int>,
 *     ids: list<int>,
 *     group: bool,
 *     group_by: string,
 *     orderby: string,
 *     limit: int,
 *     link: bool,
 *     new_tab: bool,
 *     sponsored: bool,
 *     names: bool,
 *     description: bool,
 *     logo_height: int,
 *     gap: int,
 *     align: string,
 *     background: string,
 *     border: string,
 *     radius: int,
 *     padding: int,
 *     border_width: int,
 *     list_logo_width: int,
 *     hover: string,
 *     heading: string
 * }
 */
final class DisplaySettings {

	public const LAYOUTS     = [ 'grid', 'list' ];
	public const MAX_COLUMNS = 8;
	public const ALIGNMENTS  = [ 'left', 'center', 'right' ];
	public const HOVERS      = [ 'fade', 'zoom', 'color', 'none' ];
	public const HEADINGS    = [ 'h2', 'h3', 'h4' ];

	public const DEFAULT_PADDING         = 16;
	public const DEFAULT_BORDER_WIDTH    = 1;
	public const DEFAULT_LIST_LOGO_WIDTH = 180;

	/**
	 * Default settings.
	 *
	 * @return Settings
	 */
	public static function defaults(): array {
		return [
			'layout'          => 'grid',
			'columns'         => 4,
			// 0 means automatic: the stylesheet reduces the columns on its own.
			'columns_tablet'  => 0,
			'columns_mobile'  => 0,
			'categories'      => [],
			'category_ids'    => [],
			'projects'        => [],
			'project_ids'     => [],
			'ids'             => [],
			'group'           => false,
			'group_by'        => 'category',
			'orderby'         => 'order',
			'limit'           => 0,
			'link'            => true,
			'new_tab'         => true,
			'sponsored'       => true,
			'names'           => false,
			'description'     => false,
			'logo_height'     => 90,
			'gap'             => 24,
			'align'           => 'center',
			'background'      => '',
			'border'          => '',
			'radius'          => 0,
			'padding'         => self::DEFAULT_PADDING,
			'border_width'    => self::DEFAULT_BORDER_WIDTH,
			'list_logo_width' => self::DEFAULT_LIST_LOGO_WIDTH,
			'hover'           => 'fade',
			'heading'         => 'h3',
		];
	}

	/**
	 * Returns clean settings. Keys missing in $raw keep the value from $base; invalid values too.
	 *
	 * @param array<array-key, mixed> $raw  Untrusted values.
	 * @param Settings|null           $base Settings to start from, the defaults if null.
	 *
	 * @return Settings
	 */
	public static function sanitize( array $raw, ?array $base = null ): array {
		$out = $base ?? self::defaults();

		$out['layout']  = self::choice( $raw, 'layout', self::LAYOUTS, $out['layout'] );
		$out['orderby'] = self::choice( $raw, 'orderby', [ 'order', 'name' ], $out['orderby'] );
		$out['align']   = self::choice( $raw, 'align', self::ALIGNMENTS, $out['align'] );
		$out['hover']   = self::choice( $raw, 'hover', self::HOVERS, $out['hover'] );
		$out['heading'] = self::choice( $raw, 'heading', self::HEADINGS, $out['heading'] );

		$out['group_by'] = self::choice( $raw, 'group_by', [ 'category', 'project' ], $out['group_by'] );

		$out['columns']     = self::number( $raw, 'columns', 1, self::MAX_COLUMNS, $out['columns'] );
		$out['limit']       = self::number( $raw, 'limit', 0, 500, $out['limit'] );
		$out['logo_height'] = self::number( $raw, 'logo_height', 30, 300, $out['logo_height'] );
		$out['gap']         = self::number( $raw, 'gap', 0, 80, $out['gap'] );
		$out['radius']      = self::number( $raw, 'radius', 0, 100, $out['radius'] );

		$out['columns_tablet']  = self::number( $raw, 'columns_tablet', 0, self::MAX_COLUMNS, $out['columns_tablet'] );
		$out['columns_mobile']  = self::number( $raw, 'columns_mobile', 0, self::MAX_COLUMNS, $out['columns_mobile'] );
		$out['padding']         = self::number( $raw, 'padding', 0, 60, $out['padding'] );
		$out['border_width']    = self::number( $raw, 'border_width', 1, 10, $out['border_width'] );
		$out['list_logo_width'] = self::number( $raw, 'list_logo_width', 60, 400, $out['list_logo_width'] );

		$out['group']       = self::flag( $raw, 'group', $out['group'] );
		$out['link']        = self::flag( $raw, 'link', $out['link'] );
		$out['new_tab']     = self::flag( $raw, 'new_tab', $out['new_tab'] );
		$out['sponsored']   = self::flag( $raw, 'sponsored', $out['sponsored'] );
		$out['names']       = self::flag( $raw, 'names', $out['names'] );
		$out['description'] = self::flag( $raw, 'description', $out['description'] );

		$out['background'] = self::color( $raw, 'background', $out['background'] );
		$out['border']     = self::color( $raw, 'border', $out['border'] );

		foreach ( [ 'categories', 'projects' ] as $key ) {
			if ( isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ) {
				$slugs = [];
				foreach ( $raw[ $key ] as $slug ) {
					if ( is_string( $slug ) && '' !== sanitize_title( $slug ) ) {
						$slugs[] = sanitize_title( $slug );
					}
				}
				$out[ $key ] = array_values( array_unique( $slugs ) );
			}
		}

		foreach ( [ 'category_ids', 'project_ids', 'ids' ] as $key ) {
			if ( isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ) {
				$ids = [];
				foreach ( $raw[ $key ] as $id ) {
					if ( is_numeric( $id ) && (int) $id > 0 ) {
						$ids[] = (int) $id;
					}
				}
				$out[ $key ] = array_values( array_unique( $ids ) );
			}
		}

		return $out;
	}

	/**
	 * Columns of the logo grid on medium and small screens.
	 *
	 * Returns null while both are automatic: then the fixed rules of the stylesheet apply. As soon
	 * as one is set, both are returned, the automatic one with the value the stylesheet would use,
	 * and a phone never gets more columns than a tablet.
	 *
	 * @param int $columns Columns on large screens.
	 * @param int $tablet  Columns up to 900px, 0 for automatic.
	 * @param int $mobile  Columns up to 600px, 0 for automatic.
	 *
	 * @return array{tablet: int, mobile: int}|null
	 */
	public static function responsive_columns( int $columns, int $tablet, int $mobile ): ?array {
		if ( $tablet <= 0 && $mobile <= 0 ) {
			return null;
		}

		if ( $tablet <= 0 ) {
			$tablet = $columns >= 7 ? 4 : min( $columns, 3 );
		}

		if ( $mobile <= 0 ) {
			$mobile = min( $columns, $tablet, 2 );
		}

		return [
			'tablet' => max( 1, min( self::MAX_COLUMNS, $tablet ) ),
			'mobile' => max( 1, min( self::MAX_COLUMNS, $mobile ) ),
		];
	}

	/**
	 * Reads a yes/no value: booleans, 1/0 and the words yes, no, true, false, on, off.
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool|null Null if the value is not recognizable.
	 */
	public static function to_bool( mixed $value ): ?bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';

		if ( in_array( $value, [ 'yes', '1', 'true', 'on' ], true ) ) {
			return true;
		}
		if ( in_array( $value, [ 'no', '0', 'false', 'off' ], true ) ) {
			return false;
		}

		return null;
	}

	/**
	 * A value from a fixed list.
	 *
	 * @param array<array-key, mixed> $raw      Values.
	 * @param string                  $key      Key.
	 * @param list<string>            $allowed  Allowed values.
	 * @param string                  $fallback Value to keep otherwise.
	 */
	private static function choice( array $raw, string $key, array $allowed, string $fallback ): string {
		$value = $raw[ $key ] ?? null;

		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * A whole number, limited to a range.
	 *
	 * @param array<array-key, mixed> $raw      Values.
	 * @param string                  $key      Key.
	 * @param int                     $min      Minimum.
	 * @param int                     $max      Maximum.
	 * @param int                     $fallback Value to keep otherwise.
	 */
	private static function number( array $raw, string $key, int $min, int $max, int $fallback ): int {
		$value = $raw[ $key ] ?? null;

		return is_numeric( $value ) ? max( $min, min( $max, (int) $value ) ) : $fallback;
	}

	/**
	 * A yes/no value.
	 *
	 * @param array<array-key, mixed> $raw      Values.
	 * @param string                  $key      Key.
	 * @param bool                    $fallback Value to keep otherwise.
	 */
	private static function flag( array $raw, string $key, bool $fallback ): bool {
		return array_key_exists( $key, $raw ) ? ( self::to_bool( $raw[ $key ] ) ?? $fallback ) : $fallback;
	}

	/**
	 * A color as #rrggbb, or "" for none.
	 *
	 * @param array<array-key, mixed> $raw      Values.
	 * @param string                  $key      Key.
	 * @param string                  $fallback Value to keep otherwise.
	 */
	private static function color( array $raw, string $key, string $fallback ): string {
		if ( ! array_key_exists( $key, $raw ) || ! is_string( $raw[ $key ] ) ) {
			return $fallback;
		}

		if ( '' === $raw[ $key ] ) {
			return '';
		}

		return 1 === preg_match( '/^#[0-9a-fA-F]{6}$/', $raw[ $key ] ) ? strtolower( $raw[ $key ] ) : $fallback;
	}
}
