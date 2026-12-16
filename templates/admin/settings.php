<?php
/**
 * Settings form.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     group: string,
 *     option: string,
 *     delete_key: string,
 *     values: array<string, mixed>,
 *     organization_types: array<string, string>,
 *     currencies: list<string>,
 *     site_name: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$option = $data['option'];
$values = $data['values'];

settings_errors();
?>
<form method="post" action="options.php" class="sponman-form">
	<?php settings_fields( $data['group'] ); ?>

	<div class="sponman-card">
		<h2><?php esc_html_e( 'Organization', 'sponman' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="sponman-organization-name"><?php esc_html_e( 'Name of the organization', 'sponman' ); ?></label>
				</th>
				<td>
					<input
						type="text"
						class="regular-text"
						id="sponman-organization-name"
						name="<?php echo esc_attr( $option ); ?>[organization_name]"
						value="<?php echo esc_attr( (string) $values['organization_name'] ); ?>"
						placeholder="<?php echo esc_attr( $data['site_name'] ); ?>"
						maxlength="191"
						aria-describedby="sponman-organization-name-help"
					>
					<p class="description" id="sponman-organization-name-help">
						<?php esc_html_e( 'Used in reports and e-mails. If empty, the site title is used.', 'sponman' ); ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="sponman-organization-type"><?php esc_html_e( 'Type of organization', 'sponman' ); ?></label>
				</th>
				<td>
					<select id="sponman-organization-type" name="<?php echo esc_attr( $option ); ?>[organization_type]">
						<?php foreach ( $data['organization_types'] as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $values['organization_type'], $key ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Logo of the organization', 'sponman' ); ?></th>
				<td>
					<?php $logo_id = (int) $values['organization_logo_id']; ?>
					<div
						class="sponman-logo"
						data-sponman-logo
						data-title="<?php esc_attr_e( 'Select logo', 'sponman' ); ?>"
						data-button="<?php esc_attr_e( 'Use as logo', 'sponman' ); ?>"
					>
						<input type="hidden" name="<?php echo esc_attr( $option ); ?>[organization_logo_id]" value="<?php echo esc_attr( (string) $logo_id ); ?>" data-sponman-logo-input>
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
				<th scope="row"><label for="sponman-organization-email"><?php esc_html_e( 'E-mail', 'sponman' ); ?></label></th>
				<td><input type="email" class="regular-text" id="sponman-organization-email" name="<?php echo esc_attr( $option ); ?>[organization_email]" value="<?php echo esc_attr( (string) $values['organization_email'] ); ?>" maxlength="191"></td>
			</tr>
			<tr>
				<th scope="row"><label for="sponman-organization-phone"><?php esc_html_e( 'Phone', 'sponman' ); ?></label></th>
				<td><input type="text" class="regular-text" id="sponman-organization-phone" name="<?php echo esc_attr( $option ); ?>[organization_phone]" value="<?php echo esc_attr( (string) $values['organization_phone'] ); ?>" maxlength="50"></td>
			</tr>
			<tr>
				<th scope="row"><label for="sponman-organization-website"><?php esc_html_e( 'Website', 'sponman' ); ?></label></th>
				<td>
					<input type="url" class="regular-text" id="sponman-organization-website" name="<?php echo esc_attr( $option ); ?>[organization_website]" value="<?php echo esc_attr( (string) $values['organization_website'] ); ?>" maxlength="255" placeholder="https://">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="sponman-organization-address"><?php esc_html_e( 'Address', 'sponman' ); ?></label></th>
				<td>
					<textarea class="regular-text" id="sponman-organization-address" name="<?php echo esc_attr( $option ); ?>[organization_address]" rows="3" maxlength="500"><?php echo esc_textarea( (string) $values['organization_address'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Logo and contact data of the organization appear on the website only where the block "Sponsor contact" or the shortcode [sponsor_manager_contact] is used.', 'sponman' ); ?></p>
				</td>
			</tr>
		</table>
	</div>

	<div class="sponman-card">
		<h2><?php esc_html_e( 'Contact box on the website', 'sponman' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="sponman-contact-button-page"><?php esc_html_e( 'Page of the button', 'sponman' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_pages(
						[
							'name'              => esc_attr( $option . '[contact_button_page]' ),
							'id'                => 'sponman-contact-button-page',
							'selected'          => (int) $values['contact_button_page'],
							'show_option_none'  => esc_html__( '— No page —', 'sponman' ),
							'option_none_value' => '0',
							'post_status'       => [ 'publish', 'draft', 'private' ],
						]
					);
					?>
					<p class="description"><?php esc_html_e( 'The button of the contact box leads to this page, for example the contact page. The link stays correct when the page gets a new address. A page that is not published gives no button.', 'sponman' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="sponman-contact-button-target"><?php esc_html_e( 'Or another target', 'sponman' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="sponman-contact-button-target" name="<?php echo esc_attr( $option ); ?>[contact_button_target]" value="<?php echo esc_attr( (string) $values['contact_button_target'] ); ?>" maxlength="255" aria-describedby="sponman-contact-button-target-help">
					<p class="description" id="sponman-contact-button-target-help"><?php esc_html_e( 'Used when no page is chosen: an address, for example of another website, or an e-mail address. Without page and target there is no button.', 'sponman' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="sponman-contact-button-label"><?php esc_html_e( 'Text of the button', 'sponman' ); ?></label></th>
				<td>
					<input type="text" class="regular-text" id="sponman-contact-button-label" name="<?php echo esc_attr( $option ); ?>[contact_button_label]" value="<?php echo esc_attr( (string) $values['contact_button_label'] ); ?>" maxlength="100" placeholder="<?php esc_attr_e( 'Become a sponsor', 'sponman' ); ?>">
				</td>
			</tr>
		</table>
	</div>

	<div class="sponman-card">
		<h2><?php esc_html_e( 'General', 'sponman' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="sponman-currency"><?php esc_html_e( 'Main currency', 'sponman' ); ?></label>
				</th>
				<td>
					<select id="sponman-currency" name="<?php echo esc_attr( $option ); ?>[currency]" aria-describedby="sponman-currency-help">
						<?php foreach ( $data['currencies'] as $currency ) : ?>
							<option value="<?php echo esc_attr( $currency ); ?>" <?php selected( $values['currency'], $currency ); ?>>
								<?php echo esc_html( $currency ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description" id="sponman-currency-help">
						<?php esc_html_e( 'All amounts are recorded in this currency.', 'sponman' ); ?>
					</p>
				</td>
			</tr>
		</table>
	</div>

	<div class="sponman-card sponman-card--danger">
		<h2><?php esc_html_e( 'Uninstall', 'sponman' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Data removal', 'sponman' ); ?></th>
				<td>
					<label for="sponman-delete-data">
						<input
							type="checkbox"
							id="sponman-delete-data"
							name="<?php echo esc_attr( $option ); ?>[<?php echo esc_attr( $data['delete_key'] ); ?>]"
							value="1"
							aria-describedby="sponman-delete-data-help"
							<?php checked( true === $values[ $data['delete_key'] ] ); ?>
						>
						<?php esc_html_e( 'Delete all sponsor data when the plugin is deleted', 'sponman' ); ?>
					</label>
					<p class="description" id="sponman-delete-data-help">
						<?php esc_html_e( 'Off by default: deactivating or deleting the plugin keeps all data. If you switch this on, deleting the plugin permanently removes all sponsors, categories, displays and settings. This cannot be undone.', 'sponman' ); ?>
					</p>
				</td>
			</tr>
		</table>
	</div>

	<?php submit_button(); ?>
</form>
