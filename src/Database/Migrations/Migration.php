<?php
/**
 * Migration contract.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Database\Migrations;

/**
 * One versioned change to the database.
 *
 * Migrations must be safe to run again after a partial failure, and they must
 * never be edited after release: later changes need a new migration.
 */
interface Migration {

	/**
	 * Unique, permanent identifier, e.g. "core_0001_create_sponsors_table".
	 */
	public function id(): string;

	/**
	 * Applies the change.
	 *
	 * @throws \Throwable If the change could not be applied completely.
	 */
	public function up(): void;
}
