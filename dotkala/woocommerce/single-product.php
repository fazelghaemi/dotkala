<?php
/**
 * Single product template.
 *
 * @package Dotkala
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="dk-page-head dk-page-head--product">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
	</div>
</div>

<div class="container dk-single-wrap">
	<?php
	while ( have_posts() ) :
		the_post();
		wc_get_template_part( 'content', 'single-product' );
	endwhile;
	?>
</div>

<?php
get_footer();
