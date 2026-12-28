<?php
defined( 'ABSPATH' ) || exit;
$terms = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'number' => 16 ) ) : array();
?>
<div class="container dk-market-header-main">
	<?php get_template_part( 'template-parts/header/mobile-toggle' ); ?>
	<?php get_template_part( 'template-parts/header/logo' ); ?>
	<form class="dk-market-header-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="dk-header-query"><?php esc_html_e( 'Search products…', 'dotkala' ); ?></label>
		<input id="dk-header-query" name="s" type="search" placeholder="<?php esc_attr_e( 'جست‌وجو در محصولات فروشگاه', 'dotkala' ); ?>" autocomplete="off" data-dk-header-search>
		<input type="hidden" name="post_type" value="product">
		<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'dotkala' ); ?>"><?php echo dotkala_icon( 'search' ); ?></button>
		<div class="dk-market-header-results" data-dk-header-results hidden aria-live="polite"></div>
	</form>
	<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?><a class="dk-market-address" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', '', wc_get_page_permalink( 'myaccount' ) ) ); ?>"><?php echo dotkala_icon( 'home' ); ?><span><?php esc_html_e( 'نشانی ارسال شما', 'dotkala' ); ?></span></a><?php endif; ?>
	<?php get_template_part( 'template-parts/header/actions' ); ?>
</div>
<div class="dk-market-header-bottom"><div class="container dk-market-header-nav">
	<div class="dk-market-category-menu">
		<button type="button" data-dk-market-categories aria-controls="dk-market-categories" aria-expanded="false"><?php echo dotkala_icon( 'menu' ); ?><?php esc_html_e( 'دسته‌بندی کالاها', 'dotkala' ); ?><?php echo dotkala_icon( 'chevron-down' ); ?></button>
		<div id="dk-market-categories" class="dk-market-category-panel" hidden>
		<?php if ( ! is_wp_error( $terms ) ) : foreach ( $terms as $term ) : $url = get_term_link( $term ); if ( is_wp_error( $url ) ) { continue; } ?>
			<a href="<?php echo esc_url( $url ); ?>"><?php echo dotkala_icon( 'grid' ); ?><?php echo esc_html( $term->name ); ?></a>
		<?php endforeach; endif; ?>
		</div>
	</div>
	<?php get_template_part( 'template-parts/header/nav' ); ?>
	<?php if ( dotkala_option( 'header_phone' ) ) : ?><a class="dk-market-phone" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', dotkala_option( 'header_phone' ) ) ); ?>"><?php echo dotkala_icon( 'phone' ); ?><bdi><?php echo esc_html( dotkala_option( 'header_phone' ) ); ?></bdi></a><?php endif; ?>
</div></div>
