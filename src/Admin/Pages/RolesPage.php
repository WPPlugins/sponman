<?php
/**
 * Roles and permissions page.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin\Pages;

use SponMan\SponsorManager\Admin\AdminPage;
use SponMan\SponsorManager\Admin\View;
use SponMan\SponsorManager\Security\Capabilities;
use SponMan\SponsorManager\Security\Roles;
use SponMan\SponsorManager\Settings\Settings;

/**
 * Assigns the plugin capabilities to the user roles of the site.
 *
 * The page opens with the settings capability. Saving additionally needs the WordPress
 * capability to change the roles of users (promote_users), so a user who was given the
 * plugin settings cannot hand out further rights on their own.
 */
final class RolesPage implements AdminPage {

	public const SLUG = 'sponman-roles';

	public const FIELD       = 'sponman_roles';
	public const RESET_FIELD = 'sponman_roles_reset';

	/**
	 * Hidden field that marks a submitted form: without any ticked box the browser sends no role field.
	 */
	public const SUBMIT_FIELD = 'sponman_roles_submit';
	public const NONCE        = 'sponman_roles_save';

	/**
	 * WordPress capability needed to save, in addition to the capability of the page.
	 */
	public const CAP_ASSIGN = 'promote_users';

	/**
	 * Constructor.
	 *
	 * @param View         $view         Template renderer.
	 * @param Capabilities $capabilities Capability management.
	 */
	public function __construct( private View $view, private Capabilities $capabilities ) {}

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return self::SLUG;
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Roles & permissions', 'sponman' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function capability(): string {
		return Settings::CAPABILITY;
	}

	/**
	 * {@inheritDoc}
	 */
	public function position(): int {
		return 820;
	}

	/**
	 * {@inheritDoc}
	 */
	public function load(): void {
		if ( ! isset( $_POST[ self::SUBMIT_FIELD ] ) ) {
			return;
		}

		check_admin_referer( self::NONCE );

		if ( ! $this->can_save() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sponman' ), '', [ 'response' => 403 ] );
		}

		if ( isset( $_POST[ self::RESET_FIELD ] ) ) {
			$this->capabilities->reset_roles();
			$this->redirect( 'reset' );
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only the keys are read and compared with the existing roles and capabilities in Capabilities::save_matrix().
		$raw = isset( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : [];

		$this->capabilities->save_matrix( is_array( $raw ) ? $raw : [] );
		$this->redirect( 'saved' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render(): void {
		$labels = Roles::capability_labels();
		$rows   = [];

		foreach ( $this->capabilities->all() as $capability ) {
			$rows[] = [
				'name'        => $capability,
				'label'       => $labels[ $capability ]['label'] ?? $capability,
				'description' => $labels[ $capability ]['description'] ?? '',
			];
		}

		$own       = Roles::slugs();
		$users_url = current_user_can( 'list_users' ) ? admin_url( 'users.php' ) : '';
		// The numbers are part of the user list, so they need its capability.
		$counted = '' !== $users_url ? count_users() : [];
		$counts  = isset( $counted['avail_roles'] ) && is_array( $counted['avail_roles'] ) ? $counted['avail_roles'] : [];
		$names   = wp_roles()->get_names();
		$columns = [];

		// Administrators first, then the plugin roles, then every other role of the site.
		$order = array_unique( array_merge( [ Roles::LOCKED ], $own, array_map( 'strval', array_keys( $names ) ) ) );

		foreach ( $order as $slug ) {
			if ( ! isset( $names[ $slug ] ) ) {
				continue;
			}

			$columns[] = [
				'slug'   => $slug,
				'name'   => translate_user_role( $names[ $slug ] ),
				'locked' => Roles::LOCKED === $slug,
				'own'    => in_array( $slug, $own, true ),
				'users'  => isset( $counts[ $slug ] ) && is_numeric( $counts[ $slug ] ) ? (int) $counts[ $slug ] : 0,
				'url'    => '' !== $users_url ? add_query_arg( [ 'role' => $slug ], $users_url ) : '',
			];
		}

		$this->view->page(
			$this->title(),
			'admin/roles',
			[
				'field'       => self::FIELD,
				'reset_field' => self::RESET_FIELD,
				'submit'      => self::SUBMIT_FIELD,
				'nonce'       => self::NONCE,
				'action'      => $this->url(),
				'rows'        => $rows,
				'columns'     => $columns,
				'matrix'      => $this->capabilities->matrix(),
				'can_save'    => $this->can_save(),
				'users_url'   => $users_url,
				'notice'      => $this->notice(),
			]
		);
	}

	/**
	 * Whether the current user may change the assignment.
	 */
	private function can_save(): bool {
		return current_user_can( $this->capability() ) && current_user_can( self::CAP_ASSIGN );
	}

	/**
	 * URL of this page.
	 *
	 * @param array<string, string> $args Query arguments.
	 */
	private function url( array $args = [] ): string {
		return add_query_arg( [ 'page' => self::SLUG ] + $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Redirects to the page with a notice.
	 *
	 * @param string $notice Notice code.
	 */
	private function redirect( string $notice ): never {
		wp_safe_redirect( $this->url( [ 'sponman_notice' => $notice ] ) );
		exit;
	}

	/**
	 * The notice to show after a redirect.
	 *
	 * @return array{type: string, text: string}|null
	 */
	private function notice(): ?array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects which fixed message is shown.
		$code = isset( $_GET['sponman_notice'] ) ? sanitize_key( wp_unslash( $_GET['sponman_notice'] ) ) : '';

		$notices = [
			'saved' => __( 'Permissions saved.', 'sponman' ),
			'reset' => __( 'The Sponsor Manager roles have their default permissions again.', 'sponman' ),
		];

		return isset( $notices[ $code ] ) ? [
			'type' => 'success',
			'text' => $notices[ $code ],
		] : null;
	}
}
