<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Single post.
 *
 * @package Dotkala
 */

get_header();
if ( have_posts() ) {
	the_post();
	if ( dotkala_render_builder_location( 'post' ) ) { get_footer(); return; }
	rewind_posts();
}
?>
<div class="dk-page-head dk-page-head--post">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<h1 class="dk-page-head__title"><?php the_title(); ?></h1>
			<?php dotkala_post_meta(); ?>
			<?php
		endwhile;
		?>
	</div>
</div>

<div class="container dk-layout">
	<div class="dk-content-area">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'dk-entry' ); ?>>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="dk-entry__media">
						<?php the_post_thumbnail( 'dotkala-blog' ); ?>
					</figure>
				<?php endif; ?>

				<div class="entry-content">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<nav class="dk-page-links">',
							'after'  => '</nav>',
						)
					);
					?>
				</div>

				<?php if ( has_tag() ) : ?>
					<footer class="dk-entry__footer">
						<span class="dk-entry__tags-label"><?php esc_html_e( 'Tags:', 'dotkala' ); ?></span>
						<?php the_tags( '<span class="dk-tag">', '</span><span class="dk-tag">', '</span>' ); ?>
					</footer>
				<?php endif; ?>
			</article>

			<?php
			the_post_navigation(
				array(
					'prev_text' => '<span class="dk-nav-post__label">' . esc_html__( 'Previous', 'dotkala' ) . '</span><span class="dk-nav-post__title">%title</span>',
					'next_text' => '<span class="dk-nav-post__label">' . esc_html__( 'Next', 'dotkala' ) . '</span><span class="dk-nav-post__title">%title</span>',
					'class'     => 'dk-post-nav',
				)
			);

			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
		endwhile;
		?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
