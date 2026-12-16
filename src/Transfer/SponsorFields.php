<?php
/**
 * Sponsor fields for import and export.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Transfer;

/**
 * The sponsor columns of CSV files, in file order, with their translated labels.
 */
final class SponsorFields {

	/**
	 * Separator between several categories or projects in one cell.
	 */
	public const LIST_SEPARATOR = '|';

	/**
	 * Field name => label. The label is the column heading of exported files.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return [
			'sponsor_number'     => __( 'Sponsor number', 'sponman' ),
			'name'               => __( 'Name', 'sponman' ),
			'legal_form'         => __( 'Legal form', 'sponman' ),
			'sponsor_type'       => __( 'Type', 'sponman' ),
			'industry'           => __( 'Industry', 'sponman' ),
			'status'             => __( 'Status', 'sponman' ),
			'street'             => __( 'Street and number', 'sponman' ),
			'postal_code'        => __( 'Postal code', 'sponman' ),
			'city'               => __( 'City', 'sponman' ),
			'country'            => __( 'Country', 'sponman' ),
			'phone'              => __( 'Phone', 'sponman' ),
			'email'              => __( 'E-mail', 'sponman' ),
			'website'            => __( 'Website', 'sponman' ),
			'description'        => __( 'Description', 'sponman' ),
			'internal_notes'     => __( 'Internal notes', 'sponman' ),
			'first_contact_date' => __( 'First contact', 'sponman' ),
			'sponsor_since'      => __( 'Sponsor since', 'sponman' ),
			'sort_order'         => __( 'Position', 'sponman' ),
			'is_public'          => __( 'Show on the website', 'sponman' ),
			'categories'         => __( 'Categories', 'sponman' ),
			'projects'           => __( 'Projects & departments', 'sponman' ),
		];
	}

	/**
	 * Suggests a field for each column heading of an uploaded file: by field name or by label.
	 *
	 * @param list<string> $header Column headings.
	 *
	 * @return array<int, string> Column index => field name, "" for columns to ignore.
	 */
	public static function guess( array $header ): array {
		$known = [];
		foreach ( self::all() as $field => $label ) {
			$known[ self::normalize( $field ) ] = $field;
			$known[ self::normalize( $label ) ] = $field;
		}

		$mapping = [];
		$used    = [];

		foreach ( $header as $index => $heading ) {
			$field = $known[ self::normalize( $heading ) ] ?? '';

			// Each field can be filled from one column only.
			if ( '' !== $field && isset( $used[ $field ] ) ) {
				$field = '';
			}
			if ( '' !== $field ) {
				$used[ $field ] = true;
			}

			$mapping[ $index ] = $field;
		}

		return $mapping;
	}

	/**
	 * Lowercase without spaces and punctuation, to compare headings.
	 *
	 * @param string $value Heading.
	 */
	public static function normalize( string $value ): string {
		return (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', mb_strtolower( $value ) );
	}
}
