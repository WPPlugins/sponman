<?php
/**
 * Roles and permissions.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     field: string,
 *     reset_field: string,
 *     submit: string,
 *     nonce: string,
 *     action: string,
 *     rows: list<array{name: string, label: string, description: string}>,
 *     columns: list<array{slug: string, name: string, locked: bool, own: bool, users: int, url: string}>,
 *     matrix: array<string, array<string, bool>>,
 *     can_save: bool,
 *     users_url: string,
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
	<?php esc_html_e( 'Decide here which user role may do what in Sponsor Manager. The four Sponsor Manager roles give access to this plugin only, not to posts, pages or users. A role is given to a user in the user profile.', 'sponman' ); ?>
	<?php if ( '' !== $data['users_url'] ) : ?>
		<a href="<?php echo esc_url( $data['users_url'] ); ?>"><?php esc_html_e( 'Open the user list', 'sponman' ); ?></a>
	<?php endif; ?>
</p>

<?php if ( ! $data['can_save'] ) : ?>
	<div class="notice notice-info inline"><p><?php esc_html_e( 'Only users who may change the roles of other users can change these permissions.', 'sponman' ); ?></p></div>
<?php endif; ?>

<form method="post" action="<?php echo esc_url( $data['action'] ); ?>">
	<?php wp_nonce_field( $data['nonce'] ); ?>
	<input type="hidden" name="<?php echo esc_attr( $data['submit'] ); ?>" value="1">

	<div class="sponman-roles">
		<table class="wp-list-table widefat striped sponman-table sponman-roles__table">
			<thead>
				<tr>
					<th scope="col" class="sponman-roles__capability"><?php esc_html_e( 'Permission', 'sponman' ); ?></th>
					<?php foreach ( $data['columns'] as $column ) : ?>
						<th scope="col" class="sponman-roles__role<?php echo $column['own'] ? ' sponman-roles__role--own' : ''; ?>">
							<?php echo esc_html( $column['name'] ); ?>
							<?php
							/* translators: %s: number of users with this role. */
							$users = sprintf( _n( '%s user', '%s users', $column['users'], 'sponman' ), number_format_i18n( $column['users'] ) );
							?>
							<?php if ( '' === $column['url'] ) : ?>
								<?php // Without access to the user list there are no numbers. ?>
							<?php elseif ( $column['users'] > 0 ) : ?>
								<a class="sponman-roles__users" href="<?php echo esc_url( $column['url'] ); ?>"><?php echo esc_html( $users ); ?></a>
							<?php else : ?>
								<span class="sponman-roles__users"><?php echo esc_html( $users ); ?></span>
							<?php endif; ?>
						</th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $data['rows'] as $row ) : ?>
					<tr>
						<th scope="row" class="sponman-roles__capability">
							<strong><?php echo esc_html( $row['label'] ); ?></strong>
							<?php if ( '' !== $row['description'] ) : ?>
								<span class="description"><?php echo esc_html( $row['description'] ); ?></span>
							<?php endif; ?>
						</th>
						<?php foreach ( $data['columns'] as $column ) : ?>
							<td class="sponman-roles__role">
								<input
									type="checkbox"
									name="<?php echo esc_attr( $data['field'] . '[' . $column['slug'] . '][' . $row['name'] . ']' ); ?>"
									value="1"
									aria-label="<?php echo esc_attr( $column['name'] . ': ' . $row['label'] ); ?>"
									<?php checked( $data['matrix'][ $column['slug'] ][ $row['name'] ] ?? false ); ?>
									<?php disabled( $column['locked'] || ! $data['can_save'] ); ?>
								>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<p class="description">
		<?php esc_html_e( 'Administrators always have all permissions. Editing and deleting include viewing the sponsors.', 'sponman' ); ?>
	</p>

	<?php if ( $data['can_save'] ) : ?>
		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save permissions', 'sponman' ); ?></button>
			<button
				type="submit"
				class="button"
				name="<?php echo esc_attr( $data['reset_field'] ); ?>"
				value="1"
				data-sponman-confirm="<?php esc_attr_e( 'Give the four Sponsor Manager roles their default permissions again? Other roles are not changed.', 'sponman' ); ?>"
			><?php esc_html_e( 'Restore defaults of the Sponsor Manager roles', 'sponman' ); ?></button>
		</p>
	<?php endif; ?>
</form>
