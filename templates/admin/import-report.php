<?php
/**
 * Import step 3 (check) and result.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     done: bool,
 *     report: array{file: string, counts: array{create: int, update: int, skip: int, error: int}, rows: list<array{line: int, name: string, action: string, messages: list<string>}>, hidden: int},
 *     mode: string,
 *     back_url: string,
 *     start_url: string,
 *     sponsors_url: string,
 *     action_field: string,
 *     nonce_import: string,
 *     nonce_cancel: string,
 *     nonce_report: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$report = $data['report'];
$counts = $report['counts'];
$done   = $data['done'];
$usable = $counts['create'] + $counts['update'];

$labels = [
	'create' => $done ? __( 'Added', 'sponman' ) : __( 'Will be added', 'sponman' ),
	'update' => $done ? __( 'Updated', 'sponman' ) : __( 'Will be updated', 'sponman' ),
	'skip'   => $done ? __( 'Left unchanged', 'sponman' ) : __( 'Will be left unchanged', 'sponman' ),
	'error'  => $done ? __( 'Not imported', 'sponman' ) : __( 'Cannot be imported', 'sponman' ),
];

if ( $done ) {
	printf(
		'<div class="notice notice-%1$s"><p>%2$s</p></div>',
		$counts['error'] > 0 ? 'warning' : 'success',
		esc_html__( 'The import is finished.', 'sponman' )
	);
} else {
	echo '<p class="sponman-intro">' . esc_html__( 'Nothing has been saved yet. This is what the import would do:', 'sponman' ) . '</p>';
}
?>
<div class="sponman-cards">
	<?php foreach ( $labels as $sponman_action => $sponman_label ) : ?>
		<div class="sponman-card sponman-card--figure">
			<span class="sponman-card__value"><?php echo esc_html( number_format_i18n( $counts[ $sponman_action ] ) ); ?></span>
			<span class="sponman-card__label"><?php echo esc_html( $sponman_label ); ?></span>
		</div>
	<?php endforeach; ?>
</div>

<?php if ( [] !== $report['rows'] ) : ?>
	<h2><?php esc_html_e( 'Lines with remarks', 'sponman' ); ?></h2>
	<table class="wp-list-table widefat fixed striped sponman-table">
		<thead>
			<tr>
				<th scope="col" class="sponman-col-number"><?php esc_html_e( 'Line', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Sponsor', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Result', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Remarks', 'sponman' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $report['rows'] as $row ) : ?>
				<tr>
					<td class="sponman-col-number"><?php echo esc_html( (string) $row['line'] ); ?></td>
					<td><?php echo esc_html( $row['name'] ); ?></td>
					<td><?php echo esc_html( $labels[ $row['action'] ] ?? '' ); ?></td>
					<td>
						<?php foreach ( $row['messages'] as $message ) : ?>
							<?php echo esc_html( $message ); ?><br>
						<?php endforeach; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<form method="post">
		<?php wp_nonce_field( $data['nonce_report'] ); ?>
		<input type="hidden" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="report">
		<input type="hidden" name="sponman_report" value="<?php echo $done ? 'done' : 'check'; ?>">
		<p><button type="submit" class="button"><?php esc_html_e( 'Download these lines as CSV', 'sponman' ); ?></button></p>
	</form>
	<?php if ( $report['hidden'] > 0 ) : ?>
		<p class="description">
			<?php
			/* translators: %s: number of lines */
			printf( esc_html__( '%s further lines with remarks are not listed.', 'sponman' ), esc_html( number_format_i18n( $report['hidden'] ) ) );
			?>
		</p>
	<?php endif; ?>
<?php endif; ?>

<?php if ( $done ) : ?>
	<p class="submit">
		<a class="button button-primary" href="<?php echo esc_url( $data['sponsors_url'] ); ?>"><?php esc_html_e( 'Go to the sponsors', 'sponman' ); ?></a>
		<a class="button" href="<?php echo esc_url( $data['start_url'] ); ?>"><?php esc_html_e( 'Import another file', 'sponman' ); ?></a>
	</p>
<?php else : ?>
	<form method="post" id="sponman-import-run">
		<?php wp_nonce_field( $data['nonce_import'] ); ?>
		<input type="hidden" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="import">
	</form>
	<form method="post" id="sponman-import-cancel">
		<?php wp_nonce_field( $data['nonce_cancel'] ); ?>
		<input type="hidden" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="cancel">
	</form>
	<p class="submit">
		<?php if ( $usable > 0 ) : ?>
			<button type="submit" class="button button-primary" form="sponman-import-run">
				<?php
				/* translators: %s: number of sponsors */
				printf( esc_html__( 'Import %s sponsors now', 'sponman' ), esc_html( number_format_i18n( $usable ) ) );
				?>
			</button>
		<?php endif; ?>
		<a class="button" href="<?php echo esc_url( $data['back_url'] ); ?>"><?php esc_html_e( 'Back to the columns', 'sponman' ); ?></a>
		<button type="submit" class="button" form="sponman-import-cancel"><?php esc_html_e( 'Cancel', 'sponman' ); ?></button>
	</p>
	<?php if ( $counts['error'] > 0 && $usable > 0 ) : ?>
		<p class="description"><?php esc_html_e( 'Lines that cannot be imported are left out. They can be corrected in the file and imported later.', 'sponman' ); ?></p>
	<?php endif; ?>
<?php endif; ?>
