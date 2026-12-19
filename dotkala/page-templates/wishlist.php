<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Template Name: Wishlist
 *
 * Wishlist page shell. Products are rendered client side from the
 * /dotkala/v1/products endpoint so guests and members see the same list.
 *
 * @package Dotkala
 */

get_header();
?>
<div class="dk-page-head">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
		<h1 class="dk-page-head__title"><?php the_title(); ?></h1>
	</div>
</div>

<div class="container dk-page-content">
	<?php while ( have_posts() ) : ?>
		<?php
		the_post();
		?>
		<div class="entry-content"><?php the_content(); ?></div>
	<?php endwhile; ?>

	<div id="dk-wishlist-root" class="dk-list-page" data-dk-wishlist-page>
		<p class="dk-loader"><?php esc_html_e( 'Loading your wishlist…', 'dotkala' ); ?></p>
	</div>
</div>

<?php
get_footer();
