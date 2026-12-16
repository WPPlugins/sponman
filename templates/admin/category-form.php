<?php
/**
 * Category form.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     field: string,
 *     nonce: string,
 *     is_new: bool,
 *     values: array<string, mixed>,
 *     errors: array<string, string>,
 *     list_url: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$field  = $data['field'];
$values = $data['values'];

if ( [] !== $data['errors'] ) {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'The category was not saved:', 'sponman' ) . '</p><ul class="ul-disc">';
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
				<th scope="row">
					<label for="sponman-category-name"><?php esc_html_e( 'Name', 'sponman' ); ?> <span class="sponman-required" aria-hidden="true">*</span></label>
				</th>
				<td>
					<input type="text" class="regular-text" id="sponman-category-name" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( (string) $values['name'] ); ?>" maxlength="191" required>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-category-slug"><?php esc_html_e( 'Short name', 'sponman' ); ?></label>
				</th>
				<td>
					<input type="text" class="regular-text code" id="sponman-category-slug" name="<?php echo esc_attr( $field ); ?>[slug]" value="<?php echo esc_attr( (string) $values['slug'] ); ?>" maxlength="191" aria-describedby="sponman-category-slug-help">
					<p class="description" id="sponman-category-slug-help">
						<?php esc_html_e( 'Used in shortcodes, for example category="gold". Lowercase letters, digits and hyphens. If empty, it is created from the name.', 'sponman' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-category-description"><?php esc_html_e( 'Description', 'sponman' ); ?></label>
				</th>
				<td>
					<textarea class="large-text" rows="3" id="sponman-category-description" name="<?php echo esc_attr( $field ); ?>[description]"><?php echo esc_textarea( (string) $values['description'] ); ?></textarea>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-category-color"><?php esc_html_e( 'Color', 'sponman' ); ?></label>
				</th>
				<td>
					<input type="color" id="sponman-category-color" name="<?php echo esc_attr( $field ); ?>[color]" value="<?php echo esc_attr( (string) $values['color'] ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-category-order"><?php esc_html_e( 'Order', 'sponman' ); ?></label>
				</th>
				<td>
					<input type="number" class="small-text" id="sponman-category-order" name="<?php echo esc_attr( $field ); ?>[sort_order]" value="<?php echo esc_attr( (string) $values['sort_order'] ); ?>" step="1" aria-describedby="sponman-category-order-help">
					<p class="description" id="sponman-category-order-help">
						<?php esc_html_e( 'Categories with a lower number come first.', 'sponman' ); ?>
					</p>
				</td>
			</tr>
		</table>
	</div>

	<p class="submit">
		<button type="submit" class="button button-primary">
			<?php echo esc_html( $data['is_new'] ? __( 'Add category', 'sponman' ) : __( 'Save changes', 'sponman' ) ); ?>
		</button>
		<a class="button" href="<?php echo esc_url( $data['list_url'] ); ?>"><?php esc_html_e( 'Cancel', 'sponman' ); ?></a>
	</p>
</form>
