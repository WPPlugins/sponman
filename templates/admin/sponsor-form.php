<?php
/**
 * Sponsor form.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     field: string,
 *     nonce: string,
 *     id: int,
 *     is_new: bool,
 *     values: array<string, mixed>,
 *     errors: array<string, string>,
 *     statuses: array<string, string>,
 *     types: array<string, string>,
 *     countries: array<string, string>,
 *     categories: list<\SponMan\SponsorManager\Models\Category>,
 *     can_publish: bool,
 *     list_url: string,
 *     categories_url: string,
 *     projects: list<\SponMan\SponsorManager\Models\Project>,
 *     projects_url: string,
 *     saved: bool
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$field   = $data['field'];
$values  = $data['values'];
$logo_id = (int) $values['logo_id'];

/**
 * Outputs a table row with a single-line input.
 *
 * @param string               $field  Form field prefix.
 * @param array<string, mixed> $values Form values.
 * @param string               $key    Field name.
 * @param string               $label  Translated label.
 * @param array<string, mixed> $args   Optional: type, class, maxlength, required, help, autocomplete.
 */
$text_row = static function ( string $field, array $values, string $key, string $label, array $args = [] ): void {
	$id   = 'sponman-sponsor-' . str_replace( '_', '-', $key );
	$help = isset( $args['help'] ) ? (string) $args['help'] : '';
	?>
	<tr>
		<th scope="row">
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( ! empty( $args['required'] ) ) : ?>
					<span class="sponman-required" aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
		</th>
		<td>
			<input
				type="<?php echo esc_attr( (string) ( $args['type'] ?? 'text' ) ); ?>"
				class="<?php echo esc_attr( (string) ( $args['class'] ?? 'regular-text' ) ); ?>"
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $field . '[' . $key . ']' ); ?>"
				value="<?php echo esc_attr( (string) $values[ $key ] ); ?>"
				<?php if ( isset( $args['maxlength'] ) ) : ?>
					maxlength="<?php echo esc_attr( (string) $args['maxlength'] ); ?>"
				<?php endif; ?>
				<?php if ( isset( $args['autocomplete'] ) ) : ?>
					autocomplete="<?php echo esc_attr( (string) $args['autocomplete'] ); ?>"
				<?php endif; ?>
				<?php if ( '' !== $help ) : ?>
					aria-describedby="<?php echo esc_attr( $id . '-help' ); ?>"
				<?php endif; ?>
				<?php echo ! empty( $args['required'] ) ? 'required' : ''; ?>
			>
			<?php if ( '' !== $help ) : ?>
				<p class="description" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
};

/**
 * Outputs a table row with a select.
 *
 * @param string                $field   Form field prefix.
 * @param array<string, mixed>  $values  Form values.
 * @param string                $key     Field name.
 * @param string                $label   Translated label.
 * @param array<string, string> $choices Value => label.
 * @param string                $none    Label of an empty first option, "" for none.
 */
$select_row = static function ( string $field, array $values, string $key, string $label, array $choices, string $none = '' ): void {
	$id = 'sponman-sponsor-' . str_replace( '_', '-', $key );
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $field . '[' . $key . ']' ); ?>">
				<?php if ( '' !== $none ) : ?>
					<option value=""><?php echo esc_html( $none ); ?></option>
				<?php endif; ?>
				<?php foreach ( $choices as $value => $choice_label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) $values[ $key ], $value ); ?>><?php echo esc_html( $choice_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<?php
};

if ( $data['saved'] && [] === $data['errors'] ) {
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Sponsor saved.', 'sponman' ) . '</p></div>';
}

