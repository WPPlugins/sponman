<?php
/**
 * Public sponsor display: logo grid or sponsor list.
 *
 * Only fields of PublicSponsor are available here.
 *
 * @package SponMan\SponsorManager
 *
 * @var array{
 *     settings: array{layout: string, columns: int, columns_tablet: int, columns_mobile: int, padding: int, border_width: int, list_logo_width: int, link: bool, new_tab: bool, sponsored: bool, names: bool, description: bool, logo_height: int, gap: int, align: string, background: string, border: string, radius: int, hover: string, heading: string},
 *     groups: list<array{category: \SponMan\SponsorManager\Models\Category|null, title: string, sponsors: list<\SponMan\SponsorManager\Frontend\PublicSponsor>}>
 * } $data
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a function (View::render), so its variables are local, not global.

$settings = $data['settings'];
$is_list  = 'list' === $settings['layout'];

$classes = [
	'sponman-sponsors',
	'sponman-sponsors--' . $settings['layout'],
	'sponman-sponsors--cols-' . $settings['columns'],
	'sponman-sponsors--align-' . $settings['align'],
	'sponman-sponsors--hover-' . $settings['hover'],
];

// Sizes and colors are passed to the stylesheet as custom properties; all values are validated numbers and hex colors.
$style = [
	'--sponman-gap:' . $settings['gap'] . 'px',
	'--sponman-logo-height:' . $settings['logo_height'] . 'px',
	'--sponman-item-radius:' . $settings['radius'] . 'px',
];

if ( '' !== $settings['background'] || '' !== $settings['border'] ) {
	$classes[] = 'sponman-sponsors--boxed';
	$style[]   = '--sponman-item-bg:' . ( '' !== $settings['background'] ? $settings['background'] : 'transparent' );
	$style[]   = '--sponman-item-border:' . ( '' !== $settings['border'] ? $settings['border'] : 'transparent' );

	// Padding and border width only show on boxed sponsors. Defaults live in the stylesheet.
	if ( \SponMan\SponsorManager\Frontend\DisplaySettings::DEFAULT_PADDING !== $settings['padding'] ) {
		$style[] = '--sponman-item-padding:' . $settings['padding'] . 'px';
	}
	if ( \SponMan\SponsorManager\Frontend\DisplaySettings::DEFAULT_BORDER_WIDTH !== $settings['border_width'] ) {
		$style[] = '--sponman-item-border-width:' . $settings['border_width'] . 'px';
	}
}

if ( $is_list && \SponMan\SponsorManager\Frontend\DisplaySettings::DEFAULT_LIST_LOGO_WIDTH !== $settings['list_logo_width'] ) {
	$style[] = '--sponman-list-logo-width:' . $settings['list_logo_width'] . 'px';
}

$responsive = $is_list ? null : \SponMan\SponsorManager\Frontend\DisplaySettings::responsive_columns( $settings['columns'], $settings['columns_tablet'], $settings['columns_mobile'] );
if ( null !== $responsive ) {
	$classes[] = 'sponman-sponsors--cols-custom';
	$style[]   = '--sponman-cols-md:' . $responsive['tablet'];
	$style[]   = '--sponman-cols-sm:' . $responsive['mobile'];
}

$heading = in_array( $settings['heading'], [ 'h2', 'h3', 'h4' ], true ) ? $settings['heading'] : 'h3';

$rel = array_filter(
	[
		$settings['sponsored'] ? 'sponsored' : '',
		$settings['new_tab'] ? 'noopener' : '',
	]
);
?>
<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( implode( ';', $style ) ); ?>">
	<?php foreach ( $data['groups'] as $group ) : ?>
		<div class="sponman-sponsors__group">
			<?php if ( '' !== $group['title'] ) : ?>
				<<?php echo esc_html( $heading ); ?> class="sponman-sponsors__heading"><?php echo esc_html( $group['title'] ); ?></<?php echo esc_html( $heading ); ?>>
			<?php endif; ?>
			<ul class="sponman-sponsors__items">
				<?php foreach ( $group['sponsors'] as $sponsor ) : ?>
					<?php
					$logo = $sponsor->logo_id > 0
						? wp_get_attachment_image(
							$sponsor->logo_id,
							'medium',
							false,
							[
								'class'   => 'sponman-sponsor__logo',
								'alt'     => $sponsor->name,
								'loading' => 'lazy',
							]
						)
						: '';

					$has_link  = $settings['link'] && '' !== $sponsor->website;
					$show_name = $is_list || $settings['names'] || '' === $logo;
					?>
					<li class="sponman-sponsor<?php echo '' === $logo ? ' sponman-sponsor--no-logo' : ''; ?>">
						<?php if ( '' !== $logo ) : ?>
							<div class="sponman-sponsor__media">
								<?php if ( $has_link ) : ?>
									<a class="sponman-sponsor__link" href="<?php echo esc_url( $sponsor->website ); ?>"<?php echo $settings['new_tab'] ? ' target="_blank"' : ''; ?><?php echo [] !== $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : ''; ?>>
										<?php echo wp_kses_post( $logo ); ?>
										<?php if ( $settings['new_tab'] ) : ?>
											<span class="sponman-sr-only"><?php esc_html_e( '(opens in a new tab)', 'sponman' ); ?></span>
										<?php endif; ?>
									</a>
								<?php else : ?>
									<?php echo wp_kses_post( $logo ); ?>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( $show_name || ( $settings['description'] && '' !== $sponsor->description ) ) : ?>
							<div class="sponman-sponsor__body">
								<?php if ( $show_name ) : ?>
									<p class="sponman-sponsor__name">
										<?php if ( $has_link && ( '' === $logo || $is_list ) ) : ?>
											<a href="<?php echo esc_url( $sponsor->website ); ?>"<?php echo $settings['new_tab'] ? ' target="_blank"' : ''; ?><?php echo [] !== $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : ''; ?>><?php echo esc_html( $sponsor->name ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $sponsor->name ); ?>
										<?php endif; ?>
									</p>
								<?php endif; ?>
								<?php if ( $settings['description'] && '' !== $sponsor->description ) : ?>
									<div class="sponman-sponsor__description"><?php echo wp_kses_post( wpautop( $sponsor->description ) ); ?></div>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endforeach; ?>
</div>
