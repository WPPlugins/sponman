<?php
/**
 * Migration: category tables.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database\Migrations;

use SponMan\SponsorManager\Database\Schema;

/**
 * Creates the sponsor categories and their assignment to sponsors.
 */
final class CreateCategoryTables implements Migration {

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
		return 'core_0002_create_category_tables';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		$this->schema->create_table(
			'categories',
			'id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			slug varchar(191) NOT NULL,
			description text DEFAULT NULL,
			color varchar(7) DEFAULT NULL,
			sort_order int(11) NOT NULL DEFAULT 0,
			display_settings longtext DEFAULT NULL,
			is_sample tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY sort_order (sort_order)'
		);

		$this->schema->create_table(
			'sponsor_categories',
			'sponsor_id bigint(20) unsigned NOT NULL,
			category_id bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (sponsor_id,category_id),
			KEY category_id (category_id)'
		);
	}
}
