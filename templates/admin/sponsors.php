<?php
/**
 * Sponsor list.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     table: \SponMan\SponsorManager\Admin\Tables\SponsorsTable,
 *     slug: string,
 *     filters: array{status: string, search: string, category_id: int, project_id: int, orderby: string, order: string, page: int},
 *     notice: array{type: string, text: string}|null,
 *     order_url: string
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

$data['table']->views();
?>
<?php if ( '' !== $data['order_url'] ) : ?>
	<p class="sponman-list-tools"><a class="button" href="<?php echo esc_url( $data['order_url'] ); ?>"><?php esc_html_e( 'Change order', 'sponman' ); ?></a></p>
<?php endif; ?>
<form method="get" class="sponman-list-form">
	<input type="hidden" name="page" value="<?php echo esc_attr( $data['slug'] ); ?>">
	<?php if ( '' !== $data['filters']['status'] ) : ?>
		<input type="hidden" name="status" value="<?php echo esc_attr( $data['filters']['status'] ); ?>">
	<?php endif; ?>
	<?php
	$data['table']->search_box( __( 'Search sponsors', 'sponman' ), 'sponman-sponsor' );
	$data['table']->display();
	?>
</form>
