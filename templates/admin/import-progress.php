<?php
/**
 * Import: progress of a large file.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     importing: bool,
 *     offset: int,
 *     total: int,
 *     ajax_url: string,
 *     ajax_action: string,
 *     nonce: string,
 *     done_url: string,
 *     start_url: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.
?>
<div
	class="sponman-card sponman-import-run"
	data-sponman-import-run
	data-url="<?php echo esc_url( $data['ajax_url'] ); ?>"
	data-action="<?php echo esc_attr( $data['ajax_action'] ); ?>"
	data-nonce="<?php echo esc_attr( $data['nonce'] ); ?>"
	data-offset="<?php echo esc_attr( (string) $data['offset'] ); ?>"
	data-total="<?php echo esc_attr( (string) $data['total'] ); ?>"
	data-done-url="<?php echo esc_url( $data['done_url'] ); ?>"
	<?php /* translators: 1: processed lines, 2: all lines */ ?>
	data-status="<?php esc_attr_e( '%1$s of %2$s lines', 'sponman' ); ?>"
>
	<h2><?php echo esc_html( $data['importing'] ? __( 'Importing sponsors …', 'sponman' ) : __( 'Checking the file …', 'sponman' ) ); ?></h2>
	<p>
		<?php
		echo esc_html(
			$data['importing']
				? __( 'Please keep this page open until the import is finished.', 'sponman' )
				: __( 'Large files are checked step by step. Nothing is saved yet.', 'sponman' )
		);
		?>
	</p>
	<progress class="sponman-progress" max="<?php echo esc_attr( (string) max( 1, $data['total'] ) ); ?>" value="<?php echo esc_attr( (string) $data['offset'] ); ?>"></progress>
	<p data-sponman-import-status aria-live="polite"></p>
	<div class="notice notice-error inline" data-sponman-import-error hidden>
		<p>
			<?php esc_html_e( 'The server did not answer. Lines that are already processed are kept.', 'sponman' ); ?>
			<button type="button" class="button" data-sponman-import-retry><?php esc_html_e( 'Continue', 'sponman' ); ?></button>
		</p>
	</div>
	<div class="notice notice-error inline" data-sponman-import-expired hidden>
		<p>
			<?php esc_html_e( 'The uploaded file is no longer available. Please upload it again.', 'sponman' ); ?>
			<a class="button" href="<?php echo esc_url( $data['start_url'] ); ?>"><?php esc_html_e( 'Back to Import / Export', 'sponman' ); ?></a>
		</p>
	</div>
	<noscript>
		<p class="notice notice-warning inline"><?php esc_html_e( 'Large files need JavaScript. Please enable it or split the file into parts of at most 500 sponsors.', 'sponman' ); ?></p>
	</noscript>
</div>
