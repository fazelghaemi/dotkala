<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Primary navigation.
 *
 * @package Dotkala
 */
?>
<nav class="dk-nav" aria-label="<?php esc_attr_e( 'Primary menu', 'dotkala' ); ?>">
	<?php
	wp_nav_menu(
		array(
			'theme_location' => 'primary',
			'container'      => false,
			'menu_class'     => 'dk-menu',
			'menu_id'        => 'dk-primary-menu',
			'walker'         => new Dotkala_Nav_Walker(),
			'fallback_cb'    => 'dotkala_primary_menu_fallback',
			'depth'          => 0,
		)
	);
	?>
</nav>
