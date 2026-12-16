<?php
/**
 * Order of the sponsors on the website, changed by dragging.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     slug: string,
 *     field: string,
 *     nonce: string,
 *     back_url: string,
 *     category_id: int,
 *     categories: array<int, string>,
 *     rows: list<array{id: int, name: string, public: bool, status: string}>,
 *     truncated: bool,
 *     saved: bool
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

if ( $data['saved'] ) {
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Order saved.', 'sponman' ) . '</p></div>';
}

if ( $data['truncated'] ) {
	echo '<div class="notice notice-warning"><p>' . esc_html__( 'There are more than 1,000 sponsors. Their order cannot be changed by dragging; please use the field "Position" in the form of each sponsor.', 'sponman' ) . '</p></div>';
}
?>
<p><a href="<?php echo esc_url( $data['back_url'] ); ?>">&larr; <?php esc_html_e( 'Back to the sponsors', 'sponman' ); ?></a></p>

<div class="sponman-card">
	<h2><?php esc_html_e( 'Order on the website', 'sponman' ); ?></h2>
	<p><?php esc_html_e( 'Drag the sponsors into the order in which displays sorted by position show them, or use the arrow buttons. Archived sponsors are not listed.', 'sponman' ); ?></p>

	<?php if ( [] !== $data['categories'] ) : ?>
		<form method="get" class="sponman-filter">
			<input type="hidden" name="page" value="<?php echo esc_attr( $data['slug'] ); ?>" />
			<input type="hidden" name="action" value="order" />
			<label>
				<span><?php esc_html_e( 'Category', 'sponman' ); ?></span>
				<select name="category">
					<option value="0"><?php esc_html_e( 'All categories', 'sponman' ); ?></option>
					<?php foreach ( $data['categories'] as $item_id => $name ) : ?>
						<option value="<?php echo esc_attr( (string) $item_id ); ?>" <?php selected( $data['category_id'], $item_id ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="submit" class="button"><?php esc_html_e( 'Apply', 'sponman' ); ?></button>
		</form>
		<?php if ( $data['category_id'] > 0 ) : ?>
			<p class="description"><?php esc_html_e( 'Only the sponsors of this category change places; all others keep their position in between.', 'sponman' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( [] === $data['rows'] ) : ?>
		<p><?php esc_html_e( 'No sponsors found.', 'sponman' ); ?></p>
	<?php else : ?>
		<form method="post">
			<?php wp_nonce_field( $data['nonce'] ); ?>
			<ol class="sponman-order" data-sponman-order>
				<?php foreach ( $data['rows'] as $row ) : ?>
					<li class="sponman-order__item" draggable="true">
						<input type="hidden" name="<?php echo esc_attr( $data['field'] ); ?>[]" value="<?php echo esc_attr( (string) $row['id'] ); ?>" />
						<span class="sponman-order__handle dashicons dashicons-menu" aria-hidden="true"></span>
						<span class="sponman-order__name"><?php echo esc_html( $row['name'] ); ?></span>
						<span class="sponman-order__meta">
							<?php echo esc_html( $row['status'] ); ?>
							<?php if ( $row['public'] ) : ?>
								· <?php esc_html_e( 'Published', 'sponman' ); ?>
							<?php endif; ?>
						</span>
						<span class="sponman-order__buttons">
							<?php /* translators: %s: sponsor name. */ ?>
							<button type="button" class="button button-small" data-sponman-move="up" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s up', 'sponman' ), $row['name'] ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
							<?php /* translators: %s: sponsor name. */ ?>
							<button type="button" class="button button-small" data-sponman-move="down" aria-label="<?php echo esc_attr( sprintf( __( 'Move %s down', 'sponman' ), $row['name'] ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
						</span>
					</li>
				<?php endforeach; ?>
			</ol>
			<?php submit_button( __( 'Save order', 'sponman' ) ); ?>
		</form>
	<?php endif; ?>
</div>
