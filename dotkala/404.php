<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * 404 page.
 *
 * @package Dotkala
 */

get_header();
if ( dotkala_render_builder_location( 'not_found' ) ) {
	get_footer();
	return;
}
?>
<div id="primary" class="container dk-404">
	<p class="dk-404__code">404</p>
	<h1 class="dk-404__title"><?php esc_html_e( 'We could not find that page', 'dotkala' ); ?></h1>
	<p class="dk-404__text"><?php esc_html_e( 'The link may be broken or the page may have moved. Try a search instead.', 'dotkala' ); ?></p>
	<?php get_search_form(); ?>
	<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'dotkala' ); ?></a>
</div>
<?php
get_footer();
