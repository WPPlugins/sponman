<?php
/**
 * System status.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     action: string,
 *     update: string,
 *     error: array{migration: string, message: string, time: int}|null,
 *     pending: list<string>,
 *     groups: array<string, array<string, string>>,
 *     report: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$failed_at = null !== $data['error'] ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $data['error']['time'] ) : false;

$messages = [
	'done'   => [ 'success', __( 'The database is up to date.', 'sponman' ) ],
	'locked' => [ 'warning', __( 'Another database update is running right now. Please try again in a few minutes.', 'sponman' ) ],
	'failed' => [ 'error', __( 'The database update failed. Details are shown below.', 'sponman' ) ],
];

if ( isset( $messages[ $data['update'] ] ) ) {
	printf(
		'<div class="notice notice-%1$s"><p>%2$s</p></div>',
		esc_attr( $messages[ $data['update'] ][0] ),
		esc_html( $messages[ $data['update'] ][1] )
	);
}
?>

<?php if ( [] !== $data['pending'] || null !== $data['error'] ) : ?>
	<div class="sponman-card sponman-card--danger">
		<h2><?php esc_html_e( 'Database update required', 'sponman' ); ?></h2>

		<?php if ( null !== $data['error'] ) : ?>
			<p>
				<?php
				printf(
					/* translators: %s: date and time of the failed attempt. */
					esc_html__( 'The last attempt on %s failed:', 'sponman' ),
					esc_html( false !== $failed_at ? $failed_at : '–' )
				);
				?>
			</p>
			<p><code><?php echo esc_html( $data['error']['migration'] . ': ' . $data['error']['message'] ); ?></code></p>
		<?php endif; ?>

		<?php if ( [] !== $data['pending'] ) : ?>
			<p><?php esc_html_e( 'Pending database updates:', 'sponman' ); ?></p>
			<ul class="ul-disc">
				<?php foreach ( $data['pending'] as $migration_id ) : ?>
					<li><code><?php echo esc_html( $migration_id ); ?></code></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( $data['action'] ); ?>
			<p>
				<button type="submit" class="button button-primary" name="<?php echo esc_attr( $data['action'] ); ?>" value="1">
					<?php esc_html_e( 'Run database update now', 'sponman' ); ?>
				</button>
			</p>
		</form>
	</div>
<?php endif; ?>

<?php foreach ( $data['groups'] as $heading => $rows ) : ?>
	<div class="sponman-card">
		<h2><?php echo esc_html( $heading ); ?></h2>
		<table class="sponman-status-table">
			<tbody>
				<?php foreach ( $rows as $label => $value ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td><?php echo esc_html( $value ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endforeach; ?>

<div class="sponman-card">
	<h2><label for="sponman-report"><?php esc_html_e( 'Diagnostic report', 'sponman' ); ?></label></h2>
	<p class="description"><?php esc_html_e( 'Copy this text into a support request. It contains versions, technical settings and the number of records, but no sponsor data, no contact data and no keys.', 'sponman' ); ?></p>
	<textarea class="large-text code sponman-report" id="sponman-report" rows="12" readonly><?php echo esc_textarea( $data['report'] ); ?></textarea>
	<p>
		<button type="button" class="button" data-sponman-copy="sponman-report" data-copied="<?php esc_attr_e( 'Copied', 'sponman' ); ?>"><?php esc_html_e( 'Copy report', 'sponman' ); ?></button>
	</p>
</div>
