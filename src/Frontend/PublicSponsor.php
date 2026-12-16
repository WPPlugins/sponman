<?php
/**
 * Public view of a sponsor.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Frontend;

/**
 * The fields of a sponsor that may appear on the website.
 *
 * This class is the explicit public field list: anything that is not a property here
 * (address, e-mail, phone, internal notes, owner, status) cannot reach public output.
 */
final readonly class PublicSponsor {

	/**
	 * Constructor.
	 *
	 * @param int       $id           Sponsor id.
	 * @param string    $name         Name.
	 * @param string    $website      Website URL, may be empty.
	 * @param int       $logo_id      Attachment id of the logo, 0 if none.
	 * @param string    $description  Public description (HTML as cleaned on save).
	 * @param list<int> $category_ids Ids of the categories the sponsor belongs to.
	 * @param list<int> $project_ids  Ids of its projects and departments whose name is released for the website.
	 */
	public function __construct(
		public int $id,
		public string $name,
		public string $website,
		public int $logo_id,
		public string $description,
		public array $category_ids,
		public array $project_ids = [],
	) {}
}
