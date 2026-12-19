<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Template Name: Compare
 *
 * Compare page shell. The table is rendered by the /dotkala/v1/compare endpoint.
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

	<div id="dk-compare-root" class="dk-list-page" data-dk-compare-page>
		<p class="dk-loader"><?php esc_html_e( 'Loading the comparison…', 'dotkala' ); ?></p>
	</div>
</div>

<?php
get_footer();
