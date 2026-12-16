<?php
/**
 * Privacy tools.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Privacy;

use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Models\Sponsor;
use SponMan\SponsorManager\Sponsors\SponsorOptions;

/**
 * Connects the sponsors to the privacy tools of WordPress (Tools > Export / Erase Personal Data)
 * and suggests a text for the privacy policy.
 *
 * Sponsors are found by their e-mail address. An erasure request empties the contact data and the
 * internal notes; the sponsor itself (name, logo, categories, public display) is kept.
 */
final class PrivacyTools {

	public const GROUP = 'sponman-sponsors';

	/**
	 * Sponsors per request of the WordPress tools.
	 */
	private const BATCH = 50;

	/**
	 * Columns that an erasure request empties.
	 */
	public const ERASED_COLUMNS = [ 'email', 'phone', 'street', 'postal_code', 'city', 'internal_notes' ];

	/**
	 * Constructor.
	 *
	 * @param SponsorRepository $sponsors Sponsor repository.
	 */
	public function __construct( private SponsorRepository $sponsors ) {}

	/**
	 * Registers the hooks.
	 */
	public function register(): void {
		add_filter( 'wp_privacy_personal_data_exporters', [ $this, 'add_exporter' ] );
		add_filter( 'wp_privacy_personal_data_erasers', [ $this, 'add_eraser' ] );
		add_action( 'admin_init', [ $this, 'add_policy_content' ] );
	}

	/**
	 * Hook: wp_privacy_personal_data_exporters.
	 *
	 * @param mixed $exporters Registered exporters.
	 *
	 * @return array<mixed>
	 */
	public function add_exporter( mixed $exporters ): array {
		$exporters = is_array( $exporters ) ? $exporters : [];

		$exporters['sponman'] = [
			'exporter_friendly_name' => __( 'Sponsor Manager', 'sponman' ),
			'callback'               => [ $this, 'export' ],
		];

		return $exporters;
	}

	/**
	 * Hook: wp_privacy_personal_data_erasers.
	 *
	 * @param mixed $erasers Registered erasers.
	 *
	 * @return array<mixed>
	 */
	public function add_eraser( mixed $erasers ): array {
		$erasers = is_array( $erasers ) ? $erasers : [];

		$erasers['sponman'] = [
			'eraser_friendly_name' => __( 'Sponsor Manager', 'sponman' ),
			'callback'             => [ $this, 'erase' ],
		];

		return $erasers;
	}

	/**
	 * Hook: admin_init. Suggests a section for the privacy policy.
	 */
	public function add_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$paragraphs = [
			__( 'This website manages its sponsors with the plugin Sponsor Manager. For each sponsor, the following data can be stored in the database of this website: name, address, phone number, e-mail address, website, logo, description, internal notes and the member of our team who is responsible.', 'sponman' ),
			__( 'Only the data that we publish on purpose is shown on the website: name, logo, description and website of a sponsor. Contact data and internal notes are never shown publicly.', 'sponman' ),
			__( 'The data is stored on this website only. The plugin does not send it to third parties and does not load external scripts, fonts or trackers.', 'sponman' ),
			__( 'Sponsor data is kept for the duration of the sponsorship and as long as legal retention periods require. On request we export the data stored for an e-mail address or remove the contact data.', 'sponman' ),
		];

