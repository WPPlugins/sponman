<?php
/**
 * Contact block.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Blocks;

use SponMan\SponsorManager\Admin\Pages\SettingsPage;
use SponMan\SponsorManager\Frontend\ContactBox;
use SponMan\SponsorManager\Frontend\DisplaySettings;
use SponMan\SponsorManager\Frontend\SponsorDisplay;
use SponMan\SponsorManager\Settings\Settings;

/**
 * The block "Sponsor contact": rendered on the server with the same code as the shortcode
 * [sponsor_manager_contact].
 *
 * The editor script is plain JavaScript without a build step; its texts are handed over from PHP.
 * The contact data itself comes from the settings and is not stored in the block.
 */
final class ContactBlock {

	public const NAME   = 'sponsor-manager/contact';
	public const SCRIPT = 'sponman-block-contact';

	/**
	 * Most pages offered in the editor; sites with more use the address field.
	 */
	private const MAX_PAGES = 200;

	/**
	 * Block attributes that switch a part of the box on or off, with the shortcode attribute they map to.
	 */
	private const PARTS = [
		'showLogo'    => 'logo',
		'showName'    => 'name',
		'showAddress' => 'address',
		'showEmail'   => 'email',
		'showPhone'   => 'phone',
		'showWebsite' => 'website',
		'showButton'  => 'button',
	];

	/**
	 * Constructor.
	 *
	 * @param ContactBox     $contact Contact box renderer.
	 * @param SponsorDisplay $display Display renderer, owner of the public stylesheet.
	 */
	public function __construct( private ContactBox $contact, private SponsorDisplay $display ) {}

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
		if ( ! wp_style_is( SponsorDisplay::STYLE, 'registered' ) ) {
			$this->display->register_assets();
		}

		$script_url = plugins_url( 'assets/js/block-contact.js', SPONMAN_FILE );
		if ( '' === $script_url ) {
			return;
		}

		wp_register_script(
			self::SCRIPT,
			$script_url,
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ],
			(string) filemtime( SPONMAN_DIR . '/assets/js/block-contact.js' ),
			[ 'in_footer' => true ]
		);

		register_block_type(
			SPONMAN_DIR . '/blocks/contact',
			[
				'title'           => __( 'Sponsor contact', 'sponman' ),
				'description'     => __( 'Shows logo and contact data of the organization, with a button to get in touch.', 'sponman' ),
				'render_callback' => [ $this, 'render' ],
			]
		);
	}

	/**
	 * Hook: enqueue_block_editor_assets. Hands the texts to the editor script.
	 */
	public function add_editor_data(): void {
		$data = [
			'block'        => self::NAME,
			'title'        => __( 'Sponsor contact', 'sponman' ),
			'summary'      => __( 'Shows logo and contact data of the organization, with a button to get in touch.', 'sponman' ),
			'defaultTitle' => __( 'Become a sponsor', 'sponman' ),
			'pages'        => $this->pages(),
			'settingsUrl'  => current_user_can( Settings::CAPABILITY ) ? add_query_arg( [ 'page' => SettingsPage::SLUG ], admin_url( 'admin.php' ) ) : '',
			'text'         => [
				'panelContent'  => __( 'Content', 'sponman' ),
				'showTitle'     => __( 'Show a heading', 'sponman' ),
				'title'         => __( 'Heading', 'sponman' ),
				'heading'       => __( 'Heading level', 'sponman' ),
				'intro'         => __( 'Text above the contact data', 'sponman' ),
				'panelParts'    => __( 'Contact data', 'sponman' ),
				'partsHelp'     => __( 'The contact data comes from Sponsor Manager, Settings. Empty fields are left out.', 'sponman' ),
				'openSettings'  => __( 'Open the settings', 'sponman' ),
				'showLogo'      => __( 'Logo', 'sponman' ),
				'showName'      => __( 'Name', 'sponman' ),
				'showAddress'   => __( 'Address', 'sponman' ),
				'showEmail'     => __( 'E-mail', 'sponman' ),
				'showPhone'     => __( 'Phone', 'sponman' ),
				'showWebsite'   => __( 'Website', 'sponman' ),
				'panelButton'   => __( 'Button', 'sponman' ),
				'showButton'    => __( 'Show the button', 'sponman' ),
				'buttonText'    => __( 'Text of the button', 'sponman' ),
				'buttonPage'    => __( 'Page of the button', 'sponman' ),
				'buttonPageOwn' => __( 'From the settings, or the target below', 'sponman' ),
				'buttonUrl'     => __( 'Or another target', 'sponman' ),
				'buttonUrlHelp' => __( 'An address or an e-mail address. Empty uses the target from the settings; without any target there is no button.', 'sponman' ),
			],
		];

		wp_add_inline_script( self::SCRIPT, 'window.sponmanContactBlock = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Published pages for the choice in the editor, by title.
	 *
	 * @return list<array{value: int, label: string}>
	 */
	private function pages(): array {
		$pages = get_pages(
			[
				'post_status' => 'publish',
				'sort_column' => 'post_title',
				'number'      => self::MAX_PAGES,
			]
		);

		$options = [];
		foreach ( is_array( $pages ) ? $pages : [] as $page ) {
			$title     = trim( wp_strip_all_tags( $page->post_title ) );
			$options[] = [
				'value' => (int) $page->ID,
				'label' => '' !== $title ? $title : '#' . $page->ID,
			];
		}

		return $options;
	}

	/**
	 * Renders the block.
	 *
	 * @param array<array-key, mixed> $attributes Block attributes.
	 */
	public function render( array $attributes ): string {
		$atts = [];

		foreach ( self::PARTS as $attribute => $part ) {
			$atts[ $part ] = DisplaySettings::to_bool( $attributes[ $attribute ] ?? true ) ?? true;
		}

		if ( false === ( $attributes['showTitle'] ?? true ) ) {
			$atts['title'] = '';
		} elseif ( isset( $attributes['title'] ) && is_string( $attributes['title'] ) && '' !== trim( $attributes['title'] ) ) {
			$atts['title'] = $attributes['title'];
		}

		foreach ( [
			'heading'    => 'heading',
			'buttonText' => 'button_text',
			'buttonUrl'  => 'button_url',
		] as $attribute => $name ) {
			if ( isset( $attributes[ $attribute ] ) && is_string( $attributes[ $attribute ] ) && '' !== $attributes[ $attribute ] ) {
				$atts[ $name ] = $attributes[ $attribute ];
			}
		}

		if ( isset( $attributes['buttonPage'] ) && is_numeric( $attributes['buttonPage'] ) && (int) $attributes['buttonPage'] > 0 ) {
			$atts['button_page'] = (int) $attributes['buttonPage'];
		}

		$text = isset( $attributes['text'] ) && is_string( $attributes['text'] ) ? $attributes['text'] : '';
		$html = $this->contact->render( $atts, $text );

		if ( '' === $html ) {
			// In the editor preview an empty block would be invisible and hard to select.
			if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST ) {
				return '';
			}

			$html = '<p class="sponman-sponsors-empty">' . esc_html__( 'No contact data to show yet. Enter it under Sponsor Manager, Settings.', 'sponman' ) . '</p>';
		}

		return sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html );
	}
}
