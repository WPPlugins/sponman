<?php
/**
 * List of saved displays.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     rows: list<array{id: int, name: string, duplicate_url: string, shortcode: string, layout: string, columns: int, edit_url: string, delete_url: string}>,
 *     notice: array{type: string, text: string}|null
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
<p class="sponman-intro">
	<?php esc_html_e( 'A display stores how sponsors are shown on the website: layout, selection and design. Insert its shortcode into a page; later changes here apply everywhere it is used.', 'sponman' ); ?>
</p>

<?php if ( [] === $data['rows'] ) : ?>
	<div class="sponman-card sponman-card--empty">
		<span class="dashicons dashicons-images-alt2" aria-hidden="true"></span>
		<h2><?php esc_html_e( 'No displays yet', 'sponman' ); ?></h2>
		<p><?php esc_html_e( 'Sponsors can also be shown without a saved display, using the shortcodes listed on the dashboard.', 'sponman' ); ?></p>
	</div>
<?php else : ?>
	<table class="wp-list-table widefat fixed striped sponman-table">
		<thead>
			<tr>
				<th scope="col" class="column-primary"><?php esc_html_e( 'Name', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Shortcode', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Layout', 'sponman' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $data['rows'] as $row ) : ?>
				<tr>
					<td class="column-primary has-row-actions">
						<strong><a class="row-title" href="<?php echo esc_url( $row['edit_url'] ); ?>"><?php echo esc_html( $row['name'] ); ?></a></strong>
						<div class="row-actions">
							<span class="edit"><a href="<?php echo esc_url( $row['edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'sponman' ); ?></a></span>
							|
							<span class="duplicate"><a href="<?php echo esc_url( $row['duplicate_url'] ); ?>"><?php esc_html_e( 'Duplicate', 'sponman' ); ?></a></span>
							|
							<span class="delete">
								<a
									href="<?php echo esc_url( $row['delete_url'] ); ?>"
									data-sponman-confirm="<?php esc_attr_e( 'Delete this display? Pages that use its shortcode will no longer show sponsors there.', 'sponman' ); ?>"
								><?php esc_html_e( 'Delete', 'sponman' ); ?></a>
							</span>
						</div>
					</td>
					<td>
						<code id="<?php echo esc_attr( 'sponman-shortcode-' . $row['id'] ); ?>"><?php echo esc_html( $row['shortcode'] ); ?></code>
						<button type="button" class="button button-small sponman-copy" data-sponman-copy="<?php echo esc_attr( 'sponman-shortcode-' . $row['id'] ); ?>" data-copied="<?php esc_attr_e( 'Copied', 'sponman' ); ?>"><?php esc_html_e( 'Copy', 'sponman' ); ?></button>
					</td>
					<td>
						<?php
						if ( 'list' === $row['layout'] ) {
							esc_html_e( 'Sponsor list', 'sponman' );
						} else {
							/* translators: %s: number of columns. */
							echo esc_html( sprintf( __( 'Logo grid, columns: %s', 'sponman' ), number_format_i18n( $row['columns'] ) ) );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
