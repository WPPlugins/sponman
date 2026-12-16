<?php
/**
 * Migration: project tables.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database\Migrations;

use SponMan\SponsorManager\Database\Schema;

/**
 * Creates projects and departments and their assignment to sponsors.
 */
final class CreateProjectTables implements Migration {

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
		return 'core_0003_create_project_tables';
	}

	/**
	 * {@inheritDoc}
	 */
	public function up(): void {
		// The type column separates projects from departments.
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
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY type_order (type,sort_order)"
		);

		$this->schema->create_table(
			'sponsor_projects',
			'sponsor_id bigint(20) unsigned NOT NULL,
			project_id bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (sponsor_id,project_id),
			KEY project_id (project_id)'
		);
	}
}
