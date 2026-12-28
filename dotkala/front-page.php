<?php
/** Storefront landing page, populated exclusively from the store catalog. @package Dotkala */
defined( 'ABSPATH' ) || exit;
// Preserve the page content and page builders when a static homepage is selected.
if ( ! is_home() ) {
	require get_template_directory() . '/page.php';
	return;
}
if ( ! class_exists( 'WooCommerce' ) ) {
	require get_template_directory() . '/index.php';
	return;
}
get_header();
$shop = wc_get_page_permalink( 'shop' );
?>
<main id="primary" class="dk-home container">
 <section class="dk-home-hero" aria-labelledby="dk-home-title">
  <div><p class="dk-home-eyebrow"><?php esc_html_e( 'فروشگاه آنلاین', 'dotkala' ); ?></p><h1 id="dk-home-title"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1><p><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p><a class="dk-btn dk-btn--primary" href="<?php echo esc_url( $shop ); ?>"><?php esc_html_e( 'مشاهده فروشگاه', 'dotkala' ); ?><span aria-hidden="true"> ←</span></a></div>
  <div class="dk-home-discover"><h2><?php esc_html_e( 'دنبال چه محصولی هستید؟', 'dotkala' ); ?></h2><?php get_product_search_form(); ?><p><?php esc_html_e( 'محصولات را جست‌وجو و پیش از خرید مقایسه کنید.', 'dotkala' ); ?></p></div>
 </section>
 <?php $categories = get_terms( array( 'taxonomy'=>'product_cat', 'hide_empty'=>true, 'number'=>8 ) ); if ( ! is_wp_error( $categories ) && $categories ) : ?>
 <section class="dk-home-section" aria-labelledby="dk-categories-title"><h2 id="dk-categories-title"><?php esc_html_e( 'خرید بر اساس دسته‌بندی', 'dotkala' ); ?></h2><div class="dk-home-categories">
 <?php foreach ( $categories as $category ) : $url=get_term_link($category); if(is_wp_error($url)) continue; ?><a href="<?php echo esc_url($url); ?>"><?php $image=get_term_meta($category->term_id,'thumbnail_id',true); if($image) echo wp_get_attachment_image($image,'thumbnail',false,array('alt'=>'')); ?><span><?php echo esc_html($category->name); ?></span><span aria-hidden="true">←</span></a><?php endforeach; ?>
 </div></section><?php endif; ?>
 <?php $collections=array( 'sale'=>array(__( 'پیشنهادهای ویژه', 'dotkala' ),'[sale_products limit="4" columns="4"]'), 'latest'=>array(__( 'تازه‌های فروشگاه', 'dotkala' ),'[products limit="8" columns="4" orderby="date" order="DESC"]') ); foreach($collections as $key=>$collection): $content=do_shortcode($collection[1]); if(false===strpos($content,'dk-card')) continue; ?>
 <section class="dk-home-section" aria-labelledby="dk-collection-<?php echo esc_attr($key); ?>"><div class="dk-home-heading"><h2 id="dk-collection-<?php echo esc_attr($key); ?>"><?php echo esc_html($collection[0]); ?></h2><a href="<?php echo esc_url($shop); ?>"><?php esc_html_e('مشاهده همه','dotkala'); ?> ←</a></div><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce shortcode output. ?></section>
 <?php endforeach; ?>
 <?php if ( ! wc_get_products(array('limit'=>1,'status'=>'publish','return'=>'ids')) ) : ?><section class="dk-home-empty"><h2><?php esc_html_e('فروشگاه در حال آماده‌سازی است','dotkala'); ?></h2><p><?php esc_html_e('محصولات پس از انتشار در این بخش نمایش داده می‌شوند.','dotkala'); ?></p></section><?php endif; ?>
</main>
<?php get_footer(); ?>
