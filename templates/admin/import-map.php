<?php
/**
 * Import step 2: assign columns.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     file: string,
 *     header: list<string>,
 *     samples: list<list<string>>,
 *     rows: int,
 *     mapping: array<int, string>,
 *     mode: string,
 *     can_create: bool,
 *     create_missing: bool,
 *     fields: array<string, string>,
 *     notice: array{type: string, text: string}|null,
 *     action_field: string,
 *     nonce_plan: string,
 *     nonce_cancel: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

if ( null !== $data['notice'] ) {
	printf(
		'<div class="notice notice-%1$s"><p>%2$s</p></div>',
		esc_attr( $data['notice']['type'] ),
		esc_html( $data['notice']['text'] )
	);
}
?>
<p class="sponman-intro">
	<?php
	printf(
		/* translators: 1: file name, 2: number of sponsors */
		esc_html__( 'File %1$s with %2$s sponsors. Choose for each column of the file which field it fills. Columns that fit were assigned automatically.', 'sponman' ),
		'<strong>' . esc_html( $data['file'] ) . '</strong>',
		esc_html( number_format_i18n( $data['rows'] ) )
	);
	?>
</p>

<form method="post" class="sponman-form" id="sponman-import-plan">
	<?php wp_nonce_field( $data['nonce_plan'] ); ?>
	<input type="hidden" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="plan">

	<table class="wp-list-table widefat fixed striped sponman-table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Column in the file', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Examples from the file', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Field', 'sponman' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $data['header'] as $index => $heading ) : ?>
				<?php
				$sponman_samples = [];
				foreach ( $data['samples'] as $sample ) {
					if ( '' !== ( $sample[ $index ] ?? '' ) ) {
						$sponman_samples[] = mb_strimwidth( $sample[ $index ], 0, 60, '…' );
					}
				}
				?>
				<tr>
					<td><label for="sponman-map-<?php echo esc_attr( (string) $index ); ?>"><strong><?php echo esc_html( '' !== $heading ? $heading : '—' ); ?></strong></label></td>
					<td><?php echo esc_html( implode( ' · ', $sponman_samples ) ); ?></td>
					<td>
						<select name="sponman_mapping[<?php echo esc_attr( (string) $index ); ?>]" id="sponman-map-<?php echo esc_attr( (string) $index ); ?>">
							<option value=""><?php esc_html_e( '— Do not import —', 'sponman' ); ?></option>
							<?php foreach ( $data['fields'] as $field => $label ) : ?>
								<option value="<?php echo esc_attr( $field ); ?>" <?php selected( $data['mapping'][ $index ] ?? '', $field ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<div class="sponman-card">
		<h2><?php esc_html_e( 'Sponsors that already exist', 'sponman' ); ?></h2>
		<p class="description"><?php esc_html_e( 'A sponsor counts as existing if its sponsor number matches, or its name if the file has no sponsor number.', 'sponman' ); ?></p>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Sponsors that already exist', 'sponman' ); ?></legend>
			<label class="sponman-check">
				<input type="radio" name="sponman_mode" value="skip" <?php checked( 'update' !== $data['mode'] ); ?>>
				<?php esc_html_e( 'Leave unchanged and only add new sponsors', 'sponman' ); ?>
			</label>
			<label class="sponman-check">
				<input type="radio" name="sponman_mode" value="update" <?php checked( 'update', $data['mode'] ); ?>>
				<?php esc_html_e( 'Update with the values from the file (empty cells keep the current value)', 'sponman' ); ?>
			</label>
		</fieldset>
	</div>

	<?php if ( $data['can_create'] ) : ?>
		<div class="sponman-card">
			<h2><?php esc_html_e( 'Categories and projects that do not exist', 'sponman' ); ?></h2>
			<label class="sponman-check">
				<input type="checkbox" name="sponman_create_missing" value="1" <?php checked( $data['create_missing'] ); ?>>
				<?php esc_html_e( 'Create categories and projects from the file that do not exist yet', 'sponman' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Without this, unknown names are reported and left out. New entries are created as projects, not departments; their names are not released for the website.', 'sponman' ); ?></p>
		</div>
	<?php endif; ?>
</form>

<form method="post" id="sponman-import-cancel">
	<?php wp_nonce_field( $data['nonce_cancel'] ); ?>
	<input type="hidden" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="cancel">
</form>

<p class="submit">
	<button type="submit" class="button button-primary" form="sponman-import-plan"><?php esc_html_e( 'Check file', 'sponman' ); ?></button>
	<button type="submit" class="button" form="sponman-import-cancel"><?php esc_html_e( 'Cancel', 'sponman' ); ?></button>
</p>
