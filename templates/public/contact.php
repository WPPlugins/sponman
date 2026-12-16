<?php
/**
 * Public contact box of the organization.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     title: string,
 *     heading: string,
 *     text: string,
 *     name: string,
 *     logo_id: int,
 *     address: string,
 *     email: string,
 *     phone: string,
 *     website: string,
 *     button_target: string,
 *     button_label: string
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$heading = in_array( $data['heading'], [ 'h2', 'h3', 'h4' ], true ) ? $data['heading'] : 'h3';

$logo = $data['logo_id'] > 0
	? wp_get_attachment_image(
		$data['logo_id'],
		'medium',
		false,
		[
			'class'   => 'sponman-contact__logo',
			'alt'     => $data['name'],
			'loading' => 'lazy',
		]
	)
	: '';

// Only digits and a leading plus sign make a number that phones can dial.
$dial = (string) preg_replace( '/(?!^\+)[^0-9]/', '', trim( $data['phone'] ) );

// Hides the address from simple harvesters; browsers show and use it as usual.
$email = '' !== $data['email'] ? antispambot( $data['email'] ) : '';

// The button leads to a page or opens an e-mail; other protocols never get here (Settings::link_target()).
$button_url = '';
if ( '' !== $data['button_target'] ) {
	$button_url = false !== is_email( $data['button_target'] )
		? esc_url( 'mailto:' . antispambot( $data['button_target'] ), [ 'mailto' ] )
		: esc_url( $data['button_target'], [ 'http', 'https' ] );
}

$has_details = '' !== $email || '' !== $data['phone'] || '' !== $data['website'];
?>
<div class="sponman-contact">
	<?php if ( '' !== $logo ) : ?>
		<div class="sponman-contact__media"><?php echo wp_kses_post( $logo ); ?></div>
	<?php endif; ?>
	<div class="sponman-contact__body">
		<?php if ( '' !== $data['title'] ) : ?>
			<<?php echo esc_html( $heading ); ?> class="sponman-contact__title"><?php echo esc_html( $data['title'] ); ?></<?php echo esc_html( $heading ); ?>>
		<?php endif; ?>
		<?php if ( '' !== $data['text'] ) : ?>
			<div class="sponman-contact__text"><?php echo wp_kses_post( wpautop( $data['text'] ) ); ?></div>
		<?php endif; ?>
		<?php if ( '' !== $data['name'] ) : ?>
			<p class="sponman-contact__name"><?php echo esc_html( $data['name'] ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $data['address'] ) : ?>
			<p class="sponman-contact__address"><?php echo nl2br( esc_html( $data['address'] ) ); ?></p>
		<?php endif; ?>
		<?php if ( $has_details ) : ?>
			<ul class="sponman-contact__details">
				<?php if ( '' !== $email ) : ?>
					<li class="sponman-contact__email">
						<span class="sponman-contact__label"><?php esc_html_e( 'E-mail', 'sponman' ); ?>:</span>
						<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
					</li>
				<?php endif; ?>
				<?php if ( '' !== $data['phone'] ) : ?>
					<li class="sponman-contact__phone">
						<span class="sponman-contact__label"><?php esc_html_e( 'Phone', 'sponman' ); ?>:</span>
						<?php if ( strlen( $dial ) >= 3 ) : ?>
							<a href="<?php echo esc_url( 'tel:' . $dial, [ 'tel' ] ); ?>"><?php echo esc_html( $data['phone'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $data['phone'] ); ?>
						<?php endif; ?>
					</li>
				<?php endif; ?>
				<?php if ( '' !== $data['website'] ) : ?>
					<li class="sponman-contact__website">
						<span class="sponman-contact__label"><?php esc_html_e( 'Website', 'sponman' ); ?>:</span>
						<a href="<?php echo esc_url( $data['website'] ); ?>"><?php echo esc_html( untrailingslashit( (string) preg_replace( '#^https?://#i', '', $data['website'] ) ) ); ?></a>
					</li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
		<?php if ( '' !== $button_url ) : ?>
			<p class="sponman-contact__action">
				<a class="sponman-contact__button wp-element-button" href="<?php echo $button_url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with esc_url() above. ?>"><?php echo esc_html( $data['button_label'] ); ?></a>
			</p>
		<?php endif; ?>
	</div>
</div>
