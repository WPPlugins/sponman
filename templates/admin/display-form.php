<?php
/**
 * Display form with live preview.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     field: string,
 *     nonce: string,
 *     is_new: bool,
 *     name: string,
 *     slug: string,
 *     settings: array{layout: string, columns: int, columns_tablet: int, columns_mobile: int, padding: int, border_width: int, list_logo_width: int, category_ids: list<int>, project_ids: list<int>, group: bool, group_by: string, orderby: string, limit: int, link: bool, new_tab: bool, sponsored: bool, names: bool, description: bool, logo_height: int, gap: int, align: string, background: string, border: string, radius: int, hover: string, heading: string},
 *     errors: array<string, string>,
 *     categories: list<\SponMan\SponsorManager\Models\Category>,
 *     projects: list<\SponMan\SponsorManager\Models\Project>,
 *     list_url: string,
 *     preview: string,
 *     preview_action: string,
 *     preview_nonce: string,
 *     preview_url: string,
 *     saved: bool,
 *     duplicated: bool,
 *     shortcode: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$field    = $data['field'];
$settings = $data['settings'];
$name     = $field . '[settings]';

/**
 * Outputs a checkbox with a hidden "0", so an unchecked box is still submitted.
 *
 * @param string $name    Field name prefix.
 * @param string $key     Setting name.
 * @param bool   $checked Whether the box is checked.
 * @param string $label   Translated label.
 */
$checkbox = static function ( string $name, string $key, bool $checked, string $label ): void {
	?>
	<label class="sponman-check">
		<input type="hidden" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="0">
		<input type="checkbox" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="1" <?php checked( $checked ); ?>>
		<?php echo esc_html( $label ); ?>
	</label>
	<?php
};

/**
 * Outputs a table row with a select.
 *
 * @param string                $name    Field name prefix.
 * @param string                $key     Setting name.
 * @param string                $current Current value.
 * @param string                $label   Translated label.
 * @param array<string, string> $choices Value => label.
 */
$select_row = static function ( string $name, string $key, string $current, string $label, array $choices ): void {
	$id = 'sponman-display-' . str_replace( '_', '-', $key );
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>">
				<?php foreach ( $choices as $value => $choice_label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $choice_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</td>
	</tr>
	<?php
};

/**
 * Outputs a table row with a number input.
 *
 * @param string $name  Field name prefix.
 * @param string $key   Setting name.
 * @param int    $value Current value.
 * @param string $label Translated label.
 * @param int    $min   Minimum.
 * @param int    $max   Maximum.
 * @param string $unit  Text after the input, e.g. "px".
 * @param string $help  Optional description.
 */
$number_row = static function ( string $name, string $key, int $value, string $label, int $min, int $max, string $unit = '', string $help = '' ): void {
	$id = 'sponman-display-' . str_replace( '_', '-', $key );
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="number" class="small-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" step="1">
			<?php echo esc_html( $unit ); ?>
			<?php if ( '' !== $help ) : ?>
				<p class="description"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
};

if ( $data['saved'] && [] === $data['errors'] ) {
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Display saved.', 'sponman' ) . '</p></div>';
}

if ( $data['duplicated'] && [] === $data['errors'] ) {
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Copy created. Name, short name and settings can be changed here; the original is unchanged.', 'sponman' ) . '</p></div>';
}

if ( [] !== $data['errors'] ) {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'The display was not saved:', 'sponman' ) . '</p><ul class="ul-disc">';
	foreach ( $data['errors'] as $message ) {
		echo '<li>' . esc_html( $message ) . '</li>';
	}
	echo '</ul></div>';
}
?>
<form
	method="post"
	class="sponman-form sponman-columns"
	data-sponman-preview-form
	data-url="<?php echo esc_url( $data['preview_url'] ); ?>"
	data-action="<?php echo esc_attr( $data['preview_action'] ); ?>"
	data-nonce="<?php echo esc_attr( $data['preview_nonce'] ); ?>"
