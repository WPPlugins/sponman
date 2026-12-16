<?php
/**
 * User roles of the plugin.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Security;

/**
 * The four roles the plugin adds, their default capabilities and the texts for the
 * page "Roles & permissions".
 *
 * The roles only bundle plugin capabilities (plus "read" for the admin area); they give no
 * access to posts, pages, users or other parts of WordPress.
 */
final class Roles {

	public const MANAGER = 'sponman_manager';
	public const STAFF   = 'sponman_staff';
	public const FINANCE = 'sponman_finance';
	public const READER  = 'sponman_reader';

	/**
	 * The role that always keeps every plugin capability, so nobody can lock the site out.
	 */
	public const LOCKED = 'administrator';

	/**
	 * Capabilities that are useless without the sponsor list and therefore include it.
	 */
	private const NEEDS_LIST = [ 'sponman_edit_sponsors', 'sponman_delete_sponsors' ];

	/**
	 * Slugs of the plugin roles.
	 *
	 * @return list<string>
	 */
	public static function slugs(): array {
		return [ self::MANAGER, self::STAFF, self::FINANCE, self::READER ];
	}

	/**
	 * Names as they are stored with the roles. WordPress stores role names untranslated;
	 * translate_role_name() translates them where they are shown.
	 *
	 * @return array<string, string>
	 */
	public static function names(): array {
		return [
			self::MANAGER => 'Sponsoring manager',
			self::STAFF   => 'Sponsoring staff',
			self::FINANCE => 'Sponsoring finance',
			self::READER  => 'Sponsoring read-only',
		];
	}

	/**
	 * Translated names.
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		return [
			self::MANAGER => __( 'Sponsoring manager', 'sponman' ),
			self::STAFF   => __( 'Sponsoring staff', 'sponman' ),
			self::FINANCE => __( 'Sponsoring finance', 'sponman' ),
			self::READER  => __( 'Sponsoring read-only', 'sponman' ),
		];
	}

	/**
	 * Capabilities each plugin role starts with.
	 *
	 * @return array<string, list<string>>
	 */
	public static function defaults(): array {
		$defaults = [
			self::MANAGER => [
				'sponman_view_dashboard',
				'sponman_view_sponsors',
				'sponman_edit_sponsors',
				'sponman_publish_sponsors',
				'sponman_delete_sponsors',
				'sponman_export_data',
				'sponman_import_data',
			],
			self::STAFF   => [
				'sponman_view_dashboard',
				'sponman_view_sponsors',
				'sponman_edit_sponsors',
			],
			self::FINANCE => [
				'sponman_view_dashboard',
				'sponman_view_sponsors',
				'sponman_export_data',
			],
			self::READER  => [
				'sponman_view_dashboard',
				'sponman_view_sponsors',
			],
		];

		/**
		 * Filters the capabilities the plugin roles start with, so extensions can add their own.
		 *
		 * Applied when a role is created and when a capability is new to the installation;
		 * later changes on the page "Roles & permissions" are kept.
		 *
		 * @param array<string, list<string>> $defaults Capabilities by role slug.
		 */
		$filtered = apply_filters( 'sponman_role_capabilities', $defaults );
		$filtered = is_array( $filtered ) ? $filtered : [];

		$clean = [];
		foreach ( self::slugs() as $slug ) {
			$clean[ $slug ] = [];
			$list           = $filtered[ $slug ] ?? [];

			foreach ( is_array( $list ) ? $list : [] as $capability ) {
				if ( is_string( $capability ) && '' !== $capability ) {
					$clean[ $slug ][] = $capability;
				}
			}
		}

		return $clean;
	}

	/**
	 * Completes a selection with the capabilities it cannot work without and drops unknown ones.
	 *
	 * @param list<string> $granted   Selected capabilities.
	 * @param list<string> $available Capabilities that exist.
	 *
	 * @return list<string>
	 */
	public static function complete( array $granted, array $available ): array {
		if ( [] !== array_intersect( self::NEEDS_LIST, $granted ) ) {
			$granted[] = 'sponman_view_sponsors';
		}

		return array_values( array_intersect( $available, $granted ) );
	}

	/**
	 * Label and explanation of each capability for the page "Roles & permissions".
	 *
	 * @return array<string, array{label: string, description: string}>
	 */
	public static function capability_labels(): array {
		$labels = [
			'sponman_view_dashboard'   => [
				'label'       => __( 'View the dashboard', 'sponman' ),
				'description' => __( 'Figures and charts, the help page and the menu itself.', 'sponman' ),
			],
			'sponman_view_sponsors'    => [
				'label'       => __( 'View sponsors', 'sponman' ),
				'description' => __( 'Sponsor list with contact data and internal notes, categories, projects and departments.', 'sponman' ),
			],
			'sponman_edit_sponsors'    => [
				'label'       => __( 'Edit sponsors', 'sponman' ),
				'description' => __( 'Add, change, archive and sort sponsors, categories, projects and departments.', 'sponman' ),
			],
			'sponman_publish_sponsors' => [
				'label'       => __( 'Publish on the website', 'sponman' ),
				'description' => __( 'Decide which sponsors appear on the website, and manage the displays.', 'sponman' ),
			],
			'sponman_delete_sponsors'  => [
				'label'       => __( 'Delete', 'sponman' ),
				'description' => __( 'Delete archived sponsors, categories, projects and departments for good.', 'sponman' ),
			],
			'sponman_export_data'      => [
				'label'       => __( 'Export data', 'sponman' ),
				'description' => __( 'Download all sponsors with their contact data as a CSV file.', 'sponman' ),
			],
			'sponman_import_data'      => [
				'label'       => __( 'Import data', 'sponman' ),
				'description' => __( 'Create and update sponsors from a CSV file.', 'sponman' ),
			],
			'sponman_manage_settings'  => [
				'label'       => __( 'Manage settings', 'sponman' ),
				'description' => __( 'Settings, setup, system status and database updates.', 'sponman' ),
			],
		];

		/**
		 * Filters label and explanation of the capabilities on the page "Roles & permissions".
		 *
		 * @param array<string, array{label: string, description: string}> $labels Texts by capability.
		 */
		$filtered = apply_filters( 'sponman_capability_labels', $labels );

		$clean = [];
		foreach ( is_array( $filtered ) ? $filtered : [] as $capability => $texts ) {
			if ( is_string( $capability ) && is_array( $texts ) && isset( $texts['label'] ) && is_string( $texts['label'] ) ) {
				$clean[ $capability ] = [
					'label'       => $texts['label'],
					'description' => isset( $texts['description'] ) && is_string( $texts['description'] ) ? $texts['description'] : '',
				];
			}
		}

		return $clean;
	}

	/**
	 * Filter: gettext_with_context_default. WordPress translates role names with its own
	 * translations, which do not know the plugin roles.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 * @param string $context     Context.
	 */
	public static function translate_role_name( string $translation, string $text, string $context ): string {
		if ( 'User role' !== $context ) {
			return $translation;
		}

		$slug = array_search( $text, self::names(), true );

		return is_string( $slug ) ? self::labels()[ $slug ] : $translation;
	}

	/**
	 * Removes the plugin roles. Users who had one keep their account, without a role.
	 */
	public static function remove(): void {
		foreach ( self::slugs() as $slug ) {
			remove_role( $slug );
		}
	}
}
