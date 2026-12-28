<?php
defined( 'ABSPATH' ) || exit;
$managed = get_option( 'dotkala_designed_pages', array() );
$groups = array(
	'راهنمای خرید' => array( 'faq', 'tracking', 'account' ),
	'خدمات مشتریان' => array( 'contact', 'about', 'wishlist', 'compare' ),
);
?>
<div class="container dk-market-footer">
	<div class="dk-market-footer__brand"><a class="dk-footer__title" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a><p><?php echo esc_html( dotkala_option( 'footer_text' ) ); ?></p><?php if ( dotkala_option( 'header_phone' ) ) : ?><p><?php echo dotkala_icon( 'phone' ); ?><bdi><?php echo esc_html( dotkala_option( 'header_phone' ) ); ?></bdi></p><?php endif; ?></div>
	<?php foreach ( $groups as $heading => $keys ) : ?><nav aria-label="<?php echo esc_attr( $heading ); ?>"><h3><?php echo esc_html( $heading ); ?></h3><?php foreach ( $keys as $key ) : if ( empty( $managed[ $key ] ) || 'publish' !== get_post_status( $managed[ $key ] ) ) { continue; } ?><a href="<?php echo esc_url( get_permalink( $managed[ $key ] ) ); ?>"><?php echo esc_html( get_the_title( $managed[ $key ] ) ); ?></a><?php endforeach; ?></nav><?php endforeach; ?>
	<?php if ( dotkala_option( 'newsletter_enabled' ) ) : ?>
		<div>
			<h3><?php esc_html_e( 'همراه فروشگاه باشید', 'dotkala' ); ?></h3>
			<p><?php esc_html_e( 'خبرهای فروشگاه را در ایمیل خود دریافت کنید.', 'dotkala' ); ?></p>
			<?php get_template_part( 'template-parts/footer/newsletter', null, array( 'icon_only' => true ) ); ?>
		</div>
	<?php endif; ?>
</div>
