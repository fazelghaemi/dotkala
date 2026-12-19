<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Empty state for archives and search.
 *
 * @package Dotkala
 */
?>
<section class="dk-empty-state">
	<h2><?php esc_html_e( 'Nothing found', 'dotkala' ); ?></h2>
	<?php if ( is_search() ) : ?>
		<p><?php esc_html_e( 'No results matched your search. Try different keywords.', 'dotkala' ); ?></p>
		<?php get_search_form(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'It looks like nothing was found here. Maybe try a search?', 'dotkala' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</section>
