<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Blog sidebar.
 *
 * @package Dotkala
 */

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	return;
}
?>
<aside class="dk-sidebar" role="complementary">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
