<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Search results.
 *
 * @package Dotkala
 */

get_header();
if ( dotkala_render_builder_location( 'search' ) ) { get_footer(); return; }

$dotkala_layout = dotkala_option( 'blog_layout' );
?>
<div class="dk-page-head">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
		<h1 class="dk-page-head__title">
			<?php
			/* translators: %s: search query. */
			printf( esc_html__( 'Search results for “%s”', 'dotkala' ), esc_html( get_search_query() ) );
			?>
		</h1>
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
