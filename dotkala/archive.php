<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Archive template.
 *
 * @package Dotkala
 */

get_header();
if ( dotkala_render_builder_location( 'post_archive' ) ) { get_footer(); return; }

$dotkala_layout = dotkala_option( 'blog_layout' );
?>
<div class="dk-page-head">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
		<h1 class="dk-page-head__title"><?php the_archive_title(); ?></h1>
		<?php the_archive_description( '<div class="dk-page-head__description">', '</div>' ); ?>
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
