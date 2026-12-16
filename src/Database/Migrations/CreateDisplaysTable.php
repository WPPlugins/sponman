<?php
/**
 * Migration: displays table.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database\Migrations;

use SponMan\SponsorManager\Database\Schema;

/**
 * Creates the saved display configurations for the public sponsor output.
 */
final class CreateDisplaysTable implements Migration {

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
		return 'core_0004_create_displays_table';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		$this->schema->create_table(
			'displays',
			"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			slug varchar(191) NOT NULL,
			layout varchar(30) NOT NULL DEFAULT 'grid',
			settings longtext DEFAULT NULL,
			is_sample tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			created_by bigint(20) unsigned DEFAULT NULL,
			updated_at datetime NOT NULL,
			updated_by bigint(20) unsigned DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug)"
		);
	}
}
