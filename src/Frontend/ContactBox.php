<?php
/**
 * Contact box of the organization.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Frontend;

use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Settings\Settings;

/**
 * The shortcode [sponsor_manager_contact] and the block "Sponsor contact": logo and contact data
 * of the organization from the settings, for example below a sponsor list ("Become a sponsor").
 *
 * Nothing of this is public unless the shortcode or the block is placed on a page.
 *
 * Attributes:
 *   title="Become a sponsor"  Heading; title="" hides it.
 *   heading="h2|h3|h4"        Heading level, default h3.
 *   logo="yes|no"             Show the logo of the organization, default yes.
 *   name="yes|no"             Show the name of the organization, default yes.
 *   address="yes|no"          Show the address, default yes.
 *   email="yes|no"            Show the e-mail address, default yes.
 *   phone="yes|no"            Show the phone number, default yes.
 *   website="yes|no"          Show the website, default yes.
 *   button="yes|no"           Show the button, default yes. It needs a target.
 *   button_text="Write to us" Text of the button; default from the settings, else "Become a sponsor".
 *   button_page="12"          Target of the button: id of a published page. Wins over button_url.
 *   button_url="/contact"     Target of the button: a web address or an e-mail address; default from the settings.
 *
 * Text between [sponsor_manager_contact] and [/sponsor_manager_contact] is shown above the
 * contact data. Without address, e-mail address, phone number, website and button the box
 * shows nothing.
 */
final class ContactBox {

	public const SHORTCODE = 'sponsor_manager_contact';

	/**
	 * The parts that can be switched off one by one.
	 */
	public const PARTS = [ 'logo', 'name', 'address', 'email', 'phone', 'website', 'button' ];

	/**
	 * Constructor.
	 *
	 * @param Settings       $settings Plugin settings.
	 * @param View           $view     Template renderer.
	 * @param SponsorDisplay $display  Display renderer, owner of the public stylesheet.
	 */
	public function __construct( private Settings $settings, private View $view, private SponsorDisplay $display ) {}

	/**
	 * Registers the shortcode.
	 */
	public function register(): void {
		add_shortcode( self::SHORTCODE, [ $this, 'render' ] );
	}

	/**
	 * Shortcode [sponsor_manager_contact]; the block renders through this method as well.
	 *
	 * @param array<array-key, mixed>|string $atts    Shortcode attributes.
	 * @param string|null                    $content Enclosed text.
	 */
	public function render( $atts, ?string $content = null ): string {
		$atts     = is_array( $atts ) ? $atts : [];
		$settings = $this->settings->all();

		$show = [];
		foreach ( self::PARTS as $part ) {
			$show[ $part ] = DisplaySettings::to_bool( $atts[ $part ] ?? true ) ?? true;
		}

		$address = $show['address'] ? $settings['organization_address'] : '';
		$email   = $show['email'] ? $settings['organization_email'] : '';
		$phone   = $show['phone'] ? $settings['organization_phone'] : '';
		$website = $show['website'] ? $settings['organization_website'] : '';

		$target = '';
		if ( $show['button'] ) {
			$own = isset( $atts['button_page'] ) && is_numeric( $atts['button_page'] ) ? Settings::page_url( absint( $atts['button_page'] ) ) : '';

			if ( '' === $own && isset( $atts['button_url'] ) && is_scalar( $atts['button_url'] ) ) {
				$own = Settings::link_target( (string) $atts['button_url'] );
			}

			$target = '' !== $own ? $own : $this->settings->contact_button_target();
		}

		// A box without any way to get in touch is of no use to visitors.
		if ( '' === $address && '' === $email && '' === $phone && '' === $website && '' === $target ) {
			return '';
		}

		$title = __( 'Become a sponsor', 'sponman' );
		if ( isset( $atts['title'] ) && is_scalar( $atts['title'] ) ) {
			$title = sanitize_text_field( (string) $atts['title'] );
		}

		$heading = isset( $atts['heading'] ) && is_string( $atts['heading'] ) ? strtolower( trim( $atts['heading'] ) ) : '';
		$heading = in_array( $heading, DisplaySettings::HEADINGS, true ) ? $heading : 'h3';

		$label = isset( $atts['button_text'] ) && is_scalar( $atts['button_text'] ) ? sanitize_text_field( (string) $atts['button_text'] ) : '';
		$label = '' !== $label ? $label : $settings['contact_button_label'];
		$label = '' !== $label ? $label : __( 'Become a sponsor', 'sponman' );

		$this->display->enqueue_assets();

		ob_start();
		$this->view->render(
			'public/contact',
			[
				'title'         => $title,
				'heading'       => $heading,
				'text'          => null !== $content ? trim( $content ) : '',
				'name'          => $show['name'] ? $this->settings->organization_name() : '',
				'logo_id'       => $show['logo'] ? $settings['organization_logo_id'] : 0,
				'address'       => $address,
				'email'         => $email,
				'phone'         => $phone,
				'website'       => $website,
				'button_target' => $target,
				'button_label'  => $label,
			]
		);

		return trim( (string) ob_get_clean() );
	}
}
