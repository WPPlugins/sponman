<?php
/**
 * List of projects and departments.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     rows: list<array{project: \SponMan\SponsorManager\Models\Project, sponsors: int, edit_url: string, delete_url: string}>,
 *     types: array<string, string>,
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
	<?php esc_html_e( 'Projects and departments show what a sponsor supports, for example an event, a team or a building project. Sponsors are assigned in the sponsor form; on the website, sponsors can be shown per project or department.', 'sponman' ); ?>
</p>

<?php if ( [] === $data['rows'] ) : ?>
	<div class="sponman-card sponman-card--empty">
		<span class="dashicons dashicons-networking" aria-hidden="true"></span>
		<h2><?php esc_html_e( 'No projects or departments yet', 'sponman' ); ?></h2>
		<p><?php esc_html_e( 'Typical entries are a summer festival, the youth department or a new sports hall.', 'sponman' ); ?></p>
	</div>
<?php else : ?>
	<table class="wp-list-table widefat fixed striped sponman-table">
		<thead>
			<tr>
				<th scope="col" class="column-primary"><?php esc_html_e( 'Name', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Kind', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Short name', 'sponman' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Description', 'sponman' ); ?></th>
				<th scope="col" class="sponman-col-number"><?php esc_html_e( 'Sponsors', 'sponman' ); ?></th>
				<th scope="col" class="sponman-col-number"><?php esc_html_e( 'Order', 'sponman' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $data['rows'] as $row ) : ?>
				<?php $project = $row['project']; ?>
				<tr>
					<td class="column-primary has-row-actions">
						<strong>
							<?php if ( '' !== $row['edit_url'] ) : ?>
								<a class="row-title" href="<?php echo esc_url( $row['edit_url'] ); ?>"><?php echo esc_html( $project->name ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $project->name ); ?>
							<?php endif; ?>
						</strong>
						<?php if ( $project->is_public ) : ?>
							<span class="post-state">&mdash; <?php esc_html_e( 'Name public', 'sponman' ); ?></span>
						<?php endif; ?>
						<?php if ( ! $project->is_active ) : ?>
							<span class="post-state">&mdash; <?php esc_html_e( 'Inactive', 'sponman' ); ?></span>
						<?php endif; ?>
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
										data-sponman-confirm="<?php esc_attr_e( 'Delete this entry? Its sponsors are kept.', 'sponman' ); ?>"
									><?php esc_html_e( 'Delete', 'sponman' ); ?></a>
								</span>
							<?php endif; ?>
						</div>
					</td>
					<td><?php echo esc_html( $data['types'][ $project->type ] ?? '' ); ?></td>
					<td><code><?php echo esc_html( $project->slug ); ?></code></td>
					<td><?php echo esc_html( $project->description ); ?></td>
					<td class="sponman-col-number"><?php echo esc_html( number_format_i18n( $row['sponsors'] ) ); ?></td>
					<td class="sponman-col-number"><?php echo esc_html( (string) $project->sort_order ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
<?php endif; ?>
