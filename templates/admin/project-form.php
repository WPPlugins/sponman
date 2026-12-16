<?php
/**
 * Form for a project or department.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     field: string,
 *     nonce: string,
 *     is_new: bool,
 *     values: array<string, mixed>,
 *     errors: array<string, string>,
 *     list_url: string,
 *     types: array<string, string>
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$field  = $data['field'];
$values = $data['values'];

if ( [] !== $data['errors'] ) {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'The entry was not saved:', 'sponman' ) . '</p><ul class="ul-disc">';
	foreach ( $data['errors'] as $message ) {
		echo '<li>' . esc_html( $message ) . '</li>';
	}
	echo '</ul></div>';
}
?>
<form method="post" class="sponman-form">
	<?php wp_nonce_field( $data['nonce'] ); ?>

	<div class="sponman-card">
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Kind', 'sponman' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Kind', 'sponman' ); ?></legend>
						<?php foreach ( $data['types'] as $value => $label ) : ?>
							<label class="sponman-check">
								<input type="radio" name="<?php echo esc_attr( $field ); ?>[type]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $values['type'], $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-project-name"><?php esc_html_e( 'Name', 'sponman' ); ?> <span class="sponman-required" aria-hidden="true">*</span></label>
				</th>
				<td>
					<input type="text" class="regular-text" id="sponman-project-name" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( (string) $values['name'] ); ?>" maxlength="191" required>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-project-slug"><?php esc_html_e( 'Short name', 'sponman' ); ?></label>
				</th>
				<td>
					<input type="text" class="regular-text code" id="sponman-project-slug" name="<?php echo esc_attr( $field ); ?>[slug]" value="<?php echo esc_attr( (string) $values['slug'] ); ?>" maxlength="191" aria-describedby="sponman-project-slug-help">
					<p class="description" id="sponman-project-slug-help">
						<?php esc_html_e( 'Used in shortcodes, for example project="summer-festival". Lowercase letters, digits and hyphens. If empty, it is created from the name.', 'sponman' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-project-description"><?php esc_html_e( 'Description', 'sponman' ); ?></label>
				</th>
				<td>
					<textarea class="large-text" rows="3" id="sponman-project-description" name="<?php echo esc_attr( $field ); ?>[description]" aria-describedby="sponman-project-description-help"><?php echo esc_textarea( (string) $values['description'] ); ?></textarea>
					<p class="description" id="sponman-project-description-help"><?php esc_html_e( 'Internal note; it is not shown on the website.', 'sponman' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'sponman' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $field ); ?>[is_active]" value="1" <?php checked( ! empty( $values['is_active'] ) ); ?>>
						<?php esc_html_e( 'Active', 'sponman' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Inactive entries are no longer offered for new assignments. Existing assignments and shortcodes keep working.', 'sponman' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Website', 'sponman' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $field ); ?>[is_public]" value="1" <?php checked( ! empty( $values['is_public'] ) ); ?>>
						<?php esc_html_e( 'The name may appear as a heading on the website', 'sponman' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Only needed for displays grouped by project or department. Without it, the name stays internal.', 'sponman' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-project-order"><?php esc_html_e( 'Order', 'sponman' ); ?></label>
				</th>
				<td>
					<input type="number" class="small-text" id="sponman-project-order" name="<?php echo esc_attr( $field ); ?>[sort_order]" value="<?php echo esc_attr( (string) $values['sort_order'] ); ?>" step="1" aria-describedby="sponman-project-order-help">
					<p class="description" id="sponman-project-order-help">
						<?php esc_html_e( 'Entries with a lower number come first.', 'sponman' ); ?>
					</p>
				</td>
			</tr>
		</table>
	</div>

	<p class="submit">
		<button type="submit" class="button button-primary">
			<?php echo esc_html( $data['is_new'] ? __( 'Add project or department', 'sponman' ) : __( 'Save changes', 'sponman' ) ); ?>
		</button>
		<a class="button" href="<?php echo esc_url( $data['list_url'] ); ?>"><?php esc_html_e( 'Cancel', 'sponman' ); ?></a>
	</p>
</form>
