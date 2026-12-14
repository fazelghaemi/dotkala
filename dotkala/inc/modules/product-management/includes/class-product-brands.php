<?php
/** Brand taxonomy discovery and scoped product queries. @package Rado_Product_Manager */
defined( 'ABSPATH' ) || exit;
final class OWPM_Brands {
	public static function sources() {
		$taxonomies = get_object_taxonomies( 'product', 'objects' );
		foreach ( array( 'product_cat', 'product_tag', 'product_type', 'product_visibility', 'product_shipping_class' ) as $excluded ) {
			unset( $taxonomies[ $excluded ] );
		}
		return $taxonomies;
	}
	public static function sanitize_source( $value ) {
		$value = sanitize_key( $value );
		return 'auto' === $value || isset( self::sources()[ $value ] ) ? $value : 'auto';
	}
	public static function source() {
		$sources = self::sources();
		$choice = get_option( 'owpm_brand_source', 'auto' );
		if ( 'auto' !== $choice ) {
			return isset( $sources[ $choice ] ) ? $choice : '';
		}
		$fallback = '';
		foreach ( array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand' ) as $candidate ) {
			if ( ! isset( $sources[ $candidate ] ) ) { continue; }
			if ( ! $fallback ) { $fallback = $candidate; }
			$count = wp_count_terms( array( 'taxonomy' => $candidate, 'hide_empty' => true ) );
			if ( ! is_wp_error( $count ) && $count > 0 ) { return $candidate; }
		}
		return $fallback;
	}
	public static function query( $args ) {
		add_filter( 'woocommerce_product_data_store_cpt_get_products_query', array( __CLASS__, 'filter_query' ), 20, 2 );
		try { return wc_get_products( $args ); }
		finally { remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', array( __CLASS__, 'filter_query' ), 20 ); }
	}
	public static function filter_query( $query, $vars ) {
		$term = absint( $vars['owpm_brand'] ?? 0 );
		if ( ! $term ) { return $query; }
		$source = self::source();
		$requested = sanitize_key( $vars['owpm_brand_taxonomy'] ?? '' );
		$existing = $source ? get_term( $term, $source ) : false;
		if ( ! $source || $requested !== $source || ! $existing || is_wp_error( $existing ) ) {
			$query['post__in'] = array( 0 );
			return $query;
		}
		$clause = array( 'taxonomy' => $source, 'field' => 'term_id', 'terms' => array( $term ), 'include_children' => true );
		$query['tax_query'] = empty( $query['tax_query'] ) ? array( $clause ) : array( 'relation' => 'AND', $query['tax_query'], $clause );
		return $query;
	}
}