		wp_add_privacy_policy_content(
			__( 'Sponsor Manager', 'sponman' ),
			wp_kses_post( '<p class="privacy-policy-tutorial">' . __( 'Suggested text. Please adapt it to the way sponsor data is actually used.', 'sponman' ) . '</p><p>' . implode( '</p><p>', $paragraphs ) . '</p>' )
		);
	}

	/**
	 * Exports the data of the sponsors with an e-mail address.
	 *
	 * @param mixed $email E-mail address of the request.
	 * @param mixed $page  Page of the export, starting at 1.
	 *
	 * @return array{data: list<array{group_id: string, group_label: string, group_description: string, item_id: string, data: list<array{name: string, value: string}>}>, done: bool}
	 */
	public function export( mixed $email, mixed $page = 1 ): array {
		$email = $this->email( $email );
		$page  = max( 1, is_numeric( $page ) ? (int) $page : 1 );
		$items = [];
		$found = '' !== $email ? $this->sponsors->by_email( $email, self::BATCH, ( $page - 1 ) * self::BATCH ) : [];

		foreach ( $found as $sponsor ) {
			$data = [];

			foreach ( $this->values( $sponsor ) as $label => $value ) {
				if ( '' !== $value ) {
					$data[] = [
						'name'  => $label,
						'value' => $value,
					];
				}
			}

			$items[] = [
				'group_id'          => self::GROUP,
				'group_label'       => __( 'Sponsors', 'sponman' ),
				'group_description' => __( 'Sponsor records that contain this e-mail address.', 'sponman' ),
				'item_id'           => 'sponman-sponsor-' . $sponsor->id,
				'data'              => $data,
			];
		}

		return [
			'data' => $items,
			'done' => count( $found ) < self::BATCH,
		];
	}

	/**
	 * Empties the contact data of the sponsors with an e-mail address.
	 *
	 * @param mixed $email E-mail address of the request.
	 * @param mixed $page  Page of the run; not needed, because erased sponsors are no longer found.
	 *
	 * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}
	 */
	public function erase( mixed $email, mixed $page = 1 ): array {
		unset( $page );

		$email    = $this->email( $email );
		$removed  = false;
		$retained = false;
		$messages = [];
		$found    = '' !== $email ? $this->sponsors->by_email( $email, self::BATCH, 0 ) : [];
		$empty    = array_fill_keys( self::ERASED_COLUMNS, '' );

		foreach ( $found as $sponsor ) {
			/**
			 * Filters whether the contact data of a sponsor may be erased on a privacy request.
			 *
			 * Return false to keep it, for example because of legal retention periods.
			 *
			 * @param bool    $erase   Whether to erase. Default true.
			 * @param Sponsor $sponsor The sponsor.
			 */
			$erase = false !== apply_filters( 'sponman_privacy_erase_sponsor', true, $sponsor );

			if ( ! $erase || ! $this->sponsors->update( $sponsor->id, $empty ) ) {
				$retained = true;
				/* translators: %s: sponsor name */
				$messages[] = sprintf( __( 'The contact data of the sponsor "%s" was kept.', 'sponman' ), $sponsor->name );
				continue;
			}

			$removed = true;
			/* translators: %s: sponsor name */
			$messages[] = sprintf( __( 'Contact data and internal notes of the sponsor "%s" were removed. The sponsor itself was kept; please check whether more has to be deleted or legal retention periods apply.', 'sponman' ), $sponsor->name );

			/** This action is documented in src/Sponsors/SponsorService.php */
			do_action( 'sponman_sponsor_updated', $sponsor->id );
		}

		return [
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $messages,
			// Sponsors that were kept still carry the address, so a further run would find them again.
			'done'           => $retained || count( $found ) < self::BATCH,
		];
	}

	/**
	 * The exported values of a sponsor with their labels.
	 *
	 * @param Sponsor $sponsor Sponsor.
	 *
	 * @return array<string, string>
	 */
	private function values( Sponsor $sponsor ): array {
		$countries = SponsorOptions::countries();
		$owner     = $sponsor->owner_user_id > 0 ? get_userdata( $sponsor->owner_user_id ) : false;

		return [
			__( 'Name', 'sponman' )           => $sponsor->name,
			__( 'Sponsor number', 'sponman' ) => $sponsor->sponsor_number,
			__( 'E-mail', 'sponman' )         => $sponsor->email,
			__( 'Phone', 'sponman' )          => $sponsor->phone,
			__( 'Street', 'sponman' )         => $sponsor->street,
			__( 'Postal code', 'sponman' )    => $sponsor->postal_code,
			__( 'City', 'sponman' )           => $sponsor->city,
			__( 'Country', 'sponman' )        => $countries[ $sponsor->country ] ?? $sponsor->country,
			__( 'Website', 'sponman' )        => $sponsor->website,
			__( 'Description', 'sponman' )    => wp_strip_all_tags( $sponsor->description ),
			__( 'Internal notes', 'sponman' ) => $sponsor->internal_notes,
			__( 'Responsible', 'sponman' )    => false !== $owner ? $owner->display_name : '',
			__( 'First contact', 'sponman' )  => $sponsor->first_contact_date,
			__( 'Sponsor since', 'sponman' )  => $sponsor->sponsor_since,
			__( 'Created', 'sponman' )        => $sponsor->created_at,
		];
	}

	/**
	 * A clean e-mail address, "" if the value is none.
	 *
	 * @param mixed $email Value from WordPress.
	 */
	private function email( mixed $email ): string {
		$email = is_string( $email ) ? sanitize_email( $email ) : '';

		return is_email( $email ) ? $email : '';
	}
}
