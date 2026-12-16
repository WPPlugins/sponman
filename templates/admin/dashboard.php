<?php
/**
 * Dashboard.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     ready: bool,
 *     page: string,
 *     reset_url: string,
 *     filtered: bool,
 *     year: int,
 *     years: list<int>,
 *     category_id: int,
 *     project_id: int,
 *     categories: array<int, string>,
 *     projects: array<int, string>,
 *     figures: array{sponsors: int, active: int, public: int, added: int},
 *     total: int,
 *     months: list<array{label: string, value: int, percent: int}>,
 *     development: list<array{label: string, value: int, percent: int}>,
 *     statuses: list<array{label: string, value: int, url: string}>,
 *     by_category: list<array{label: string, value: int, url: string}>,
 *     by_project: list<array{label: string, value: int, url: string}>,
 *     shortcodes: array<string, string>,
 *     actions: list<array{label: string, url: string, primary: bool}>,
 *     recent: list<array{name: string, status: string, date: string, url: string}>,
 *     extra: array<string, int>,
 *     context: array{year: int, category_id: int, project_id: int}
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$cards = [
	__( 'Sponsors', 'sponman' )                            => $data['figures']['sponsors'],
	__( 'Active sponsors', 'sponman' )                     => $data['figures']['active'],
	/* translators: %d: year */
	sprintf( __( 'New in %d', 'sponman' ), $data['year'] ) => $data['figures']['added'],
	__( 'Published on website', 'sponman' )                => $data['figures']['public'],
	__( 'Categories', 'sponman' )                          => $data['total'],
];

// Figures of extensions come after the built-in ones and cannot replace them.
$cards += $data['extra'];

$charts = [
	[
		/* translators: %d: year */
		'title' => sprintf( __( 'New sponsors in %d', 'sponman' ), $data['year'] ),
		'note'  => __( 'By the date "Sponsor since"; without it, by the day the sponsor was created.', 'sponman' ),
		'bars'  => $data['months'],
	],
	[
		'title' => __( 'Number of sponsors', 'sponman' ),
		'note'  => __( 'Sponsors at the end of each year. Archived sponsors are not counted.', 'sponman' ),
		'bars'  => $data['development'],
	],
];

$breakdowns = [
	__( 'By status', 'sponman' )                => $data['statuses'],
	__( 'By category', 'sponman' )              => $data['by_category'],
	__( 'By project or department', 'sponman' ) => $data['by_project'],
];

