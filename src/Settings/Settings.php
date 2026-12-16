<?php
/**
 * Plugin settings.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Settings;

use SponMan\SponsorManager\Core\Options;

/**
 * General settings of the free plugin, stored in one option.
 *
 * @phpstan-type SettingsData array{organization_name: string, organization_type: string, organization_logo_id: int, organization_email: string, organization_phone: string, organization_website: string, organization_address: string, contact_button_page: int, contact_button_target: string, contact_button_label: string, currency: string, delete_data_on_uninstall: bool}
 */
final class Settings {

	/**
	 * Settings group for the WordPress Settings API.
	 */
	public const GROUP = 'sponman_settings';

	/**
	 * Capability required to change the settings.
	 */
	public const CAPABILITY = 'sponman_manage_settings';

	/**
	 * Adds the WordPress hooks.
	 */
	public function register(): void {
		add_action( 'admin_init', [ $this, 'register_setting' ] );
		add_filter( 'option_page_capability_' . self::GROUP, [ $this, 'capability' ] );
	}

	/**
	 * Hook: admin_init.
	 */
	public function register_setting(): void {
		register_setting(
			self::GROUP,
			Options::SETTINGS,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize' ],
				'default'           => $this->defaults(),
				'show_in_rest'      => false,
			]
		);
	}

	/**
	 * Filter: capability needed to save the settings form.
	 */
	public function capability(): string {
		return self::CAPABILITY;
	}

	/**
	 * Default values.
	 *
	 * @return SettingsData
	 */
	public function defaults(): array {
		return [
			'organization_name'          => '',
			'organization_type'          => 'sports_club',
			'organization_logo_id'       => 0,
			'organization_email'         => '',
			'organization_phone'         => '',
			'organization_website'       => '',
			'organization_address'       => '',
			'contact_button_page'        => 0,
			'contact_button_target'      => '',
			'contact_button_label'       => '',
			'currency'                   => 'EUR',
			Options::SETTING_DELETE_DATA => false,
		];
	}

	/**
	 * All settings, completed with defaults and cleaned.
	 *
	 * @return SettingsData
	 */
	public function all(): array {
		return $this->sanitize( get_option( Options::SETTINGS, [] ) );
	}

	/**
	 * Stores some settings and keeps the others.
	 *
	 * @param array<string, mixed> $values Raw values by setting name.
	 */
	public function update( array $values ): void {
		update_option( Options::SETTINGS, $this->sanitize( array_merge( $this->all(), $values ) ) );
	}

	/**
	 * Name of the organization, falling back to the site title.
	 */
	public function organization_name(): string {
		$name = $this->all()['organization_name'];

		return '' !== $name ? $name : (string) get_bloginfo( 'name' );
	}

	/**
	 * Cleans submitted or stored settings. Unknown keys are dropped, invalid values fall back to the default.
	 *
	 * @param mixed $input Raw value.
	 *
	 * @return SettingsData
	 */
	public function sanitize( mixed $input ): array {
		$input    = is_array( $input ) ? $input : [];
		$defaults = $this->defaults();

		$name = $input['organization_name'] ?? '';
		$name = is_string( $name ) ? sanitize_text_field( $name ) : '';

		$type = $input['organization_type'] ?? '';
		$type = is_string( $type ) && isset( $this->organization_types()[ $type ] ) ? $type : $defaults['organization_type'];

		$currency = $input['currency'] ?? '';
		$currency = is_string( $currency ) && in_array( $currency, $this->currencies(), true ) ? $currency : $defaults['currency'];

		$logo_id = $input['organization_logo_id'] ?? 0;
		$logo_id = is_numeric( $logo_id ) ? absint( $logo_id ) : 0;
		$logo_id = $logo_id > 0 && wp_attachment_is_image( $logo_id ) ? $logo_id : 0;

		$email = $input['organization_email'] ?? '';
		$email = is_string( $email ) ? sanitize_email( $email ) : '';

		$phone = $input['organization_phone'] ?? '';
		$phone = is_string( $phone ) ? sanitize_text_field( $phone ) : '';

		$website = $input['organization_website'] ?? '';
		$website = is_string( $website ) ? esc_url_raw( trim( $website ), [ 'http', 'https' ] ) : '';

		$address = $input['organization_address'] ?? '';
		$address = is_string( $address ) ? sanitize_textarea_field( $address ) : '';

		$page_id = $input['contact_button_page'] ?? 0;
		$page_id = is_numeric( $page_id ) ? absint( $page_id ) : 0;
		$page_id = $page_id > 0 && 'page' === get_post_type( $page_id ) ? $page_id : 0;

		$target = $input['contact_button_target'] ?? '';

		$label = $input['contact_button_label'] ?? '';
		$label = is_string( $label ) ? sanitize_text_field( $label ) : '';

		return [
			'organization_name'          => mb_substr( $name, 0, 191 ),
			'organization_type'          => $type,
			'organization_logo_id'       => $logo_id,
			'organization_email'         => is_email( $email ) ? mb_substr( $email, 0, 191 ) : '',
			'organization_phone'         => mb_substr( $phone, 0, 50 ),
			'organization_website'       => mb_substr( $website, 0, 255 ),
			'organization_address'       => mb_substr( $address, 0, 500 ),
			'contact_button_page'        => $page_id,
			'contact_button_target'      => self::link_target( is_string( $target ) ? $target : '' ),
			'contact_button_label'       => mb_substr( $label, 0, 100 ),
			'currency'                   => $currency,
			Options::SETTING_DELETE_DATA => in_array( $input[ Options::SETTING_DELETE_DATA ] ?? false, [ true, 1, '1' ], true ),
		];
	}

	/**
	 * Cleans the target of a link that visitors follow: an e-mail address, or a web address
	 * (http, https, or a path on this site). Anything else gives "".
	 *
	 * @param string $value Raw value; "mailto:" in front of an address is accepted.
	 */
	public static function link_target( string $value ): string {
		$value = trim( $value );

		if ( '' === $value || 1 === preg_match( '/\s/', $value ) ) {
			return '';
		}

		$email = sanitize_email( (string) preg_replace( '/^mailto:/i', '', $value ) );

		if ( '' !== $email && false !== is_email( $email ) ) {
			return mb_strlen( $email ) <= 191 ? $email : '';
		}

		// A value with "@" that is no valid address must not end up as a web address.
		if ( str_contains( $value, '@' ) && 1 !== preg_match( '#^(https?:)?/#i', $value ) ) {
			return '';
		}

		$url = esc_url_raw( $value, [ 'http', 'https' ] );

		return mb_strlen( $url ) <= 255 ? $url : '';
	}

	/**
	 * Address of a page that visitors may see: only a published page gives an address,
	 * a draft, a private or a deleted page gives "".
	 *
	 * @param int $page_id Page id.
	 */
	public static function page_url( int $page_id ): string {
		if ( $page_id <= 0 || 'page' !== get_post_type( $page_id ) || 'publish' !== get_post_status( $page_id ) ) {
			return '';
		}

		$url = get_permalink( $page_id );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Target of the button in the contact box: the chosen page, else the address typed in.
	 */
	public function contact_button_target(): string {
		$settings = $this->all();
		$url      = self::page_url( $settings['contact_button_page'] );

		return '' !== $url ? $url : $settings['contact_button_target'];
	}

	/**
	 * Organization types with translated labels.
	 *
	 * @return array<string, string>
	 */
	public function organization_types(): array {
		return [
			'sports_club' => __( 'Sports club', 'sponman' ),
			'nonprofit'   => __( 'Non-profit organization', 'sponman' ),
			'event'       => __( 'Event organizer', 'sponman' ),
			'association' => __( 'Association or federation', 'sponman' ),
			'culture'     => __( 'Cultural organization', 'sponman' ),
			'education'   => __( 'School or educational institution', 'sponman' ),
			'public'      => __( 'Public institution', 'sponman' ),
			'company'     => __( 'Company', 'sponman' ),
			'other'       => __( 'Other', 'sponman' ),
		];
	}

	/**
	 * Supported main currencies as ISO 4217 codes.
	 *
	 * @return list<string>
	 */
	public function currencies(): array {
		/**
		 * Filters the currencies offered as main currency.
		 *
		 * @param list<string> $currencies ISO 4217 codes.
		 */
		$currencies = apply_filters(
			'sponman_currencies',
			[ 'EUR', 'CHF', 'USD', 'GBP', 'DKK', 'SEK', 'NOK', 'PLN', 'CZK', 'HUF', 'CAD', 'AUD' ]
		);

		$valid = [];
		foreach ( is_array( $currencies ) ? $currencies : [] as $currency ) {
			if ( is_string( $currency ) && 1 === preg_match( '/^[A-Z]{3}$/', $currency ) ) {
				$valid[] = $currency;
			}
		}

		return [] !== $valid ? $valid : [ 'EUR' ];
	}
}
