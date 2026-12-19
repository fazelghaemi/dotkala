<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Mobile menu toggle.
 *
 * @package Dotkala
 */
?>
<button type="button" class="dk-mobile-toggle" data-dk-mobile-toggle aria-expanded="false" aria-controls="dk-mobile-drawer" aria-label="<?php esc_attr_e( 'Open menu', 'dotkala' ); ?>">
	<?php echo dotkala_icon( 'menu' ); ?>
</button>
