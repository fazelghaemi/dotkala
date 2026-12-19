<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Blog post card.
 *
 * @package Dotkala
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'dk-post-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="dk-post-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
			<?php the_post_thumbnail( 'dotkala-blog', array( 'loading' => 'lazy' ) ); ?>
		</a>
	<?php endif; ?>

	<div class="dk-post-card__body">
		<?php dotkala_post_meta(); ?>
		<h2 class="dk-post-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<div class="dk-post-card__excerpt"><?php the_excerpt(); ?></div>
		<a class="dk-post-card__more" href="<?php the_permalink(); ?>">
			<?php esc_html_e( 'Read more', 'dotkala' ); ?><?php echo dotkala_icon( 'chevron-right' ); ?>
		</a>
	</div>
</article>
