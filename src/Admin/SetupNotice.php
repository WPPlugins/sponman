<?php
/**
 * Setup notice.
 *
 * @package SponMan\SponsorManager
 */

declare( strict_types=1 );

namespace SponMan\SponsorManager\Admin;

use SponMan\SponsorManager\Admin\Pages\DashboardPage;
use SponMan\SponsorManager\Admin\Pages\SetupPage;
use SponMan\SponsorManager\Admin\Pages\SponsorsPage;
use SponMan\SponsorManager\Core\Options;
use SponMan\SponsorManager\Database\Repositories\SponsorRepository;
use SponMan\SponsorManager\Database\Schema;
use SponMan\SponsorManager\Settings\Settings;
use SponMan\SponsorManager\Setup\SampleData;

/**
 * Offers the setup assistant on the plugin's own pages while the plugin is new: the assistant was
 * neither finished nor skipped and there are no sponsors yet. Nobody is redirected. Also reminds
 * of sample data on the dashboard and in the sponsor list.
 */
final class SetupNotice {

	private const CAP_VIEW = 'sponman_view_sponsors';

	/**
	 * Constructor.
	 *
	 * @param Schema            $schema   Schema helper.
	 * @param SponsorRepository $sponsors Sponsor repository.
	 * @param SampleData        $samples  Sample data.
	 */
	public function __construct( private Schema $schema, private SponsorRepository $sponsors, private SampleData $samples ) {}

	/**
	 * Registers the hook.
	 */
	public function register(): void {
		add_action( 'admin_notices', [ $this, 'render' ] );
	}

	/**
	 * Whether the notice is due for the current user on a plugin page.
	 *
	 * @param string $page Slug of the current admin page.
	 */
	public function due( string $page ): bool {
		if ( ! str_starts_with( $page, 'sponman' ) || SetupPage::SLUG === $page || ! current_user_can( Settings::CAPABILITY ) ) {
			return false;
		}

		if ( '' !== get_option( Options::SETUP, '' ) || ! $this->schema->table_exists( 'sponsors' ) ) {
			return false;
		}

		return 0 === array_sum( $this->sponsors->count_by_status() );
	}

	/**
	 * Whether the hint about sample data is due: on the dashboard and the sponsor list, while sample records exist.
	 *
	 * @param string $page Slug of the current admin page.
	 */
	public function samples_due( string $page ): bool {
		if ( ! in_array( $page, [ DashboardPage::SLUG, SponsorsPage::SLUG ], true ) || ! current_user_can( self::CAP_VIEW ) ) {
			return false;
		}

		return $this->samples->count()['sponsors'] > 0;
	}

	/**
	 * Hook: admin_notices.
	 */
	public function render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only tells which page is shown.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( $this->samples_due( $page ) ) {
			$last = add_query_arg(
				[
					'page' => SetupPage::SLUG,
					'step' => SetupPage::STEPS,
				],
				admin_url( 'admin.php' )
			);
			?>
			<div class="notice notice-info">
				<p>
					<?php esc_html_e( 'Sample data from the setup assistant is present. Sample sponsors appear on the website like real sponsors.', 'sponman' ); ?>
					<?php if ( current_user_can( Settings::CAPABILITY ) ) : ?>
						<a href="<?php echo esc_url( $last ); ?>"><?php esc_html_e( 'Remove sample data', 'sponman' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
			<?php
		}
		if ( ! $this->due( $page ) ) {
			return;
		}

		$url = add_query_arg( [ 'page' => SetupPage::SLUG ], admin_url( 'admin.php' ) );
		?>
		<div class="notice notice-info">
			<p><strong><?php esc_html_e( 'Welcome to Sponsor Manager', 'sponman' ); ?></strong></p>
			<p><?php esc_html_e( 'The setup assistant leads through the first steps: organization, categories, the first sponsor and the display on the website. Every step can be skipped.', 'sponman' ); ?></p>
			<form method="post" action="<?php echo esc_url( $url ); ?>">
				<?php wp_nonce_field( SetupPage::NONCE . 'skip' ); ?>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Start setup', 'sponman' ); ?></a>
					<button type="submit" class="button" name="<?php echo esc_attr( SetupPage::ACTION_FIELD ); ?>" value="skip"><?php esc_html_e( 'Skip setup', 'sponman' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}
}
