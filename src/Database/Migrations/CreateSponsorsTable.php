<?php
/**
 * Migration: sponsors table.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database\Migrations;

use SponMan\SponsorManager\Database\Schema;

/**
 * Creates the sponsor master data table.
 */
final class CreateSponsorsTable implements Migration {

	/**
	 * Constructor.
	 *
	 * @param Schema $schema Schema helper.
	 */
	public function __construct( private Schema $schema ) {}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return 'core_0001_create_sponsors_table';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		$this->schema->create_table(
			'sponsors',
			"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			sponsor_number varchar(50) DEFAULT NULL,
			name varchar(255) NOT NULL,
			legal_form varchar(100) DEFAULT NULL,
			sponsor_type varchar(20) NOT NULL DEFAULT 'company',
			industry varchar(191) DEFAULT NULL,
			status varchar(20) NOT NULL DEFAULT 'prospect',
			street varchar(255) DEFAULT NULL,
			postal_code varchar(20) DEFAULT NULL,
			city varchar(191) DEFAULT NULL,
			country char(2) DEFAULT NULL,
			phone varchar(50) DEFAULT NULL,
			email varchar(191) DEFAULT NULL,
			website varchar(255) DEFAULT NULL,
			logo_id bigint(20) unsigned DEFAULT NULL,
			description longtext DEFAULT NULL,
			internal_notes longtext DEFAULT NULL,
			owner_user_id bigint(20) unsigned DEFAULT NULL,
			first_contact_date date DEFAULT NULL,
			sponsor_since date DEFAULT NULL,
			sort_order int(11) NOT NULL DEFAULT 0,
			is_public tinyint(1) NOT NULL DEFAULT 0,
			is_sample tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			created_by bigint(20) unsigned DEFAULT NULL,
			updated_at datetime NOT NULL,
			updated_by bigint(20) unsigned DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY name (name(191)),
			KEY sponsor_number (sponsor_number),
			KEY status (status),
			KEY public_order (is_public,sort_order),
			KEY owner_user_id (owner_user_id)"
		);
	}
}
