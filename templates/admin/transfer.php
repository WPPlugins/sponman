<?php
/**
 * Import / export start page.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     can_import: bool,
 *     can_export: bool,
 *     filters: array{statuses: array<string, string>, categories: array<int, string>, projects: array<int, string>},
 *     notice: array{type: string, text: string}|null,
 *     action_field: string,
 *     file_field: string,
 *     nonce_export: string,
 *     nonce_upload: string,
 *     max_rows: int,
 *     max_size: string|false,
 *     fields: array<string, string>
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

if ( null !== $data['notice'] ) {
	printf(
		'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
		esc_attr( $data['notice']['type'] ),
		esc_html( $data['notice']['text'] )
	);
}
?>
<?php if ( $data['can_export'] ) : ?>
<div class="sponman-card">
	<h2><?php esc_html_e( 'Export sponsors', 'sponman' ); ?></h2>
	<p><?php esc_html_e( 'Downloads the sponsors as a CSV file for spreadsheet programs. Without a filter, all sponsors are exported, including archived ones.', 'sponman' ); ?></p>
	<p class="description"><?php esc_html_e( 'The file contains internal data such as notes and contact details. Store and share it with care.', 'sponman' ); ?></p>
	<form method="post">
		<?php wp_nonce_field( $data['nonce_export'] ); ?>
		<input type="hidden" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="export">
		<p>
			<label for="sponman-delimiter"><?php esc_html_e( 'Separator', 'sponman' ); ?></label>
			<select name="sponman_delimiter" id="sponman-delimiter">
				<option value="semicolon"><?php esc_html_e( 'Semicolon (usual for German spreadsheet programs)', 'sponman' ); ?></option>
				<option value="comma"><?php esc_html_e( 'Comma', 'sponman' ); ?></option>
			</select>
		</p>
		<p>
			<label for="sponman-export-status"><?php esc_html_e( 'Status', 'sponman' ); ?></label>
			<select name="sponman_status" id="sponman-export-status">
				<option value=""><?php esc_html_e( 'All statuses', 'sponman' ); ?></option>
				<?php foreach ( $data['filters']['statuses'] as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php if ( [] !== $data['filters']['categories'] ) : ?>
			<p>
				<label for="sponman-export-category"><?php esc_html_e( 'Category', 'sponman' ); ?></label>
				<select name="sponman_category" id="sponman-export-category">
					<option value="0"><?php esc_html_e( 'All categories', 'sponman' ); ?></option>
					<?php foreach ( $data['filters']['categories'] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $value ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endif; ?>
		<?php if ( [] !== $data['filters']['projects'] ) : ?>
			<p>
				<label for="sponman-export-project"><?php esc_html_e( 'Project or department', 'sponman' ); ?></label>
				<select name="sponman_project" id="sponman-export-project">
					<option value="0"><?php esc_html_e( 'All projects and departments', 'sponman' ); ?></option>
					<?php foreach ( $data['filters']['projects'] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( (string) $value ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
		<?php endif; ?>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Download CSV file', 'sponman' ); ?></button></p>
	</form>
</div>
<?php endif; ?>

<?php if ( $data['can_import'] ) : ?>
	<div class="sponman-card">
		<h2><?php esc_html_e( 'Import sponsors', 'sponman' ); ?></h2>
		<p><?php esc_html_e( 'Reads sponsors from a CSV file, for example from an existing spreadsheet. Nothing is saved until the file has been checked in the last step.', 'sponman' ); ?></p>
		<p class="description"><?php esc_html_e( 'Large files are processed step by step with a progress bar.', 'sponman' ); ?></p>
		<ol>
			<li><?php esc_html_e( 'Upload the file. The first line must contain the column headings.', 'sponman' ); ?></li>
			<li><?php esc_html_e( 'Choose which column fills which field.', 'sponman' ); ?></li>
			<li><?php esc_html_e( 'Check the result and start the import.', 'sponman' ); ?></li>
		</ol>
		<form method="post" enctype="multipart/form-data">
			<?php wp_nonce_field( $data['nonce_upload'] ); ?>
			<input type="hidden" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="upload">
			<p>
				<label for="sponman-file" class="screen-reader-text"><?php esc_html_e( 'CSV file', 'sponman' ); ?></label>
				<input type="file" id="sponman-file" name="<?php echo esc_attr( $data['file_field'] ); ?>" accept=".csv,.txt,text/csv" required>
			</p>
			<p class="description">
				<?php
				printf(
					/* translators: 1: number of sponsors, 2: file size such as "2 MB" */
					esc_html__( 'At most %1$s sponsors and %2$s per file. Several categories or projects in one cell are separated by a vertical bar (|). Logos cannot be imported.', 'sponman' ),
					esc_html( number_format_i18n( $data['max_rows'] ) ),
					esc_html( (string) $data['max_size'] )
				);
				?>
			</p>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Upload and continue', 'sponman' ); ?></button></p>
		</form>
		<details>
			<summary><?php esc_html_e( 'Fields that can be imported', 'sponman' ); ?></summary>
			<p><?php echo esc_html( implode( ', ', $data['fields'] ) ); ?></p>
			<p class="description"><?php esc_html_e( 'Tip: export first to get a file with all column headings.', 'sponman' ); ?></p>
		</details>
	</div>
<?php endif; ?>
