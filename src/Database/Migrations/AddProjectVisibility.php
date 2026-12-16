<?php
/**
 * Migration: projects and departments can be released for the website.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database\Migrations;

use SponMan\SponsorManager\Database\Schema;

/**
 * Adds the column that allows the name of a project or department as a public heading.
 */
final class AddProjectVisibility implements Migration {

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
		return 'core_0005_add_project_visibility';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		// The full definition: dbDelta() adds the new column is_public and leaves the rest as it is.
		$this->schema->create_table(
			'projects',
			"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			type varchar(20) NOT NULL DEFAULT 'project',
			name varchar(191) NOT NULL,
			slug varchar(191) NOT NULL,
			description text DEFAULT NULL,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			sort_order int(11) NOT NULL DEFAULT 0,
			is_sample tinyint(1) NOT NULL DEFAULT 0,
			is_public tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY type_order (type,sort_order)"
		);
	}
}
