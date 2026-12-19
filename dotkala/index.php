<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Blog index.
 *
 * @package Dotkala
 */

get_header();

$dotkala_layout  = dotkala_option( 'blog_layout' );
$dotkala_heading = is_home() && ! is_front_page() ? get_the_title( (int) get_option( 'page_for_posts' ) ) : __( 'Latest articles', 'dotkala' );
?>
<div class="dk-page-head">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
		<h1 class="dk-page-head__title"><?php echo esc_html( $dotkala_heading ); ?></h1>
	</div>
</div>

<div class="container dk-layout">
	<div class="dk-content-area">
		<?php if ( have_posts() ) : ?>
			<div class="dk-posts dk-posts--<?php echo esc_attr( $dotkala_layout ); ?>">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content/content', get_post_type() );
				endwhile;
				?>
			</div>
			<?php dotkala_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content/content', 'none' ); ?>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
