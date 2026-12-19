<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Site logo.
 *
 * @package Dotkala
 */
?>
<div class="dk-header__logo">
	<?php if ( has_custom_logo() ) : ?>
		<?php the_custom_logo(); ?>
	<?php else : ?>
		<a class="dk-logo-text" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a>
		<?php
		$dotkala_description = get_bloginfo( 'description', 'display' );
		if ( $dotkala_description && is_front_page() ) :
			?>
			<span class="dk-logo-tagline"><?php echo esc_html( $dotkala_description ); ?></span>
		<?php endif; ?>
	<?php endif; ?>
</div>