>
	<?php wp_nonce_field( $data['nonce'] ); ?>

	<div class="sponman-columns__main">
		<div class="sponman-card sponman-preview">
			<h2><?php esc_html_e( 'Preview', 'sponman' ); ?></h2>
			<p class="description"><?php esc_html_e( 'The preview updates while you change the settings. Fonts and colors on the website come from your theme and can differ.', 'sponman' ); ?></p>
			<div class="sponman-preview__canvas" data-sponman-preview aria-live="polite">
				<?php
				if ( '' === $data['preview'] ) {
					echo '<p class="sponman-preview__empty">' . esc_html__( 'No published sponsors match these settings.', 'sponman' ) . '</p>';
				} else {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by templates/public/sponsors.php.
					echo $data['preview'];
				}
				?>
			</div>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Layout and content', 'sponman' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$select_row(
					$name,
					'layout',
					$settings['layout'],
					__( 'Layout', 'sponman' ),
					[
						'grid' => __( 'Logo grid', 'sponman' ),
						'list' => __( 'Sponsor list', 'sponman' ),
					]
				);
				$number_row( $name, 'columns', $settings['columns'], __( 'Columns', 'sponman' ), 1, 8, '', __( 'For the logo grid. Small screens automatically show fewer columns.', 'sponman' ) );
				$number_row( $name, 'columns_tablet', $settings['columns_tablet'], __( 'Columns on tablets', 'sponman' ), 0, 8, '', __( 'For screens up to 900 pixels wide. 0 chooses the number automatically.', 'sponman' ) );
				$number_row( $name, 'columns_mobile', $settings['columns_mobile'], __( 'Columns on phones', 'sponman' ), 0, 8, '', __( 'For screens up to 600 pixels wide. 0 chooses the number automatically.', 'sponman' ) );
				?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Categories', 'sponman' ); ?></th>
					<td>
						<?php if ( [] === $data['categories'] ) : ?>
							<p class="description"><?php esc_html_e( 'There are no categories yet.', 'sponman' ); ?></p>
						<?php else : ?>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Categories', 'sponman' ); ?></legend>
								<?php foreach ( $data['categories'] as $category ) : ?>
									<label class="sponman-check">
										<input type="checkbox" name="<?php echo esc_attr( $name . '[category_ids][]' ); ?>" value="<?php echo esc_attr( (string) $category->id ); ?>" <?php checked( in_array( $category->id, $settings['category_ids'], true ) ); ?>>
										<span class="sponman-swatch" style="background-color: <?php echo esc_attr( $category->color ); ?>" aria-hidden="true"></span>
										<?php echo esc_html( $category->name ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php esc_html_e( 'Without a selection, sponsors of all categories are shown.', 'sponman' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<?php if ( [] !== $data['projects'] ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Projects & departments', 'sponman' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Projects & departments', 'sponman' ); ?></legend>
								<?php foreach ( $data['projects'] as $project ) : ?>
									<label class="sponman-check">
										<input type="checkbox" name="<?php echo esc_attr( $name . '[project_ids][]' ); ?>" value="<?php echo esc_attr( (string) $project->id ); ?>" <?php checked( in_array( $project->id, $settings['project_ids'], true ) ); ?>>
										<?php echo esc_html( $project->name ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description"><?php esc_html_e( 'With a selection, only sponsors assigned to one of these entries are shown.', 'sponman' ); ?></p>
						</td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Show', 'sponman' ); ?></th>
					<td>
						<?php
						$checkbox( $name, 'group', $settings['group'], __( 'Group with headings', 'sponman' ) );
						$checkbox( $name, 'names', $settings['names'], __( 'Name below the logo (the list always shows the name)', 'sponman' ) );
						$checkbox( $name, 'description', $settings['description'], __( 'Description', 'sponman' ) );
						?>
					</td>
				</tr>
				<?php
				$select_row(
					$name,
					'group_by',
					$settings['group_by'],
					__( 'Group by', 'sponman' ),
					[
						'category' => __( 'Category', 'sponman' ),
						'project'  => __( 'Project or department (only those released for the website)', 'sponman' ),
					]
				);
				$select_row(
					$name,
					'heading',
					$settings['heading'],
					__( 'Group headings', 'sponman' ),
					[
						'h2' => __( 'Heading 2', 'sponman' ),
						'h3' => __( 'Heading 3', 'sponman' ),
						'h4' => __( 'Heading 4', 'sponman' ),
					]
				);
				$select_row(
					$name,
					'orderby',
					$settings['orderby'],
					__( 'Sort by', 'sponman' ),
					[
						'order' => __( 'Position of the sponsor', 'sponman' ),
						'name'  => __( 'Name', 'sponman' ),
					]
				);
				$number_row( $name, 'limit', $settings['limit'], __( 'Maximum number', 'sponman' ), 0, 500, '', __( '0 shows all matching sponsors.', 'sponman' ) );
				?>
			</table>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Design', 'sponman' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$number_row( $name, 'logo_height', $settings['logo_height'], __( 'Logo height', 'sponman' ), 30, 300, 'px', __( 'Largest height of a logo; wide logos stay within their column.', 'sponman' ) );
				$number_row( $name, 'gap', $settings['gap'], __( 'Spacing', 'sponman' ), 0, 80, 'px' );
				$select_row(
					$name,
					'align',
					$settings['align'],
					__( 'Alignment', 'sponman' ),
					[
						'left'   => __( 'Left', 'sponman' ),
						'center' => __( 'Centered', 'sponman' ),
						'right'  => __( 'Right', 'sponman' ),
					]
				);
				?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Background', 'sponman' ); ?></th>
					<td>
						<?php $checkbox( $name, 'background_enabled', '' !== $settings['background'], __( 'Background color behind each sponsor', 'sponman' ) ); ?>
						<label class="screen-reader-text" for="sponman-display-background"><?php esc_html_e( 'Background color', 'sponman' ); ?></label>
						<input type="color" id="sponman-display-background" name="<?php echo esc_attr( $name . '[background]' ); ?>" value="<?php echo esc_attr( '' !== $settings['background'] ? $settings['background'] : \SponMan\SponsorManager\Frontend\DisplayService::DEFAULT_BACKGROUND ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Border', 'sponman' ); ?></th>
					<td>
						<?php $checkbox( $name, 'border_enabled', '' !== $settings['border'], __( 'Border around each sponsor', 'sponman' ) ); ?>
						<label class="screen-reader-text" for="sponman-display-border"><?php esc_html_e( 'Border color', 'sponman' ); ?></label>
						<input type="color" id="sponman-display-border" name="<?php echo esc_attr( $name . '[border]' ); ?>" value="<?php echo esc_attr( '' !== $settings['border'] ? $settings['border'] : \SponMan\SponsorManager\Frontend\DisplayService::DEFAULT_BORDER ); ?>">
					</td>
				</tr>
				<?php
				$number_row( $name, 'border_width', $settings['border_width'], __( 'Border width', 'sponman' ), 1, 10, 'px', __( 'Only with a border.', 'sponman' ) );
				$number_row( $name, 'padding', $settings['padding'], __( 'Inner spacing', 'sponman' ), 0, 60, 'px', __( 'Space between the box and its content. Only with a background color or a border.', 'sponman' ) );
				$number_row( $name, 'radius', $settings['radius'], __( 'Corner radius', 'sponman' ), 0, 100, 'px' );
				$number_row( $name, 'list_logo_width', $settings['list_logo_width'], __( 'Width of the logo column', 'sponman' ), 60, 400, 'px', __( 'For the sponsor list.', 'sponman' ) );
				$select_row(
					$name,
					'hover',
					$settings['hover'],
					__( 'Hover effect', 'sponman' ),
					[
						'fade'  => __( 'Fade slightly', 'sponman' ),
						'zoom'  => __( 'Enlarge slightly', 'sponman' ),
						'color' => __( 'Gray, in color on hover', 'sponman' ),
						'none'  => __( 'None', 'sponman' ),
					]
				);
				?>
			</table>
		</div>

		<div class="sponman-card">
			<h2><?php esc_html_e( 'Links', 'sponman' ); ?></h2>
			<?php
			$checkbox( $name, 'link', $settings['link'], __( 'Link to the sponsor website', 'sponman' ) );
			$checkbox( $name, 'new_tab', $settings['new_tab'], __( 'Open links in a new tab', 'sponman' ) );
			$checkbox( $name, 'sponsored', $settings['sponsored'], __( 'Mark links as sponsored for search engines (rel="sponsored")', 'sponman' ) );
			?>
		</div>
	</div>

	<div class="sponman-columns__side">
		<div class="sponman-card">
			<h2><?php esc_html_e( 'Display', 'sponman' ); ?></h2>
			<p>
				<label for="sponman-display-name"><?php esc_html_e( 'Name', 'sponman' ); ?> <span class="sponman-required" aria-hidden="true">*</span></label>
				<input type="text" class="widefat" id="sponman-display-name" name="<?php echo esc_attr( $field ); ?>[name]" value="<?php echo esc_attr( $data['name'] ); ?>" maxlength="191" required>
			</p>
			<p>
				<label for="sponman-display-slug"><?php esc_html_e( 'Short name', 'sponman' ); ?></label>
				<input type="text" class="widefat code" id="sponman-display-slug" name="<?php echo esc_attr( $field ); ?>[slug]" value="<?php echo esc_attr( $data['slug'] ); ?>" maxlength="191" aria-describedby="sponman-display-slug-help">
			</p>
			<p class="description" id="sponman-display-slug-help"><?php esc_html_e( 'Used in the shortcode. If empty, it is created from the name.', 'sponman' ); ?></p>
			<p class="sponman-actions">
				<button type="submit" class="button button-primary button-large">
					<?php echo esc_html( $data['is_new'] ? __( 'Add display', 'sponman' ) : __( 'Save changes', 'sponman' ) ); ?>
				</button>
				<a class="button button-large" href="<?php echo esc_url( $data['list_url'] ); ?>"><?php esc_html_e( 'Back to list', 'sponman' ); ?></a>
			</p>
		</div>

		<?php if ( '' !== $data['shortcode'] ) : ?>
			<div class="sponman-card">
				<h2><?php esc_html_e( 'Shortcode', 'sponman' ); ?></h2>
				<p><code class="sponman-shortcode" id="sponman-shortcode"><?php echo esc_html( $data['shortcode'] ); ?></code></p>
				<p><button type="button" class="button" data-sponman-copy="sponman-shortcode" data-copied="<?php esc_attr_e( 'Copied', 'sponman' ); ?>"><?php esc_html_e( 'Copy shortcode', 'sponman' ); ?></button></p>
				<p class="description"><?php esc_html_e( 'Insert this shortcode into a page or post.', 'sponman' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</form>