$shortcodes = $data['shortcodes'];
?>
<?php if ( $data['ready'] ) : ?>
	<form method="get" class="sponman-filter">
		<input type="hidden" name="page" value="<?php echo esc_attr( $data['page'] ); ?>" />
		<label>
			<span><?php esc_html_e( 'Year', 'sponman' ); ?></span>
			<select name="year">
				<?php foreach ( $data['years'] as $item ) : ?>
					<option value="<?php echo esc_attr( (string) $item ); ?>" <?php selected( $data['year'], $item ); ?>><?php echo esc_html( (string) $item ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php if ( [] !== $data['categories'] ) : ?>
			<label>
				<span><?php esc_html_e( 'Category', 'sponman' ); ?></span>
				<select name="category">
					<option value="0"><?php esc_html_e( 'All categories', 'sponman' ); ?></option>
					<?php foreach ( $data['categories'] as $item_id => $name ) : ?>
						<option value="<?php echo esc_attr( (string) $item_id ); ?>" <?php selected( $data['category_id'], $item_id ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>
		<?php if ( [] !== $data['projects'] ) : ?>
			<label>
				<span><?php esc_html_e( 'Project or department', 'sponman' ); ?></span>
				<select name="project">
					<option value="0"><?php esc_html_e( 'All projects and departments', 'sponman' ); ?></option>
					<?php foreach ( $data['projects'] as $item_id => $name ) : ?>
						<option value="<?php echo esc_attr( (string) $item_id ); ?>" <?php selected( $data['project_id'], $item_id ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endif; ?>
		<button type="submit" class="button"><?php esc_html_e( 'Apply', 'sponman' ); ?></button>
		<?php if ( $data['filtered'] ) : ?>
			<a class="button button-link" href="<?php echo esc_url( $data['reset_url'] ); ?>"><?php esc_html_e( 'Reset', 'sponman' ); ?></a>
		<?php endif; ?>
	</form>
<?php endif; ?>

<?php if ( [] !== $data['actions'] ) : ?>
	<p class="sponman-quick-actions">
		<?php foreach ( $data['actions'] as $item ) : ?>
			<a class="button<?php echo $item['primary'] ? ' button-primary' : ''; ?>" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['label'] ); ?></a>
		<?php endforeach; ?>
	</p>
<?php endif; ?>

<div class="sponman-cards">
	<?php foreach ( $cards as $label => $value ) : ?>
		<div class="sponman-card sponman-card--figure">
			<span class="sponman-card__value"><?php echo esc_html( number_format_i18n( $value ) ); ?></span>
			<span class="sponman-card__label"><?php echo esc_html( $label ); ?></span>
		</div>
	<?php endforeach; ?>
</div>

<?php if ( $data['ready'] ) : ?>
	<div class="sponman-cards sponman-cards--wide">
		<?php foreach ( $charts as $chart ) : ?>
			<div class="sponman-card">
				<h2><?php echo esc_html( $chart['title'] ); ?></h2>
				<ol class="sponman-chart">
					<?php foreach ( $chart['bars'] as $bar ) : ?>
						<li>
							<span class="sponman-chart__value"><?php echo esc_html( number_format_i18n( $bar['value'] ) ); ?></span>
							<span class="sponman-chart__track"><span class="sponman-chart__bar" style="height: <?php echo esc_attr( (string) $bar['percent'] ); ?>%"></span></span>
							<span class="sponman-chart__label"><?php echo esc_html( $bar['label'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ol>
				<p class="description"><?php echo esc_html( $chart['note'] ); ?></p>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="sponman-cards sponman-cards--wide">
		<?php foreach ( $breakdowns as $heading => $lines ) : ?>
			<div class="sponman-card">
				<h2><?php echo esc_html( $heading ); ?></h2>
				<?php if ( [] === $lines ) : ?>
					<p class="description"><?php esc_html_e( 'No sponsors assigned.', 'sponman' ); ?></p>
				<?php else : ?>
					<table class="sponman-status-table sponman-status-table--numbers">
						<?php foreach ( $lines as $line ) : ?>
							<tr>
								<th scope="row">
									<?php if ( '' !== $line['url'] ) : ?>
										<a href="<?php echo esc_url( $line['url'] ); ?>"><?php echo esc_html( $line['label'] ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $line['label'] ); ?>
									<?php endif; ?>
								</th>
								<td><?php echo esc_html( number_format_i18n( $line['value'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php if ( [] !== $data['recent'] ) : ?>
	<div class="sponman-card">
		<h2><?php esc_html_e( 'Recently added', 'sponman' ); ?></h2>
		<table class="sponman-status-table sponman-recent">
			<?php foreach ( $data['recent'] as $item ) : ?>
				<tr>
					<th scope="row">
						<?php if ( '' !== $item['url'] ) : ?>
							<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['name'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $item['name'] ); ?>
						<?php endif; ?>
					</th>
					<td><?php echo esc_html( $item['status'] ); ?></td>
					<td><?php echo esc_html( $item['date'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>
<?php endif; ?>

<?php
/**
 * Fires on the dashboard below the figures and lists of the free plugin.
 *
 * Extensions output their own cards here (<div class="sponman-card">) and must escape everything
 * and check the capabilities of the current user themselves.
 *
 * @param array{year: int, category_id: int, project_id: int} $context Current filters of the dashboard.
 */
do_action( 'sponman_dashboard_cards', $data['context'] );
?>

<div class="sponman-card">
	<h2><?php esc_html_e( 'Welcome to Sponsor Manager', 'sponman' ); ?></h2>
	<p><?php esc_html_e( 'Manage sponsors, categories, projects and departments here and show the published sponsors on the website.', 'sponman' ); ?></p>
	<p><?php esc_html_e( 'Contracts, payments and advertising spaces are planned for a separate Pro version.', 'sponman' ); ?></p>
</div>

<div class="sponman-card">
	<h2><?php esc_html_e( 'Show sponsors on the website', 'sponman' ); ?></h2>
	<p><?php esc_html_e( 'Insert one of these shortcodes into a page or post. Only sponsors with the option "Show on the website" appear.', 'sponman' ); ?></p>
	<p><?php esc_html_e( 'In the block editor, the block "Sponsors" offers the same without a shortcode.', 'sponman' ); ?></p>
	<table class="sponman-status-table">
		<?php foreach ( $shortcodes as $code => $explanation ) : ?>
			<tr>
				<th scope="row"><code><?php echo esc_html( $code ); ?></code></th>
				<td><?php echo esc_html( $explanation ); ?></td>
			</tr>
		<?php endforeach; ?>
	</table>
</div>
