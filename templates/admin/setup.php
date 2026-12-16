<?php
/**
 * Setup assistant.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     step: int,
 *     steps: array<int, string>,
 *     state: string,
 *     notice: array{0: string, 1: string}|null,
 *     form_url: string,
 *     previous_url: string,
 *     next_url: string,
 *     step_urls: array<int, string>,
 *     step_field: string,
 *     action_field: string,
 *     field: string,
 *     nonce: string,
 *     nonce_skip: string,
 *     nonce_samples: string,
 *     values: array<string, mixed>,
 *     site_name: string,
 *     organization_types: array<string, string>,
 *     currencies: list<string>,
 *     categories: array<int, string>,
 *     suggested: array<string, array{name: string, exists: bool}>,
 *     can_edit: bool,
 *     can_publish: bool,
 *     can_pages: bool,
 *     samples: array{sponsors: int, categories: int, projects: int, displays: int, logos: int},
 *     page_url: string,
 *     links: array<string, string>
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$step    = $data['step'];
$field   = $data['field'];
$values  = $data['values'];
$logo_id = (int) $values['organization_logo_id'];
$last    = count( $data['steps'] );
$samples = array_sum( $data['samples'] );
?>
<?php if ( null !== $data['notice'] ) : ?>
	<div class="notice notice-<?php echo esc_attr( $data['notice'][0] ); ?> inline"><p><?php echo esc_html( $data['notice'][1] ); ?></p></div>
<?php endif; ?>

<ol class="sponman-steps">
	<?php foreach ( $data['steps'] as $number => $label ) : ?>
		<li class="<?php echo esc_attr( $number === $step ? 'is-current' : ( $number < $step ? 'is-done' : '' ) ); ?>" <?php echo $number === $step ? 'aria-current="step"' : ''; ?>>
			<a href="<?php echo esc_url( $data['step_urls'][ $number ] ); ?>"><?php echo esc_html( $label ); ?></a>
		</li>
	<?php endforeach; ?>
</ol>

<form method="post" action="<?php echo esc_url( $data['form_url'] ); ?>" class="sponman-form sponman-setup">
	<?php wp_nonce_field( $data['nonce'] ); ?>
	<input type="hidden" name="<?php echo esc_attr( $data['step_field'] ); ?>" value="<?php echo esc_attr( (string) $step ); ?>">

	<div class="sponman-card">
		<?php /* translators: 1: number of the step, 2: number of steps, 3: title of the step */ ?>
		<h2><?php echo esc_html( sprintf( __( 'Step %1$d of %2$d: %3$s', 'sponman' ), $step, $last, $data['steps'][ $step ] ) ); ?></h2>

		<?php if ( 1 === $step ) : ?>
			<p><?php esc_html_e( 'This assistant leads through the basic setup in a few minutes: your organization, the sponsor categories, a first sponsor and the display on the website.', 'sponman' ); ?></p>
			<p><?php esc_html_e( 'Every step can be skipped and everything can be changed later in the menu. Nothing is published on the website without your choice.', 'sponman' ); ?></p>
			<?php if ( 'done' === $data['state'] ) : ?>
				<p class="description"><?php esc_html_e( 'The setup was already finished. Running it again keeps all existing data.', 'sponman' ); ?></p>
			<?php endif; ?>

		<?php elseif ( 2 === $step ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sponman-setup-name"><?php esc_html_e( 'Name of the organization', 'sponman' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="sponman-setup-name" name="<?php echo esc_attr( $field ); ?>[organization_name]" value="<?php echo esc_attr( (string) $values['organization_name'] ); ?>" placeholder="<?php echo esc_attr( $data['site_name'] ); ?>" maxlength="191">
						<p class="description"><?php esc_html_e( 'Used in reports and e-mails. If empty, the site title is used.', 'sponman' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sponman-setup-type"><?php esc_html_e( 'Type of organization', 'sponman' ); ?></label></th>
					<td>
						<select id="sponman-setup-type" name="<?php echo esc_attr( $field ); ?>[organization_type]">
							<?php foreach ( $data['organization_types'] as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $values['organization_type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			</table>

		<?php elseif ( 3 === $step ) : ?>
			<p><?php esc_html_e( 'Logo and contact data of the organization appear on the website only where the shortcode [sponsor_manager_contact] is used.', 'sponman' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Logo of the organization', 'sponman' ); ?></th>
					<td>
						<div class="sponman-logo" data-sponman-logo data-title="<?php esc_attr_e( 'Select logo', 'sponman' ); ?>" data-button="<?php esc_attr_e( 'Use as logo', 'sponman' ); ?>">
							<input type="hidden" name="<?php echo esc_attr( $field ); ?>[organization_logo_id]" value="<?php echo esc_attr( (string) $logo_id ); ?>" data-sponman-logo-input>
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
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sponman-setup-email"><?php esc_html_e( 'E-mail', 'sponman' ); ?></label></th>
					<td><input type="email" class="regular-text" id="sponman-setup-email" name="<?php echo esc_attr( $field ); ?>[organization_email]" value="<?php echo esc_attr( (string) $values['organization_email'] ); ?>" maxlength="191"></td>
				</tr>
				<tr>
					<th scope="row"><label for="sponman-setup-phone"><?php esc_html_e( 'Phone', 'sponman' ); ?></label></th>
					<td><input type="text" class="regular-text" id="sponman-setup-phone" name="<?php echo esc_attr( $field ); ?>[organization_phone]" value="<?php echo esc_attr( (string) $values['organization_phone'] ); ?>" maxlength="50"></td>
				</tr>
				<tr>
					<th scope="row"><label for="sponman-setup-website"><?php esc_html_e( 'Website', 'sponman' ); ?></label></th>
					<td><input type="url" class="regular-text" id="sponman-setup-website" name="<?php echo esc_attr( $field ); ?>[organization_website]" value="<?php echo esc_attr( (string) $values['organization_website'] ); ?>" maxlength="255" placeholder="https://"></td>
				</tr>
			</table>

		<?php elseif ( 4 === $step ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="sponman-setup-currency"><?php esc_html_e( 'Main currency', 'sponman' ); ?></label></th>
					<td>
						<select id="sponman-setup-currency" name="<?php echo esc_attr( $field ); ?>[currency]">
							<?php foreach ( $data['currencies'] as $currency ) : ?>
								<option value="<?php echo esc_attr( $currency ); ?>" <?php selected( $values['currency'], $currency ); ?>><?php echo esc_html( $currency ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'All amounts are recorded in this currency.', 'sponman' ); ?></p>
					</td>
				</tr>
			</table>
			<p class="description"><?php esc_html_e( 'By default, deactivating or deleting the plugin keeps all data. This can be changed in the settings.', 'sponman' ); ?></p>

		<?php elseif ( 5 === $step ) : ?>
			<p><?php esc_html_e( 'Categories group the sponsors, for example by the size of their support. On the website they can be used as headings and filters.', 'sponman' ); ?></p>
			<?php if ( [] !== $data['categories'] ) : ?>
				<p><strong><?php esc_html_e( 'Existing categories:', 'sponman' ); ?></strong> <?php echo esc_html( implode( ', ', $data['categories'] ) ); ?></p>
			<?php endif; ?>
			<?php if ( $data['can_edit'] ) : ?>
				<fieldset>
					<legend><?php esc_html_e( 'Create these categories:', 'sponman' ); ?></legend>
					<?php foreach ( $data['suggested'] as $key => $category ) : ?>
						<label class="sponman-setup__choice">
							<input type="checkbox" name="<?php echo esc_attr( $field ); ?>[categories][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( ! $category['exists'] && [] === $data['categories'] ); ?> <?php disabled( $category['exists'] ); ?>>
							<?php echo esc_html( $category['name'] ); ?>
							<?php if ( $category['exists'] ) : ?>
								<span class="description"><?php esc_html_e( '(exists)', 'sponman' ); ?></span>
							<?php endif; ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description"><?php esc_html_e( 'Names, colours and order can be changed under Categories, and further categories added.', 'sponman' ); ?></p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Your user account may not create categories or sponsors. This step is skipped.', 'sponman' ); ?></p>
			<?php endif; ?>

		<?php elseif ( 6 === $step ) : ?>
			<?php if ( $data['can_edit'] ) : ?>
				<p><?php esc_html_e( 'Enter a first sponsor, or leave the name empty to skip this. Further details and the logo are added in the sponsor form; an existing list can be imported as a CSV file.', 'sponman' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sponman-setup-sponsor"><?php esc_html_e( 'Name', 'sponman' ); ?></label></th>
						<td><input type="text" class="regular-text" id="sponman-setup-sponsor" name="<?php echo esc_attr( $field ); ?>[sponsor_name]" maxlength="191"></td>
					</tr>
					<tr>
						<th scope="row"><label for="sponman-setup-sponsor-website"><?php esc_html_e( 'Website', 'sponman' ); ?></label></th>
						<td><input type="url" class="regular-text" id="sponman-setup-sponsor-website" name="<?php echo esc_attr( $field ); ?>[sponsor_website]" maxlength="255" placeholder="https://"></td>
					</tr>
					<?php if ( [] !== $data['categories'] ) : ?>
						<tr>
							<th scope="row"><label for="sponman-setup-sponsor-category"><?php esc_html_e( 'Category', 'sponman' ); ?></label></th>
							<td>
								<select id="sponman-setup-sponsor-category" name="<?php echo esc_attr( $field ); ?>[sponsor_category]">
									<option value="0"><?php esc_html_e( 'No category', 'sponman' ); ?></option>
									<?php foreach ( $data['categories'] as $category_id => $name ) : ?>
										<option value="<?php echo esc_attr( (string) $category_id ); ?>"><?php echo esc_html( $name ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					<?php endif; ?>
					<?php if ( $data['can_publish'] ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Website display', 'sponman' ); ?></th>
							<td><label><input type="checkbox" name="<?php echo esc_attr( $field ); ?>[sponsor_public]" value="1"> <?php esc_html_e( 'Show on the website', 'sponman' ); ?></label></td>
						</tr>
					<?php endif; ?>
				</table>

				<h3><?php esc_html_e( 'Sample data', 'sponman' ); ?></h3>
				<?php if ( $samples > 0 ) : ?>
					<p class="description"><?php esc_html_e( 'Sample data is already present. It can be removed in the last step.', 'sponman' ); ?></p>
				<?php else : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $field ); ?>[samples]" value="1"> <?php esc_html_e( 'Create sample data: three sponsors with logos, two categories, a project and a display', 'sponman' ); ?></label>
					<p class="description"><?php esc_html_e( 'They are clearly named as samples and appear on the website like real sponsors, so the display can be tried out. They can be removed again with one click in the last step, without touching your own data.', 'sponman' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Your user account may not create categories or sponsors. This step is skipped.', 'sponman' ); ?></p>
			<?php endif; ?>

		<?php elseif ( 7 === $step ) : ?>
			<p><?php esc_html_e( 'Sponsors with the option "Show on the website" appear wherever the shortcode [sponsor_manager] or the block "Sponsors" is inserted. Under Displays, designs can be saved and reused.', 'sponman' ); ?></p>
			<?php if ( $data['can_pages'] ) : ?>
				<label><input type="checkbox" name="<?php echo esc_attr( $field ); ?>[create_page]" value="1"> <?php esc_html_e( 'Create a draft page "Our sponsors" with the logo grid', 'sponman' ); ?></label>
				<p class="description"><?php esc_html_e( 'The page is saved as a draft and is only visible to visitors after it was published.', 'sponman' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sponman-setup-columns"><?php esc_html_e( 'Columns', 'sponman' ); ?></label></th>
						<td><input type="number" class="small-text" id="sponman-setup-columns" name="<?php echo esc_attr( $field ); ?>[columns]" value="4" min="1" max="8"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Names', 'sponman' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $field ); ?>[names]" value="1"> <?php esc_html_e( 'Show the name below each logo', 'sponman' ); ?></label></td>
					</tr>
				</table>
			<?php endif; ?>

		<?php else : ?>
			<p><?php esc_html_e( 'The basic setup is complete. These pages are the next stops:', 'sponman' ); ?></p>
			<ul class="ul-disc">
				<?php foreach ( $data['links'] as $label => $url ) : ?>
					<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
				<?php if ( '' !== $data['page_url'] ) : ?>
					<li><a href="<?php echo esc_url( $data['page_url'] ); ?>"><?php esc_html_e( 'Edit the new page "Our sponsors"', 'sponman' ); ?></a></li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
	</div>

	<p class="sponman-setup__buttons">
		<?php if ( '' !== $data['previous_url'] ) : ?>
			<a class="button" href="<?php echo esc_url( $data['previous_url'] ); ?>"><?php esc_html_e( 'Back', 'sponman' ); ?></a>
		<?php endif; ?>
		<?php if ( 1 === $step ) : ?>
			<a class="button button-primary" href="<?php echo esc_url( $data['next_url'] ); ?>"><?php esc_html_e( 'Start', 'sponman' ); ?></a>
		<?php else : ?>
			<button type="submit" class="button button-primary" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="save">
				<?php echo esc_html( $step === $last ? __( 'Finish setup', 'sponman' ) : __( 'Save and continue', 'sponman' ) ); ?>
			</button>
		<?php endif; ?>
		<?php if ( $step > 1 && '' !== $data['next_url'] ) : ?>
			<a class="button-link" href="<?php echo esc_url( $data['next_url'] ); ?>"><?php esc_html_e( 'Skip this step', 'sponman' ); ?></a>
		<?php endif; ?>
	</p>
</form>

<?php if ( $step === $last && $samples > 0 && $data['can_edit'] ) : ?>
	<form method="post" action="<?php echo esc_url( $data['form_url'] ); ?>" class="sponman-card">
		<?php wp_nonce_field( $data['nonce_samples'] ); ?>
		<h2><?php esc_html_e( 'Sample data', 'sponman' ); ?></h2>
		<?php /* translators: 1: number of sample sponsors, 2: categories, 3: projects, 4: displays, 5: logos */ ?>
		<p><?php echo esc_html( sprintf( __( 'Sample sponsors: %1$d, sample categories: %2$d, sample projects: %3$d, sample displays: %4$d, sample logos: %5$d. Removing them deletes only these records and logos, including changes made to them. Your own data is kept.', 'sponman' ), $data['samples']['sponsors'], $data['samples']['categories'], $data['samples']['projects'], $data['samples']['displays'], $data['samples']['logos'] ) ); ?></p>
		<button type="submit" class="button button-link-delete" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="samples"><?php esc_html_e( 'Remove sample data', 'sponman' ); ?></button>
	</form>
<?php endif; ?>

<?php if ( '' === $data['state'] && $step < $last ) : ?>
	<form method="post" action="<?php echo esc_url( $data['form_url'] ); ?>">
		<?php wp_nonce_field( $data['nonce_skip'] ); ?>
		<button type="submit" class="button-link" name="<?php echo esc_attr( $data['action_field'] ); ?>" value="skip"><?php esc_html_e( 'Skip the whole setup', 'sponman' ); ?></button>
	</form>
<?php endif; ?>
