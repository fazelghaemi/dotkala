<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Static page.
 *
 * @package Dotkala
 */

get_header();
?>
<?php if ( ! ( is_front_page() && 'builder' === get_post_meta( get_the_ID(), '_elementor_edit_mode', true ) ) ) : ?>
<div class="dk-page-head">
	<div class="container">
		<?php dotkala_breadcrumbs(); ?>
		<h1 class="dk-page-head__title"><?php the_title(); ?></h1>
	</div>
</div>
<?php endif; ?>

<div class="container dk-page-content">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'dk-entry' ); ?>>
			<?php if ( has_post_thumbnail() && ! is_page_template( 'page-templates/wishlist.php' ) ) : ?>
				<figure class="dk-entry__media"><?php the_post_thumbnail( 'dotkala-blog' ); ?></figure>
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
		</article>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</div>

<?php
get_footer();
