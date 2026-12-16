<?php
/**
 * Sponsor model.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Models;

/**
 * A sponsor with its master data. Empty database values are empty strings or 0.
 */
final readonly class Sponsor {

	/**
	 * Constructor.
	 *
	 * @param int    $id                 Sponsor id.
	 * @param string $sponsor_number     Individual reference number.
	 * @param string $name               Company or sponsor name.
	 * @param string $legal_form         Legal form.
	 * @param string $sponsor_type       One of SponsorType.
	 * @param string $industry           Industry.
	 * @param string $status             One of SponsorStatus.
	 * @param string $street             Street and number.
	 * @param string $postal_code        Postal code.
	 * @param string $city               City.
	 * @param string $country            ISO 3166-1 alpha-2 code.
	 * @param string $phone              Phone number.
	 * @param string $email              General e-mail address.
	 * @param string $website            Website URL.
	 * @param int    $logo_id            Attachment id of the logo, 0 if none.
	 * @param string $description        Public description.
	 * @param string $internal_notes     Internal notes, never public.
	 * @param int    $owner_user_id      Responsible WordPress user, 0 if none.
	 * @param string $first_contact_date Date of first contact (Y-m-d).
	 * @param string $sponsor_since      Start of the cooperation (Y-m-d).
	 * @param int    $sort_order         Position in public displays.
	 * @param bool   $is_public          Whether the sponsor is published.
	 * @param string $created_at         Creation time (UTC).
	 * @param string $updated_at         Last change (UTC).
	 */
	public function __construct(
		public int $id,
		public string $sponsor_number,
		public string $name,
		public string $legal_form,
		public string $sponsor_type,
		public string $industry,
		public string $status,
		public string $street,
		public string $postal_code,
		public string $city,
		public string $country,
		public string $phone,
		public string $email,
		public string $website,
		public int $logo_id,
		public string $description,
		public string $internal_notes,
		public int $owner_user_id,
		public string $first_contact_date,
		public string $sponsor_since,
		public int $sort_order,
		public bool $is_public,
		public string $created_at,
		public string $updated_at,
	) {}

	/**
	 * Creates a sponsor from a database row.
	 *
	 * @param array<string, mixed> $row Database row.
	 */
	public static function from_row( array $row ): self {
		$text = static fn( string $key ): string => (string) ( $row[ $key ] ?? '' );

		return new self(
			(int) $row['id'],
			$text( 'sponsor_number' ),
			$text( 'name' ),
			$text( 'legal_form' ),
			$text( 'sponsor_type' ),
			$text( 'industry' ),
			$text( 'status' ),
			$text( 'street' ),
			$text( 'postal_code' ),
			$text( 'city' ),
			$text( 'country' ),
			$text( 'phone' ),
			$text( 'email' ),
			$text( 'website' ),
			(int) ( $row['logo_id'] ?? 0 ),
			$text( 'description' ),
			$text( 'internal_notes' ),
			(int) ( $row['owner_user_id'] ?? 0 ),
			$text( 'first_contact_date' ),
			$text( 'sponsor_since' ),
			(int) ( $row['sort_order'] ?? 0 ),
			1 === (int) ( $row['is_public'] ?? 0 ),
			$text( 'created_at' ),
			$text( 'updated_at' ),
		);
	}
}