if ( [] !== $data['errors'] ) {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'The sponsor was not saved:', 'sponman' ) . '</p><ul class="ul-disc">';
	foreach ( $data['errors'] as $message ) {
		echo '<li>' . esc_html( $message ) . '</li>';
	}
	echo '</ul></div>';
}
?>
<form method="post" class="sponman-form sponman-columns">
	<?php wp_nonce_field( $data['nonce'] ); ?>

	<div class="sponman-columns__main">
		<div class="sponman-card">
			<h2><?php esc_html_e( 'Sponsor', 'sponman' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$text_row(
					$field,
					$values,
					'name',
					__( 'Name', 'sponman' ),
					[
						'maxlength' => 255,
						'required'  => true,
						'help'      => __( 'Company name or name of the sponsor.', 'sponman' ),
					]
				);
				$select_row( $field, $values, 'sponsor_type', __( 'Type', 'sponman' ), $data['types'] );
				$text_row( $field, $values, 'legal_form', __( 'Legal form', 'sponman' ), [ 'maxlength' => 100 ] );
				$text_row( $field, $values, 'industry', __( 'Industry', 'sponman' ), [ 'maxlength' => 191 ] );
				$text_row(
					$field,
					$values,
					'sponsor_number',
					__( 'Sponsor number', 'sponman' ),
					[
						'maxlength' => 50,
						'help'      => __( 'Your own reference number, optional. Each number can be used only once.', 'sponman' ),
					]
				);
				?>
			</table>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Address and contact', 'sponman' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$text_row( $field, $values, 'street', __( 'Street and number', 'sponman' ), [ 'maxlength' => 255 ] );
				$text_row(
					$field,
					$values,
					'postal_code',
					__( 'Postal code', 'sponman' ),
					[
						'maxlength' => 20,
						'class'     => 'small-text sponman-postal-code',
					]
				);
				$text_row( $field, $values, 'city', __( 'City', 'sponman' ), [ 'maxlength' => 191 ] );
				$select_row( $field, $values, 'country', __( 'Country', 'sponman' ), $data['countries'], __( '— Not specified —', 'sponman' ) );
				$text_row(
					$field,
					$values,
					'phone',
					__( 'Phone', 'sponman' ),
					[
						'type'      => 'tel',
						'maxlength' => 50,
					]
				);
				$text_row(
					$field,
					$values,
					'email',
					__( 'E-mail', 'sponman' ),
					[
						'type'      => 'email',
						'maxlength' => 191,
						'help'      => __( 'General contact address. Not shown on the website.', 'sponman' ),
					]
				);
				$text_row(
					$field,
					$values,
					'website',
					__( 'Website', 'sponman' ),
					[
						'type'      => 'text',
						'maxlength' => 255,
						'help'      => __( 'The logo on your website links to this address.', 'sponman' ),
					]
				);
				?>
			</table>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Public description', 'sponman' ); ?></h2>
			<label class="screen-reader-text" for="sponman-sponsor-description"><?php esc_html_e( 'Public description', 'sponman' ); ?></label>
			<textarea class="large-text" rows="5" id="sponman-sponsor-description" name="<?php echo esc_attr( $field ); ?>[description]" aria-describedby="sponman-sponsor-description-help"><?php echo esc_textarea( (string) $values['description'] ); ?></textarea>
			<p class="description" id="sponman-sponsor-description-help"><?php esc_html_e( 'This text can be shown on your website together with the logo.', 'sponman' ); ?></p>
		</div>

		<div class="sponman-card sponman-card--internal">
			<h2><?php esc_html_e( 'Internal', 'sponman' ); ?></h2>
			<p class="description"><?php esc_html_e( 'These details are never shown on the website.', 'sponman' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sponman-sponsor-owner"><?php esc_html_e( 'Responsible person', 'sponman' ); ?></label></th>
					<td>
						<?php
						wp_dropdown_users(
							[
								'name'              => $field . '[owner_user_id]',
								'id'                => 'sponman-sponsor-owner',
								'selected'          => (int) $values['owner_user_id'],
								'show_option_none'  => __( '— Nobody —', 'sponman' ),
								'option_none_value' => '0',
								'capability'        => [ 'sponman_view_sponsors' ],
							]
						);
						?>
					</td>
				</tr>
				<?php
				$text_row(
					$field,
					$values,
					'first_contact_date',
					__( 'First contact', 'sponman' ),
					[
						'type'  => 'date',
						'class' => '',
					]
				);
				$text_row(
					$field,
					$values,
					'sponsor_since',
					__( 'Sponsor since', 'sponman' ),
					[
						'type'  => 'date',
						'class' => '',
					]
				);
				?>
				<tr>
					<th scope="row"><label for="sponman-sponsor-notes"><?php esc_html_e( 'Internal notes', 'sponman' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="4" id="sponman-sponsor-notes" name="<?php echo esc_attr( $field ); ?>[internal_notes]"><?php echo esc_textarea( (string) $values['internal_notes'] ); ?></textarea>
					</td>
				</tr>
			</table>
		</div>
	</div>

	<div class="sponman-columns__side">
		<div class="sponman-card">
			<h2><?php esc_html_e( 'Status', 'sponman' ); ?></h2>
			<p>
				<label class="screen-reader-text" for="sponman-sponsor-status"><?php esc_html_e( 'Status', 'sponman' ); ?></label>
				<select id="sponman-sponsor-status" name="<?php echo esc_attr( $field ); ?>[status]" class="widefat">
					<?php foreach ( $data['statuses'] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( (string) $values['status'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="sponman-sponsor-public">
					<input type="checkbox" id="sponman-sponsor-public" name="<?php echo esc_attr( $field ); ?>[is_public]" value="1" <?php checked( true === $values['is_public'] ); ?> <?php disabled( ! $data['can_publish'] ); ?>>
					<?php esc_html_e( 'Show on the website', 'sponman' ); ?>
				</label>
			</p>
			<p class="description">
				<?php
				echo esc_html(
					$data['can_publish']
						? __( 'Only published sponsors appear in the public sponsor displays. Archived sponsors are never shown.', 'sponman' )
						: __( 'You are not allowed to change the publication.', 'sponman' )
				);
				?>
			</p>
			<p class="sponman-actions">
				<button type="submit" class="button button-primary button-large">
					<?php echo esc_html( $data['is_new'] ? __( 'Add sponsor', 'sponman' ) : __( 'Save changes', 'sponman' ) ); ?>
				</button>
				<a class="button button-large" href="<?php echo esc_url( $data['list_url'] ); ?>"><?php esc_html_e( 'Back to list', 'sponman' ); ?></a>
			</p>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Logo', 'sponman' ); ?></h2>
			<div
				class="sponman-logo"
				data-sponman-logo
				data-title="<?php esc_attr_e( 'Select logo', 'sponman' ); ?>"
				data-button="<?php esc_attr_e( 'Use as logo', 'sponman' ); ?>"
			>
				<input type="hidden" name="<?php echo esc_attr( $field ); ?>[logo_id]" value="<?php echo esc_attr( (string) $logo_id ); ?>" data-sponman-logo-input>
				<div class="sponman-logo__preview" data-sponman-logo-preview>
					<?php
					if ( $logo_id > 0 ) {
						echo wp_get_attachment_image( $logo_id, 'medium', false, [ 'alt' => '' ] );
					}
					?>
				</div>
				<p>
					<button type="button" class="button" data-sponman-logo-select><?php esc_html_e( 'Select logo', 'sponman' ); ?></button>
					<button type="button" class="button-link button-link-delete" data-sponman-logo-remove <?php echo $logo_id > 0 ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove logo', 'sponman' ); ?></button>
				</p>
			</div>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Categories', 'sponman' ); ?></h2>
			<?php if ( [] === $data['categories'] ) : ?>
				<p class="description">
					<?php esc_html_e( 'There are no categories yet.', 'sponman' ); ?>
					<a href="<?php echo esc_url( $data['categories_url'] ); ?>"><?php esc_html_e( 'Manage categories', 'sponman' ); ?></a>
				</p>
			<?php else : ?>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Categories', 'sponman' ); ?></legend>
					<ul class="sponman-checklist">
						<?php foreach ( $data['categories'] as $category ) : ?>
							<li>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $field ); ?>[categories][]" value="<?php echo esc_attr( (string) $category->id ); ?>" <?php checked( in_array( $category->id, (array) $values['categories'], true ) ); ?>>
									<span class="sponman-swatch" style="background-color: <?php echo esc_attr( $category->color ); ?>" aria-hidden="true"></span>
									<?php echo esc_html( $category->name ); ?>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
				</fieldset>
			<?php endif; ?>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Projects & departments', 'sponman' ); ?></h2>
			<?php
			$sponman_assigned = array_map( 'intval', (array) $values['projects'] );
			// Inactive entries are only listed while the sponsor is still assigned to them.
			$sponman_projects = array_values(
				array_filter(
					$data['projects'],
					static fn( $project ): bool => $project->is_active || in_array( $project->id, $sponman_assigned, true )
				)
			);
			?>
			<?php if ( [] === $sponman_projects ) : ?>
				<p class="description">
					<?php esc_html_e( 'There are no projects or departments yet.', 'sponman' ); ?>
					<a href="<?php echo esc_url( $data['projects_url'] ); ?>"><?php esc_html_e( 'Manage projects and departments', 'sponman' ); ?></a>
				</p>
			<?php else : ?>
				<fieldset>
					<legend class="screen-reader-text"><?php esc_html_e( 'Projects & departments', 'sponman' ); ?></legend>
					<ul class="sponman-checklist">
						<?php foreach ( $sponman_projects as $project ) : ?>
							<li>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $field ); ?>[projects][]" value="<?php echo esc_attr( (string) $project->id ); ?>" <?php checked( in_array( $project->id, $sponman_assigned, true ) ); ?>>
									<?php echo esc_html( $project->name ); ?>
									<?php if ( ! $project->is_active ) : ?>
										<span class="description">(<?php esc_html_e( 'Inactive', 'sponman' ); ?>)</span>
									<?php endif; ?>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
				</fieldset>
			<?php endif; ?>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Position', 'sponman' ); ?></h2>
			<label class="screen-reader-text" for="sponman-sponsor-order"><?php esc_html_e( 'Position', 'sponman' ); ?></label>
			<input type="number" class="small-text" id="sponman-sponsor-order" name="<?php echo esc_attr( $field ); ?>[sort_order]" value="<?php echo esc_attr( (string) $values['sort_order'] ); ?>" step="1" aria-describedby="sponman-sponsor-order-help">
			<p class="description" id="sponman-sponsor-order-help"><?php esc_html_e( 'Sponsors with a lower number come first in public displays.', 'sponman' ); ?></p>
		</div>
	</div>
</form>
<?php
if ( $data['id'] > 0 ) {
	/**
	 * Fires below the form of an existing sponsor, outside of the form element.
	 *
	 * Extensions show their own cards here, for example the contacts of the sponsor. They
	 * check the capabilities of the current user themselves and escape what they output.
	 *
	 * @param int $sponsor_id Sponsor id.
	 */
	do_action( 'sponman_sponsor_form_after', $data['id'] );
}
