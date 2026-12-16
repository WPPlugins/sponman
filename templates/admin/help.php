<?php
/**
 * Help.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     areas: list<array{title: string, text: string, url: string}>,
 *     shortcodes: array<string, string>,
 *     rest_url: string,
 *     routes: array<string, string>,
 *     privacy: string,
 *     website: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$steps = [
	__( 'Create categories, for example main sponsor, partner and supporter.', 'sponman' ),
	__( 'Add the sponsors with logo, website and description, or import an existing list as a CSV file.', 'sponman' ),
	__( 'Tick "Show on the website" for every sponsor that may appear publicly.', 'sponman' ),
	__( 'Insert the shortcode [sponsor_manager] or the block "Sponsors" into a page.', 'sponman' ),
	__( 'Optional: save your own design under Displays and use it on several pages.', 'sponman' ),
];

$questions = [
	__( 'A sponsor does not appear on the website', 'sponman' ) => __( 'Check that "Show on the website" is ticked, that the sponsor is not archived and that the page does not filter by another category or project.', 'sponman' ),
	__( 'A change is not visible on the website', 'sponman' ) => __( 'The plugin renews its own cache after every change and asks common cache plugins to clear theirs. If the old page still appears, clear the cache of the cache plugin, of the hosting provider or of the CDN by hand, and reload the page in the browser.', 'sponman' ),
	__( 'Which data is public?', 'sponman' ) => __( 'Only name, logo, description and website of published sponsors. Address, phone, e-mail and internal notes are never shown on the website.', 'sponman' ),
	__( 'Does the plugin keep my data when it is deactivated?', 'sponman' ) => __( 'Yes. Deactivating and deleting keep all data, unless the removal of all data is switched on in the settings.', 'sponman' ),
];
?>
<div class="sponman-card">
	<h2><?php esc_html_e( 'First steps', 'sponman' ); ?></h2>
	<ol>
		<?php foreach ( $steps as $step ) : ?>
			<li><?php echo esc_html( $step ); ?></li>
		<?php endforeach; ?>
	</ol>
</div>

<div class="sponman-card">
	<h2><?php esc_html_e( 'The menu at a glance', 'sponman' ); ?></h2>
	<table class="sponman-status-table">
		<?php foreach ( $data['areas'] as $area ) : ?>
			<tr>
				<th scope="row">
					<?php if ( '' !== $area['url'] ) : ?>
						<a href="<?php echo esc_url( $area['url'] ); ?>"><?php echo esc_html( $area['title'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $area['title'] ); ?>
					<?php endif; ?>
				</th>
				<td><?php echo esc_html( $area['text'] ); ?></td>
			</tr>
		<?php endforeach; ?>
	</table>
</div>

<div class="sponman-card">
	<h2><?php esc_html_e( 'Shortcodes', 'sponman' ); ?></h2>
	<p><?php esc_html_e( 'Attributes can be combined. In the block editor, the block "Sponsors" offers the same without a shortcode.', 'sponman' ); ?></p>
	<table class="sponman-status-table">
		<?php foreach ( $data['shortcodes'] as $code => $explanation ) : ?>
			<tr>
				<th scope="row"><code><?php echo esc_html( $code ); ?></code></th>
				<td><?php echo esc_html( $explanation ); ?></td>
			</tr>
		<?php endforeach; ?>
	</table>
</div>

<div class="sponman-card">
	<h2><?php esc_html_e( 'Questions and answers', 'sponman' ); ?></h2>
	<?php foreach ( $questions as $question => $answer ) : ?>
		<h3><?php echo esc_html( $question ); ?></h3>
		<p><?php echo esc_html( $answer ); ?></p>
	<?php endforeach; ?>
</div>

<div class="sponman-card">
	<h2><?php esc_html_e( 'For developers', 'sponman' ); ?></h2>
	<p>
		<?php esc_html_e( 'Other programs can read and change the data through the REST API of WordPress. All routes start with this address:', 'sponman' ); ?>
		<code><?php echo esc_html( $data['rest_url'] ); ?></code>
	</p>
	<table class="sponman-status-table">
		<?php foreach ( $data['routes'] as $route => $explanation ) : ?>
			<tr>
				<th scope="row"><code><?php echo esc_html( $route ); ?></code></th>
				<td><?php echo esc_html( $explanation ); ?></td>
			</tr>
		<?php endforeach; ?>
	</table>
	<p><?php esc_html_e( 'Only the routes below "public" are open to everyone, and they return nothing but name, logo, description, website and categories of published sponsors. All other routes need a signed-in user with the matching permission, for example with an application password from the user profile. An OPTIONS request to a route lists its fields.', 'sponman' ); ?></p>
	<p class="description"><?php esc_html_e( 'Hooks for own code: the filters sponman_public_sponsor_data and sponman_rest_public_enabled change or switch off the public routes; extensions add their modules on the action sponman_register_modules.', 'sponman' ); ?></p>
</div>

<div class="sponman-card">
	<h2><?php esc_html_e( 'Privacy', 'sponman' ); ?></h2>
	<p><?php esc_html_e( 'Sponsor data stays on this website. The plugin supports the privacy tools of WordPress: data stored for an e-mail address can be exported, and an erasure request removes contact data and internal notes while the sponsor itself is kept. A suggested text for the privacy policy is offered in the privacy policy guide of WordPress.', 'sponman' ); ?></p>
	<?php if ( '' !== $data['privacy'] ) : ?>
		<p><a href="<?php echo esc_url( $data['privacy'] ); ?>"><?php esc_html_e( 'Open the privacy tools', 'sponman' ); ?></a></p>
	<?php endif; ?>
</div>

<div class="sponman-card">
	<h2><?php esc_html_e( 'Support', 'sponman' ); ?></h2>
	<p>
		<?php esc_html_e( 'Sponsor Manager is developed by WP-in. Further information and contact:', 'sponman' ); ?>
		<a href="<?php echo esc_url( $data['website'] ); ?>" target="_blank" rel="noopener noreferrer">www.wp-in.de</a>
	</p>
	<p class="description"><?php esc_html_e( 'For support requests, please include the versions shown under System status.', 'sponman' ); ?></p>
</div>
