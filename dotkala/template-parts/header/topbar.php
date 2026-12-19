<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Configurable announcement bar.
 *
 * @package Dotkala
 */

if ( ! dotkala_should_display_topbar() ) {
	return;
}

$topbar_type      = dotkala_option( 'topbar_type' );
$valid_types      = array( 'text', 'image', 'image_slider', 'text_slider' );
$topbar_type      = in_array( $topbar_type, $valid_types, true ) ? $topbar_type : 'text';
$display_device   = dotkala_option( 'topbar_desktop_only' ) ? 'desktop' : dotkala_option( 'topbar_display_device' );
$desktop_image_id = absint( dotkala_option( 'topbar_image_desktop' ) );
$mobile_image_id  = absint( dotkala_option( 'topbar_image_mobile' ) );
$desktop_image    = $desktop_image_id && wp_attachment_is_image( $desktop_image_id ) ? wp_get_attachment_image_url( $desktop_image_id, 'full' ) : '';
$mobile_image     = $mobile_image_id && wp_attachment_is_image( $mobile_image_id ) ? wp_get_attachment_image_url( $mobile_image_id, 'full' ) : '';
$image_url        = $desktop_image ? $desktop_image : $mobile_image;
$background_id    = absint( dotkala_option( 'topbar_bg_image' ) );
$background_image = $background_id && wp_attachment_is_image( $background_id ) ? wp_get_attachment_image_url( $background_id, 'full' ) : '';
$image_fit        = dotkala_option( 'topbar_image_fit' );
$image_position   = dotkala_option( 'topbar_image_position' );
$image_fit        = in_array( $image_fit, array( 'cover', 'contain', 'fill', 'none' ), true ) ? $image_fit : 'cover';
$image_positions  = array( 'center center', 'center top', 'center bottom', 'right center', 'left center' );
$image_position   = in_array( $image_position, $image_positions, true ) ? $image_position : 'center center';
$background_style = $background_image ? 'url(' . wp_json_encode( esc_url_raw( $background_image ) ) . ')' : 'none';
$bar_height_desktop = absint( dotkala_option( 'topbar_height_desktop' ) );
$bar_height_mobile  = absint( dotkala_option( 'topbar_height_mobile' ) );
if ( 'text_slider' === $topbar_type ) {
	$bar_height_desktop = max( $bar_height_desktop, absint( dotkala_option( 'topbar_text_slider_height' ) ) );
}
$delay            = absint( dotkala_option( 'topbar_delay' ) );
$slider_images    = dotkala_option( 'topbar_slider_images' );
$text_slider_items = dotkala_option( 'topbar_text_slider_items' );
$slider_images    = is_array( $slider_images ) ? $slider_images : array();
$text_slider_items = is_array( $text_slider_items ) ? $text_slider_items : array();
$text_slider_items = array_values( array_filter( $text_slider_items, function ( $item ) {
	return is_array( $item ) && isset( $item['text'] ) && is_scalar( $item['text'] ) && '' !== (string) $item['text'];
} ) );
$valid_slider_images = array();
foreach ( $slider_images as $slide ) {
	if ( ! is_array( $slide ) ) {
		continue;
	}
	$desktop_id = isset( $slide['desktop_image'] ) ? absint( $slide['desktop_image'] ) : 0;
	$mobile_id  = isset( $slide['mobile_image'] ) ? absint( $slide['mobile_image'] ) : 0;
	$desktop    = $desktop_id && wp_attachment_is_image( $desktop_id ) ? wp_get_attachment_image_url( $desktop_id, 'full' ) : '';
	$mobile     = $mobile_id && wp_attachment_is_image( $mobile_id ) ? wp_get_attachment_image_url( $mobile_id, 'full' ) : '';
	if ( $desktop || $mobile ) {
		$slide['desktop_url'] = $desktop;
		$slide['mobile_url']  = $mobile;
		$valid_slider_images[] = $slide;
	}
}
?>
<div class="dk-topbar dk-topbar--<?php echo esc_attr( $topbar_type ); ?><?php echo in_array( $display_device, array( 'desktop', 'mobile' ), true ) ? ' dk-topbar--' . esc_attr( $display_device ) . '-only' : ''; ?><?php echo dotkala_option( 'topbar_close' ) ? ' dk-topbar--has-close' : ''; ?><?php echo $delay ? ' is-pending' : ''; ?>" data-dk-topbar data-display-delay="<?php echo esc_attr( $delay ); ?>" data-remember-close="<?php echo dotkala_option( 'topbar_remember_close' ) ? '1' : '0'; ?>" data-close-hours="<?php echo esc_attr( absint( dotkala_option( 'topbar_remember_hours' ) ) ); ?>" aria-hidden="<?php echo $delay ? 'true' : 'false'; ?>" style="--dk-topbar-height-desktop:<?php echo esc_attr( $bar_height_desktop ); ?>px;--dk-topbar-height-mobile:<?php echo esc_attr( $bar_height_mobile ); ?>px;--dk-topbar-image-fit:<?php echo esc_attr( $image_fit ); ?>;--dk-topbar-image-position:<?php echo esc_attr( $image_position ); ?>;--dk-topbar-bg-image:<?php echo esc_attr( $background_style ); ?>;--dk-topbar-image-bg:<?php echo esc_attr( dotkala_option( 'topbar_image_bg_color' ) ); ?>;--dk-topbar-bg:<?php echo esc_attr( dotkala_option( 'topbar_bg_color' ) ); ?>;--dk-topbar-text-color:<?php echo esc_attr( dotkala_option( 'topbar_text_color' ) ); ?>;--dk-topbar-slider-duration:<?php echo esc_attr( absint( dotkala_option( 'topbar_slider_duration' ) ) ); ?>ms;--dk-topbar-text-slider-duration:<?php echo esc_attr( absint( dotkala_option( 'topbar_text_slider_duration' ) ) ); ?>ms;--dk-topbar-text-slider-height:<?php echo esc_attr( absint( dotkala_option( 'topbar_text_slider_height' ) ) ); ?>px;">
	<?php if ( 'image_slider' === $topbar_type ) : ?>
		<?php if ( $valid_slider_images ) : ?>
			<div class="dk-topbar__slider dk-topbar__slider--<?php echo 'fade' === dotkala_option( 'topbar_slider_effect' ) ? 'fade' : 'slide'; ?>" data-dk-topbar-slider data-slide-delay="<?php echo esc_attr( max( 800, absint( dotkala_option( 'topbar_slider_delay' ) ) ) ); ?>">
				<div class="dk-topbar__slides">
					<?php foreach ( $valid_slider_images as $index => $slide ) : ?>
						<?php $slide_link = isset( $slide['url'] ) && is_scalar( $slide['url'] ) ? esc_url( $slide['url'] ) : ''; ?>
						<div class="dk-topbar__slide<?php echo 0 === $index ? ' is-active' : ''; ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
							<?php if ( $slide_link ) : ?><a class="dk-topbar__image-link" href="<?php echo $slide_link; ?>"<?php echo 0 === $index ? '' : ' tabindex="-1"'; ?><?php if ( dotkala_option( 'topbar_link_new_tab' ) ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php endif; ?>
							<picture class="dk-topbar__picture">
								<?php if ( ! empty( $slide['mobile_url'] ) && ! empty( $slide['desktop_url'] ) ) : ?><source media="(max-width: 820px)" srcset="<?php echo esc_url( $slide['mobile_url'] ); ?>"><?php endif; ?>
								<img class="dk-topbar__image" src="<?php echo esc_url( $slide['desktop_url'] ? $slide['desktop_url'] : $slide['mobile_url'] ); ?>" alt="<?php echo esc_attr( isset( $slide['alt'] ) && is_scalar( $slide['alt'] ) ? $slide['alt'] : '' ); ?>"<?php echo 0 === $index ? ' fetchpriority="high"' : ' loading="lazy"'; ?>>
							</picture>
							<?php if ( $slide_link ) : ?></a><?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	<?php elseif ( 'image' === $topbar_type ) : ?>
		<div class="dk-topbar__media-wrap">
			<?php if ( $image_url ) : ?>
				<?php if ( dotkala_option( 'topbar_image_url' ) ) : ?>
					<a class="dk-topbar__image-link" href="<?php echo esc_url( dotkala_option( 'topbar_image_url' ) ); ?>"<?php if ( dotkala_option( 'topbar_link_new_tab' ) ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>>
				<?php endif; ?>
				<picture class="dk-topbar__picture">
					<?php if ( $mobile_image && $desktop_image ) : ?><source media="(max-width: 820px)" srcset="<?php echo esc_url( $mobile_image ); ?>"><?php endif; ?>
					<img class="dk-topbar__image" src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( dotkala_option( 'topbar_image_alt' ) ); ?>" fetchpriority="high">
				</picture>
				<?php if ( dotkala_option( 'topbar_image_url' ) ) : ?></a><?php endif; ?>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="container dk-topbar__inner<?php echo dotkala_option( 'topbar_text_center' ) ? ' dk-topbar__inner--centered' : ''; ?>">
			<div class="dk-topbar__left">
				<?php if ( 'text_slider' === $topbar_type && $text_slider_items ) : ?>
					<div class="dk-topbar__text-slider" data-dk-topbar-slider data-slide-delay="<?php echo esc_attr( max( 800, absint( dotkala_option( 'topbar_text_slider_delay' ) ) ) ); ?>">
						<div class="dk-topbar__text-slides">
							<?php foreach ( $text_slider_items as $index => $item ) : ?>
								<?php
								if ( ! is_array( $item ) || empty( $item['text'] ) ) {
									continue;
								}
								$item_url   = isset( $item['url'] ) && is_scalar( $item['url'] ) ? esc_url( $item['url'] ) : '';
								$item_icon  = isset( $item['icon'] ) && is_scalar( $item['icon'] ) ? absint( $item['icon'] ) : 0;
								$item_color = isset( $item['color'] ) && is_scalar( $item['color'] ) ? sanitize_hex_color( $item['color'] ) : '';
								?>
								<div class="dk-topbar__text-slide<?php echo 0 === $index ? ' is-active' : ''; ?>" aria-hidden="<?php echo 0 === $index ? 'false' : 'true'; ?>">
									<?php if ( $item_url ) : ?><a href="<?php echo $item_url; ?>"<?php echo 0 === $index ? '' : ' tabindex="-1"'; ?><?php if ( dotkala_option( 'topbar_link_new_tab' ) ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?> style="<?php echo $item_color ? 'color:' . esc_attr( $item_color ) . ';' : ''; ?>"><?php endif; ?>
									<?php if ( $item_icon && wp_attachment_is_image( $item_icon ) ) : ?><?php echo wp_get_attachment_image( $item_icon, 'thumbnail', false, array( 'class' => 'dk-topbar__text-icon', 'alt' => '' ) ); ?><?php endif; ?>
									<span<?php if ( $item_color && ! $item_url ) : ?> style="color:<?php echo esc_attr( $item_color ); ?>"<?php endif; ?>><?php echo esc_html( $item['text'] ); ?></span>
									<?php if ( $item_url ) : ?></a><?php endif; ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php elseif ( dotkala_option( 'topbar_text' ) ) : ?>
					<span class="dk-topbar__message<?php echo dotkala_option( 'topbar_marquee_enable' ) ? ' dk-topbar__message--marquee' : ''; ?>"<?php if ( dotkala_option( 'topbar_marquee_enable' ) ) : ?> data-dk-marquee style="--dk-topbar-marquee-duration:<?php echo esc_attr( absint( dotkala_option( 'topbar_marquee_speed' ) ) ); ?>s"<?php endif; ?>><span><?php echo esc_html( dotkala_option( 'topbar_text' ) ); ?></span></span>
				<?php endif; ?>
				<?php if ( dotkala_option( 'topbar_button_enabled' ) && dotkala_option( 'topbar_button_text' ) && dotkala_option( 'topbar_button_url' ) ) : ?>
					<a class="dk-topbar__button" href="<?php echo esc_url( dotkala_option( 'topbar_button_url' ) ); ?>"<?php if ( dotkala_option( 'topbar_link_new_tab' ) ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( dotkala_option( 'topbar_button_text' ) ); ?></a>
				<?php endif; ?>
			</div>

			<div class="dk-topbar__right">
				<?php if ( dotkala_option( 'header_phone' ) ) : ?>
					<a class="dk-topbar__link" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', (string) dotkala_option( 'header_phone' ) ) ); ?>">
						<?php echo dotkala_icon( 'phone' ); ?><span><?php echo esc_html( dotkala_option( 'header_phone' ) ); ?></span>
					</a>
				<?php endif; ?>

				<?php if ( dotkala_option( 'header_email' ) ) : ?>
					<a class="dk-topbar__link" href="mailto:<?php echo esc_attr( antispambot( dotkala_option( 'header_email' ) ) ); ?>">
						<?php echo dotkala_icon( 'mail' ); ?><span><?php echo esc_html( antispambot( dotkala_option( 'header_email' ) ) ); ?></span>
					</a>
				<?php endif; ?>

				<?php
				if ( has_nav_menu( 'topbar' ) ) {
					wp_nav_menu(
						array(
							'theme_location'      => 'topbar',
							'container'           => 'nav',
							'container_class'     => 'dk-topbar__nav',
							'container_aria_label' => esc_attr__( 'Top bar menu', 'dotkala' ),
							'menu_class'          => 'dk-topbar__menu',
							'depth'               => 1,
						)
					);
				}
				?>
			</div>
		</div>
	<?php endif; ?>
	<?php if ( dotkala_option( 'topbar_close' ) ) : ?>
		<button class="dk-topbar__close" type="button" data-dk-topbar-close aria-label="<?php esc_attr_e( 'Close announcement bar', 'dotkala' ); ?>">×</button>
	<?php endif; ?>
</div>
