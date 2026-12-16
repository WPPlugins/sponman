<?php
/**
 * Category list.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     rows: list<array{category: \SponMan\SponsorManager\Models\Category, sponsors: int, edit_url: string, delete_url: string}>,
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
	<?php esc_html_e( 'Categories group your sponsors, for example by sponsoring level. They are used to filter and arrange the sponsors on your website.', 'sponman' ); ?>
</p>

<?php if ( [] === $data['rows'] ) : ?>
	<div class="sponman-card sponman-card--empty">
		<span class="dashicons dashicons-category" aria-hidden="true"></span>
		<h2><?php esc_html_e( 'No categories yet', 'sponman' ); ?></h2>
		<p><?php esc_html_e( 'Typical categories are main sponsor, gold partner, silver partner or media partner.', 'sponman' ); ?></p>
	</div>
<?php else : ?>
	<table class="wp-list-table widefat fixed striped sponman-table">
		<thead>
			<tr>
				<th scope="col" class="column-primary"><?php esc_html_e( 'Name', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Short name', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Description', 'sponman' ); ?></th>
				<th scope="col" class="sponman-col-number"><?php esc_html_e( 'Sponsors', 'sponman' ); ?></th>
				<th scope="col" class="sponman-col-number"><?php esc_html_e( 'Order', 'sponman' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $data['rows'] as $row ) : ?>
				<?php $category = $row['category']; ?>
				<tr>
					<td class="column-primary has-row-actions">
						<span class="sponman-swatch" style="background-color: <?php echo esc_attr( $category->color ); ?>" aria-hidden="true"></span>
						<strong>
							<?php if ( '' !== $row['edit_url'] ) : ?>
								<a class="row-title" href="<?php echo esc_url( $row['edit_url'] ); ?>"><?php echo esc_html( $category->name ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $category->name ); ?>
							<?php endif; ?>
						</strong>
						<div class="row-actions">
							<?php if ( '' !== $row['edit_url'] ) : ?>
								<span class="edit"><a href="<?php echo esc_url( $row['edit_url'] ); ?>"><?php esc_html_e( 'Edit', 'sponman' ); ?></a></span>
							<?php endif; ?>
							<?php if ( '' !== $row['edit_url'] && '' !== $row['delete_url'] ) : ?>
								|
							<?php endif; ?>
							<?php if ( '' !== $row['delete_url'] ) : ?>
								<span class="delete">
									<a
										href="<?php echo esc_url( $row['delete_url'] ); ?>"
										data-sponman-confirm="<?php esc_attr_e( 'Delete this category? The sponsors of this category are kept.', 'sponman' ); ?>"
									><?php esc_html_e( 'Delete', 'sponman' ); ?></a>
								</span>
							<?php endif; ?>
						</div>
					</td>
					<td><code><?php echo esc_html( $category->slug ); ?></code></td>
					<td><?php echo esc_html( $category->description ); ?></td>
					<td class="sponman-col-number"><?php echo esc_html( number_format_i18n( $row['sponsors'] ) ); ?></td>
					<td class="sponman-col-number"><?php echo esc_html( (string) $category->sort_order ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
