<?php
/**
 * Fixed choices for sponsor fields.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Sponsors;

/**
 * The allowed values of the sponsor status, type and country fields with their translated labels.
 */
final class SponsorOptions {

	public const STATUS_ACTIVE   = 'active';
	public const STATUS_ARCHIVED = 'archived';

	/**
	 * Sponsor statuses. The general status is independent of the status of single contracts.
	 *
	 * @return array<string, string>
	 */
	public static function statuses(): array {
		return [
			'prospect'            => __( 'Prospect', 'sponman' ),
			'in_contact'          => __( 'In contact', 'sponman' ),
			'offer_made'          => __( 'Offer made', 'sponman' ),
			'negotiating'         => __( 'Negotiating', 'sponman' ),
			self::STATUS_ACTIVE   => __( 'Active', 'sponman' ),
			'paused'              => __( 'Paused', 'sponman' ),
			'former'              => __( 'Former', 'sponman' ),
			'declined'            => __( 'Declined', 'sponman' ),
			self::STATUS_ARCHIVED => __( 'Archived', 'sponman' ),
		];
	}

	/**
	 * Sponsor types.
	 *
	 * @return array<string, string>
	 */
	public static function types(): array {
		return [
			'company'      => __( 'Company', 'sponman' ),
			'individual'   => __( 'Private individual', 'sponman' ),
			'organization' => __( 'Organization', 'sponman' ),
		];
	}

	/**
	 * Countries by ISO 3166-1 alpha-2 code, sorted by name.
	 *
	 * Names come from the PHP intl extension in the current language; without it the plugin's own
	 * translated names are used. Codes added through the filter have no own name and then show the code.
	 *
	 * @return array<string, string>
	 */
	public static function countries(): array {
		$names = [
			'AD' => __( 'Andorra', 'sponman' ),
			'AL' => __( 'Albania', 'sponman' ),
			'AT' => __( 'Austria', 'sponman' ),
			'AU' => __( 'Australia', 'sponman' ),
			'BA' => __( 'Bosnia and Herzegovina', 'sponman' ),
			'BE' => __( 'Belgium', 'sponman' ),
			'BG' => __( 'Bulgaria', 'sponman' ),
			'BR' => __( 'Brazil', 'sponman' ),
			'CA' => __( 'Canada', 'sponman' ),
			'CH' => __( 'Switzerland', 'sponman' ),
			'CN' => __( 'China', 'sponman' ),
			'CY' => __( 'Cyprus', 'sponman' ),
			'CZ' => __( 'Czechia', 'sponman' ),
			'DE' => __( 'Germany', 'sponman' ),
			'DK' => __( 'Denmark', 'sponman' ),
			'EE' => __( 'Estonia', 'sponman' ),
			'ES' => __( 'Spain', 'sponman' ),
			'FI' => __( 'Finland', 'sponman' ),
			'FR' => __( 'France', 'sponman' ),
			'GB' => __( 'United Kingdom', 'sponman' ),
			'GR' => __( 'Greece', 'sponman' ),
			'HR' => __( 'Croatia', 'sponman' ),
			'HU' => __( 'Hungary', 'sponman' ),
			'IE' => __( 'Ireland', 'sponman' ),
			'IN' => __( 'India', 'sponman' ),
			'IS' => __( 'Iceland', 'sponman' ),
			'IT' => __( 'Italy', 'sponman' ),
			'JP' => __( 'Japan', 'sponman' ),
			'LI' => __( 'Liechtenstein', 'sponman' ),
			'LT' => __( 'Lithuania', 'sponman' ),
			'LU' => __( 'Luxembourg', 'sponman' ),
			'LV' => __( 'Latvia', 'sponman' ),
			'MC' => __( 'Monaco', 'sponman' ),
			'MD' => __( 'Moldova', 'sponman' ),
			'ME' => __( 'Montenegro', 'sponman' ),
			'MK' => __( 'North Macedonia', 'sponman' ),
			'MT' => __( 'Malta', 'sponman' ),
			'NL' => __( 'Netherlands', 'sponman' ),
			'NO' => __( 'Norway', 'sponman' ),
			'NZ' => __( 'New Zealand', 'sponman' ),
			'PL' => __( 'Poland', 'sponman' ),
			'PT' => __( 'Portugal', 'sponman' ),
			'RO' => __( 'Romania', 'sponman' ),
			'RS' => __( 'Serbia', 'sponman' ),
			'SE' => __( 'Sweden', 'sponman' ),
			'SI' => __( 'Slovenia', 'sponman' ),
			'SK' => __( 'Slovakia', 'sponman' ),
			'SM' => __( 'San Marino', 'sponman' ),
			'TR' => __( 'Türkiye', 'sponman' ),
			'UA' => __( 'Ukraine', 'sponman' ),
			'US' => __( 'United States', 'sponman' ),
			'VA' => __( 'Vatican City', 'sponman' ),
			'XK' => __( 'Kosovo', 'sponman' ),
			'ZA' => __( 'South Africa', 'sponman' ),
		];
		$codes = array_keys( $names );

		/**
		 * Filters the country codes offered for sponsor addresses.
		 *
		 * @param list<string> $codes ISO 3166-1 alpha-2 codes.
		 */
		$codes = apply_filters( 'sponman_country_codes', $codes );

		$countries = [];
		$locale    = determine_locale();

		foreach ( is_array( $codes ) ? $codes : [] as $code ) {
			if ( ! is_string( $code ) || 1 !== preg_match( '/^[A-Z]{2}$/', $code ) ) {
				continue;
			}

			$name = class_exists( \Locale::class ) ? \Locale::getDisplayRegion( '-' . $code, $locale ) : '';

			$countries[ $code ] = is_string( $name ) && '' !== $name && $name !== $code ? $name : ( $names[ $code ] ?? $code );
		}

		asort( $countries, SORT_LOCALE_STRING );

		return $countries;
	}
}
