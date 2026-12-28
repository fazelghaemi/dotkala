<?php
/**
 * Additional Dotkala store, account, and editorial Elementor widgets.
 *
 * @package Dotkala
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

function dotkala_elementor_library_widgets() {
	$shop = 'dotkala-shop';
	$product = 'dotkala-product';
	$account = 'dotkala-account';
	$content = 'dotkala-content';

	return array(
		array( 'name' => 'dotkala-current-post-results', 'title' => 'Current Archive and Search Results', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post_archive', 'component' => 'loop' ),
		array( 'name' => 'dotkala-shop-catalog', 'title' => 'Shop Catalog and Filters', 'icon' => 'dk-eicon dk-eicon-filter', 'category' => $shop, 'kind' => 'archive', 'component' => 'catalog' ),
		array( 'name' => 'dotkala-product-grid', 'title' => 'Product Grid', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'recent' ),
		array( 'name' => 'dotkala-product-carousel', 'title' => 'Product Carousel', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $shop, 'kind' => 'products', 'source' => 'recent', 'display' => 'carousel' ),
		array( 'name' => 'dotkala-featured-products', 'title' => 'Featured Products', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'featured' ),
		array( 'name' => 'dotkala-sale-products', 'title' => 'Sale Products', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'sale' ),
		array( 'name' => 'dotkala-best-sellers', 'title' => 'Best Sellers', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'popular' ),
		array( 'name' => 'dotkala-top-rated-products', 'title' => 'Top Rated Products', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'rated' ),
		array( 'name' => 'dotkala-category-products', 'title' => 'Products by Category', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'category' ),
		array( 'name' => 'dotkala-related-products', 'title' => 'Related Products', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'related' ),
		array( 'name' => 'dotkala-upsell-products', 'title' => 'Product Upsells', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'upsells' ),
		array( 'name' => 'dotkala-cross-sell-products', 'title' => 'Product Cross-Sells', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'products', 'source' => 'cross-sells' ),
		array( 'name' => 'dotkala-product-category-grid', 'title' => 'Product Category Grid', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'categories' ),
		array( 'name' => 'dotkala-product-category-carousel', 'title' => 'Product Category Carousel', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $shop, 'kind' => 'categories', 'display' => 'carousel' ),
		array( 'name' => 'dotkala-product-search', 'title' => 'Product Search', 'icon' => 'dk-eicon dk-eicon-search', 'category' => $shop, 'kind' => 'archive', 'component' => 'search' ),
		array( 'name' => 'dotkala-product-result-count', 'title' => 'Product Result Count', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $shop, 'kind' => 'archive', 'component' => 'result_count' ),
		array( 'name' => 'dotkala-product-sorting', 'title' => 'Product Sorting', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $shop, 'kind' => 'archive', 'component' => 'sorting' ),
		array( 'name' => 'dotkala-product-archive-title', 'title' => 'Product Archive Title', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $shop, 'kind' => 'archive', 'component' => 'title' ),
		array( 'name' => 'dotkala-product-archive-description', 'title' => 'Product Archive Description', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $shop, 'kind' => 'archive', 'component' => 'description' ),
		array( 'name' => 'dotkala-product-archive-grid', 'title' => 'Product Archive Grid', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $shop, 'kind' => 'archive', 'component' => 'loop' ),
		array( 'name' => 'dotkala-product-archive-pagination', 'title' => 'Product Archive Pagination', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $shop, 'kind' => 'archive', 'component' => 'pagination' ),
		array( 'name' => 'dotkala-product-category-filter', 'title' => 'Product Category Filter', 'icon' => 'dk-eicon dk-eicon-filter', 'category' => $shop, 'kind' => 'archive', 'component' => 'category_filter' ),
		array( 'name' => 'dotkala-product-price-filter', 'title' => 'Product Price Filter', 'icon' => 'dk-eicon dk-eicon-filter', 'category' => $shop, 'kind' => 'archive', 'component' => 'price_filter' ),

		array( 'name' => 'dotkala-product-breadcrumbs', 'title' => 'Product Breadcrumbs', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $product, 'kind' => 'product', 'component' => 'breadcrumbs' ),
		array( 'name' => 'dotkala-product-title', 'title' => 'Product Title', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $product, 'kind' => 'product', 'component' => 'title' ),
		array( 'name' => 'dotkala-product-image', 'title' => 'Product Image', 'icon' => 'dk-eicon dk-eicon-image', 'category' => $product, 'kind' => 'product', 'component' => 'image' ),
		array( 'name' => 'dotkala-product-price', 'title' => 'Product Price', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $product, 'kind' => 'product', 'component' => 'price' ),
		array( 'name' => 'dotkala-product-rating', 'title' => 'Product Rating', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $product, 'kind' => 'product', 'component' => 'rating' ),
		array( 'name' => 'dotkala-product-add-to-cart', 'title' => 'Product Add to Cart', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $product, 'kind' => 'product', 'component' => 'add_to_cart' ),
		array( 'name' => 'dotkala-product-short-description', 'title' => 'Product Short Description', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $product, 'kind' => 'product', 'component' => 'short_description' ),
		array( 'name' => 'dotkala-product-description', 'title' => 'Product Description', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $product, 'kind' => 'product', 'component' => 'description' ),
		array( 'name' => 'dotkala-product-sku', 'title' => 'Product SKU', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $product, 'kind' => 'product', 'component' => 'sku' ),
		array( 'name' => 'dotkala-product-stock-status', 'title' => 'Product Stock Status', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $product, 'kind' => 'product', 'component' => 'stock' ),
		array( 'name' => 'dotkala-product-meta', 'title' => 'Product Meta', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $product, 'kind' => 'product', 'component' => 'meta' ),
		array( 'name' => 'dotkala-product-reviews', 'title' => 'Product Reviews', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $product, 'kind' => 'product', 'component' => 'reviews' ),
		array( 'name' => 'dotkala-product-attributes', 'title' => 'Product Attributes', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $product, 'kind' => 'product', 'component' => 'attributes' ),
		array( 'name' => 'dotkala-product-sale-badge', 'title' => 'Product Sale Badge', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $product, 'kind' => 'product', 'component' => 'sale_badge' ),
		array( 'name' => 'dotkala-product-wishlist', 'title' => 'Product Wishlist Button', 'icon' => 'dk-eicon dk-eicon-heart', 'category' => $product, 'kind' => 'product', 'component' => 'wishlist' ),
		array( 'name' => 'dotkala-product-compare', 'title' => 'Product Compare Button', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $product, 'kind' => 'product', 'component' => 'compare' ),
		array( 'name' => 'dotkala-product-trust-badges', 'title' => 'Product Trust Badges', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $product, 'kind' => 'product', 'component' => 'trust_badges' ),

		array( 'name' => 'dotkala-account-navigation', 'title' => 'Account Navigation', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $account, 'kind' => 'account', 'component' => 'navigation' ),
		array( 'name' => 'dotkala-account-dashboard', 'title' => 'Account Dashboard', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $account, 'kind' => 'account', 'component' => 'dashboard' ),
		array( 'name' => 'dotkala-account-content', 'title' => 'Account Content', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $account, 'kind' => 'account', 'component' => 'content' ),
		array( 'name' => 'dotkala-account-login', 'title' => 'Account Login Form', 'icon' => 'dk-eicon dk-eicon-user', 'category' => $account, 'kind' => 'account', 'component' => 'login' ),
		array( 'name' => 'dotkala-account-orders', 'title' => 'Account Orders', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $account, 'kind' => 'account', 'component' => 'orders' ),
		array( 'name' => 'dotkala-account-downloads', 'title' => 'Account Downloads', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $account, 'kind' => 'account', 'component' => 'downloads' ),
		array( 'name' => 'dotkala-account-addresses', 'title' => 'Account Addresses', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $account, 'kind' => 'account', 'component' => 'addresses' ),
		array( 'name' => 'dotkala-account-details', 'title' => 'Account Details', 'icon' => 'dk-eicon dk-eicon-user', 'category' => $account, 'kind' => 'account', 'component' => 'details' ),
		array( 'name' => 'dotkala-cart', 'title' => 'Cart', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $account, 'kind' => 'account', 'component' => 'cart' ),
		array( 'name' => 'dotkala-mini-cart', 'title' => 'Mini Cart', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $account, 'kind' => 'account', 'component' => 'mini_cart' ),
		array( 'name' => 'dotkala-checkout', 'title' => 'Checkout', 'icon' => 'dk-eicon dk-eicon-cart', 'category' => $account, 'kind' => 'account', 'component' => 'checkout' ),

		array( 'name' => 'dotkala-blog-post-grid', 'title' => 'Blog Posts Grid', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'posts', 'source' => 'recent', 'display' => 'grid' ),
		array( 'name' => 'dotkala-blog-post-list', 'title' => 'Blog Posts List', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'posts', 'source' => 'recent', 'display' => 'list' ),
		array( 'name' => 'dotkala-latest-posts', 'title' => 'Latest Posts', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'posts', 'source' => 'recent', 'display' => 'carousel' ),
		array( 'name' => 'dotkala-featured-posts', 'title' => 'Featured Posts', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'posts', 'source' => 'featured', 'display' => 'grid' ),
		array( 'name' => 'dotkala-related-posts', 'title' => 'Related Posts', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'posts', 'source' => 'related', 'display' => 'grid' ),
		array( 'name' => 'dotkala-blog-categories', 'title' => 'Blog Categories', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post_categories' ),
		array( 'name' => 'dotkala-blog-archive-title', 'title' => 'Blog Archive Title', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $content, 'kind' => 'post_archive', 'component' => 'title' ),
		array( 'name' => 'dotkala-blog-archive-description', 'title' => 'Blog Archive Description', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post_archive', 'component' => 'description' ),
		array( 'name' => 'dotkala-post-title', 'title' => 'Post Title', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post', 'component' => 'title' ),
		array( 'name' => 'dotkala-post-featured-image', 'title' => 'Post Featured Image', 'icon' => 'dk-eicon dk-eicon-image', 'category' => $content, 'kind' => 'post', 'component' => 'image' ),
		array( 'name' => 'dotkala-post-content', 'title' => 'Post Content', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post', 'component' => 'content' ),
		array( 'name' => 'dotkala-post-excerpt', 'title' => 'Post Excerpt', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post', 'component' => 'excerpt' ),
		array( 'name' => 'dotkala-post-meta', 'title' => 'Post Meta', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post', 'component' => 'meta' ),
		array( 'name' => 'dotkala-post-author', 'title' => 'Post Author Bio', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $content, 'kind' => 'post', 'component' => 'author' ),
		array( 'name' => 'dotkala-post-navigation', 'title' => 'Post Navigation', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post', 'component' => 'navigation' ),
		array( 'name' => 'dotkala-post-comments', 'title' => 'Post Comments', 'icon' => 'dk-eicon dk-eicon-document', 'category' => $content, 'kind' => 'post', 'component' => 'comments' ),
		array( 'name' => 'dotkala-blog-search', 'title' => 'Blog Search Form', 'icon' => 'dk-eicon dk-eicon-search', 'category' => $content, 'kind' => 'post', 'component' => 'search' ),
		array( 'name' => 'dotkala-blog-pagination', 'title' => 'Blog Pagination', 'icon' => 'dk-eicon dk-eicon-grid', 'category' => $content, 'kind' => 'post', 'component' => 'pagination' ),
	);
}

function dotkala_elementor_post_category_options() {
	static $options = null;
	if ( null !== $options ) {
		return $options;
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => false,
			'number'     => 200,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $terms ) ) {
		$options = array();
		return $options;
	}

	$options = array();
	foreach ( $terms as $term ) {
		$options[ (string) $term->term_id ] = $term->name;
	}

	return $options;
}

function dotkala_elementor_render_product_cards( $products, $columns, $card_style = '' ) {
	$previous_card_style = $GLOBALS['dotkala_card_style'] ?? null;
	if ( isset( dotkala_card_style_choices()[$card_style] ) ) { $GLOBALS['dotkala_card_style'] = $card_style; }
	$had_post         = array_key_exists( 'post', $GLOBALS );
	$previous_post    = $GLOBALS['post'] ?? null;
	$had_product      = array_key_exists( 'product', $GLOBALS );
	$previous_product = $GLOBALS['product'] ?? null;
	$previous_columns = wc_get_loop_prop( 'columns', 4 );
	wc_set_loop_prop( 'columns', $columns );

	try {
		foreach ( $products as $product ) {
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$product_post = get_post( $product->get_id() );
			if ( ! $product_post instanceof WP_Post ) {
				continue;
			}
			$GLOBALS['post'] = $product_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $product_post );
			wc_setup_product_data( $product_post );
			wc_get_template_part( 'content', 'product' );
		}
	} finally {
		if ( null !== $previous_card_style ) { $GLOBALS['dotkala_card_style'] = $previous_card_style; } else { unset( $GLOBALS['dotkala_card_style'] ); }
		wp_reset_postdata();
		if ( $had_post ) {
			$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			if ( $previous_post instanceof WP_Post ) {
				setup_postdata( $previous_post );
			}
		} else {
			unset( $GLOBALS['post'] );
		}
		if ( $had_product ) {
			$GLOBALS['product'] = $previous_product;
		} else {
			unset( $GLOBALS['product'] );
		}
		wc_set_loop_prop( 'columns', $previous_columns );
	}
}

class Dotkala_Elementor_Library_Widget extends Widget_Base {
	private $dotkala_widget_config;

	public function __construct( $data = array(), $args = null ) {
		// Registration supplies a catalog entry. Elementor creates document instances
		// with its standard ($data, $args) signature, not that catalog entry.
		if ( isset( $data['name'], $data['kind'] ) ) {
			$this->dotkala_widget_config = $data;
			$data = array();
			$args = null;
		} else {
			$name = $data['widgetType'] ?? ( $args['widget_name'] ?? '' );
			foreach ( dotkala_elementor_library_widgets() as $config ) {
				if ( $config['name'] === $name ) {
					$this->dotkala_widget_config = $config;
					break;
				}
			}
			if ( ! $this->dotkala_widget_config ) {
				throw new InvalidArgumentException( 'Unknown Dotkala Elementor widget.' );
			}
		}
		parent::__construct( $data, $args );
	}

	public function get_name() {
		return $this->dotkala_widget_config['name'];
	}

	public function get_title() {
		return esc_html__( $this->dotkala_widget_config['title'], 'dotkala' );
	}

	public function get_icon() {
		return $this->dotkala_widget_config['icon'];
	}

	public function get_categories() {
		return array( $this->dotkala_widget_config['category'] );
	}

	public function get_keywords() {
		return array( 'dotkala', 'woocommerce', 'store', 'blog', 'account' );
	}

	public function get_style_depends() {
		return array( 'dotkala-elementor-widgets' );
	}

	protected function register_controls() {
		if ( ! in_array( $this->dotkala_widget_config['kind'], array( 'products', 'categories', 'posts' ), true ) ) {
			return;
		}

		$this->start_controls_section(
			'content_section',
			array(
				'label' => esc_html__( 'Content', 'dotkala' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);
		$this->add_control(
			'heading',
			array(
				'label'       => esc_html__( 'Heading', 'dotkala' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'description',
			array(
				'label'   => esc_html__( 'Description', 'dotkala' ),
				'type'    => Controls_Manager::TEXTAREA,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => esc_html__( 'Items to show', 'dotkala' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => 12,
				'step'    => 1,
			)
		);

		if ( 'products' === $this->dotkala_widget_config['kind'] && 'category' === $this->dotkala_widget_config['source'] ) {
			$this->add_control(
				'category',
				array(
					'label'       => esc_html__( 'Product category', 'dotkala' ),
					'type'        => Controls_Manager::SELECT2,
					'options'     => dotkala_elementor_product_category_options(),
					'label_block' => true,
				)
			);
		}

		if ( 'posts' === $this->dotkala_widget_config['kind'] ) {
			$this->add_control(
				'post_category',
				array(
					'label'       => esc_html__( 'Post category', 'dotkala' ),
					'type'        => Controls_Manager::SELECT2,
					'options'     => dotkala_elementor_post_category_options(),
					'label_block' => true,
				)
			);
			$this->add_control(
				'orderby',
				array(
					'label'   => esc_html__( 'Order by', 'dotkala' ),
					'type'    => Controls_Manager::SELECT,
					'default' => 'date',
					'options' => array(
						'date'          => esc_html__( 'Date', 'dotkala' ),
						'title'         => esc_html__( 'Title', 'dotkala' ),
						'modified'      => esc_html__( 'Last modified', 'dotkala' ),
						'comment_count' => esc_html__( 'Comment count', 'dotkala' ),
					),
				)
			);
			$this->add_control(
				'order',
				array(
					'label'   => esc_html__( 'Order', 'dotkala' ),
					'type'    => Controls_Manager::SELECT,
					'default' => 'DESC',
					'options' => array(
						'ASC'  => esc_html__( 'Ascending', 'dotkala' ),
						'DESC' => esc_html__( 'Descending', 'dotkala' ),
					),
				)
			);
		}

		if ( in_array( $this->dotkala_widget_config['kind'], array( 'products', 'categories', 'posts' ), true ) ) {
			$this->add_responsive_control(
				'columns',
				array(
					'label'          => esc_html__( 'Columns', 'dotkala' ),
					'type'           => Controls_Manager::NUMBER,
					'default' => 'products' === $this->dotkala_widget_config['kind'] ? 4 : ( 'categories' === $this->dotkala_widget_config['kind'] ? 5 : 3 ),
					'tablet_default' => 2,
					'mobile_default' => 1,
					'min'            => 1,
					'max'            => 6,
					'selectors'      => array(
						'{{WRAPPER}} .dk-e-library-products'   => '--dk-e-product-columns: {{VALUE}};',
						'{{WRAPPER}} .dk-e-library-categories' => '--dk-e-category-columns: {{VALUE}};',
						'{{WRAPPER}} .dk-e-library-posts'      => '--dk-e-post-columns: {{VALUE}};',
					),
				)
			);
		}
		$this->end_controls_section();

		if ( in_array( $this->dotkala_widget_config['kind'], array( 'products', 'categories', 'posts' ), true ) ) {
			$this->start_controls_section(
				'style_section',
				array(
					'label' => esc_html__( 'Style', 'dotkala' ),
					'tab'   => Controls_Manager::TAB_STYLE,
				)
			);
			$this->add_responsive_control(
				'grid_gap',
				array(
					'label'      => esc_html__( 'Gap', 'dotkala' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => 8, 'max' => 48, 'step' => 2 ) ),
					'default'    => array( 'unit' => 'px', 'size' => 20 ),
					'selectors'  => array(
						'{{WRAPPER}} .dk-e-library-products'   => 'gap: {{SIZE}}{{UNIT}};',
						'{{WRAPPER}} .dk-e-library-categories' => 'gap: {{SIZE}}{{UNIT}};',
						'{{WRAPPER}} .dk-e-library-posts'      => 'gap: {{SIZE}}{{UNIT}};',
					),
				)
			);
			$this->add_control(
				'heading_color',
				array(
					'label'     => esc_html__( 'Heading color', 'dotkala' ),
					'type'      => Controls_Manager::COLOR,
					'selectors' => array(
						'{{WRAPPER}} .dk-e-section__title' => 'color: {{VALUE}};',
					),
				)
			);
			$this->add_group_control(
				Group_Control_Typography::get_type(),
				array(
					'name'     => 'section_heading_typography',
					'label'    => esc_html__( 'Heading typography', 'dotkala' ),
					'selector' => '{{WRAPPER}} .dk-e-section__title',
				)
			);
			$this->end_controls_section();
		}
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		switch ( $this->dotkala_widget_config['kind'] ) {
			case 'products':
				$this->render_products( $settings );
				break;
			case 'categories':
				$this->render_categories( $settings );
				break;
			case 'product':
				$this->render_product_component( $this->dotkala_widget_config['component'] );
				break;
			case 'archive':
				$this->render_product_archive_component( $this->dotkala_widget_config['component'] );
				break;
			case 'account':
				$this->render_account_component( $this->dotkala_widget_config['component'] );
				break;
			case 'posts':
				$this->render_posts( $settings );
				break;
			case 'post_categories':
				$this->render_post_categories( $settings );
				break;
			case 'post_archive':
				$this->render_post_archive_component( $this->dotkala_widget_config['component'] );
				break;
			case 'post':
				$this->render_post_component( $this->dotkala_widget_config['component'] );
				break;
		}
	}

	private function render_products( $settings ) {
		$source = $this->dotkala_widget_config['source'];
		$limit  = min( 12, max( 1, absint( $settings['limit'] ?? 8 ) ) );
		$products = array();

		switch ( $source ) {
			case 'featured':
				$products = wc_get_products( array( 'status' => 'publish', 'featured' => true, 'limit' => $limit, 'orderby' => 'date', 'order' => 'DESC' ) );
				break;
			case 'sale':
				$products = wc_get_products( array( 'status' => 'publish', 'on_sale' => true, 'limit' => $limit, 'orderby' => 'date', 'order' => 'DESC' ) );
				break;
			case 'popular':
				$products = wc_get_products( array( 'status' => 'publish', 'limit' => $limit, 'orderby' => 'popularity', 'order' => 'DESC' ) );
				break;
			case 'rated':
				$products = wc_get_products( array( 'status' => 'publish', 'limit' => $limit, 'orderby' => 'rating', 'order' => 'DESC' ) );
				break;
			case 'category':
				$term = get_term( absint( $settings['category'] ?? 0 ), 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$products = wc_get_products( array( 'status' => 'publish', 'category' => array( $term->slug ), 'limit' => $limit, 'orderby' => 'date', 'order' => 'DESC' ) );
				}
				break;
			case 'related':
				$product_id = get_the_ID();
				if ( $product_id && 'product' === get_post_type( $product_id ) ) {
					$ids = wc_get_related_products( $product_id, $limit );
					$products = $ids ? wc_get_products( array( 'status' => 'publish', 'include' => $ids, 'limit' => $limit, 'orderby' => 'include' ) ) : array();
				}
				break;
			case 'upsells':
				$product = dotkala_elementor_current_product();
				$ids = $product ? $product->get_upsell_ids() : array();
				$products = $ids ? wc_get_products( array( 'status' => 'publish', 'include' => $ids, 'limit' => $limit, 'orderby' => 'include' ) ) : array();
				break;
			case 'cross-sells':
				$cart = function_exists( 'WC' ) ? WC()->cart : null;
				$ids  = $cart ? $cart->get_cross_sells() : array();
				$products = $ids ? wc_get_products( array( 'status' => 'publish', 'include' => $ids, 'limit' => $limit, 'orderby' => 'include' ) ) : array();
				break;
			default:
				$products = wc_get_products( array( 'status' => 'publish', 'limit' => $limit, 'orderby' => 'date', 'order' => 'DESC' ) );
				break;
		}

		if ( empty( $products ) ) {
			echo '<p class="dk-e-empty">' . esc_html__( 'No products found.', 'dotkala' ) . '</p>';
			return;
		}

		$carousel  = 'carousel' === ( $this->dotkala_widget_config['display'] ?? '' );
		$heading_id = 'dk-e-library-heading-' . esc_attr( $this->get_id() );
		$heading    = trim( (string) ( $settings['heading'] ?? '' ) );
		$description = trim( (string) ( $settings['description'] ?? '' ) );
		?>
		<section class="dk-e-section dk-e-products">
			<?php $this->render_section_heading( $heading, $description, $heading_id ); ?>
			<ul class="products dk-products dk-e-library-products dk-e-products__grid<?php echo $carousel ? ' dk-e-products__grid--carousel' : ''; ?>" <?php echo $heading ? 'aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
				<?php dotkala_elementor_render_product_cards( $products, min( 6, max( 1, absint( $settings['columns'] ?? 4 ) ) ) ); ?>
			</ul>
		</section>
		<?php
	}

	private function render_categories( $settings ) {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return;
		}
		$limit = min( 16, max( 1, absint( $settings['limit'] ?? 8 ) ) );
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'number'     => $limit,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			if ( dotkala_elementor_is_edit_mode() ) {
				echo '<p class="dk-e-empty">' . esc_html__( 'No product categories were found.', 'dotkala' ) . '</p>';
			}
			return;
		}
		$carousel   = 'carousel' === ( $this->dotkala_widget_config['display'] ?? '' );
		$heading_id = 'dk-e-library-heading-' . esc_attr( $this->get_id() );
		$heading    = trim( (string) ( $settings['heading'] ?? '' ) );
		?>
		<section class="dk-e-section dk-e-categories">
			<?php $this->render_section_heading( $heading, '', $heading_id ); ?>
			<div class="dk-e-category-grid dk-e-library-categories<?php echo $carousel ? ' dk-e-category-grid--carousel' : ''; ?>" <?php echo $heading ? 'aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
				<?php foreach ( $terms as $term ) : ?>
					<?php
					$link = get_term_link( $term );
					if ( is_wp_error( $link ) ) {
						continue;
					}
					$image_id = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
					?>
					<a class="dk-e-category-card" href="<?php echo esc_url( $link ); ?>">
						<span class="dk-e-category-card__media">
							<?php if ( $image_id ) : ?>
								<?php echo wp_get_attachment_image( $image_id, 'woocommerce_thumbnail', false, array( 'class' => 'dk-e-category-card__image', 'alt' => '', 'loading' => 'lazy', 'aria-hidden' => 'true' ) ); ?>
							<?php else : ?>
								<span class="dk-e-category-card__placeholder" aria-hidden="true"><span></span></span>
							<?php endif; ?>
						</span>
						<span class="dk-e-category-card__title"><?php echo esc_html( $term->name ); ?></span>
						<span class="dk-e-category-card__count"><?php printf( esc_html__( '%s products', 'dotkala' ), esc_html( number_format_i18n( $term->count ) ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}

	private function render_product_component( $component ) {
		$product = dotkala_elementor_current_product();
		if ( ! $product ) {
			if ( dotkala_elementor_is_edit_mode() ) {
				echo '<p class="dk-e-empty">' . esc_html__( 'This widget needs a WooCommerce product context.', 'dotkala' ) . '</p>';
			}
			return;
		}

		$had_post         = array_key_exists( 'post', $GLOBALS );
		$previous_post    = $GLOBALS['post'] ?? null;
		$had_product      = array_key_exists( 'product', $GLOBALS );
		$previous_product = $GLOBALS['product'] ?? null;
		$product_post     = get_post( $product->get_id() );
		if ( $product_post instanceof WP_Post ) {
			$GLOBALS['post'] = $product_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $product_post );
		}
		$GLOBALS['product'] = $product;

		try {
			echo '<div class="dk-e-single-component dk-e-single-component--' . esc_attr( $component ) . '">';
			switch ( $component ) {
				case 'breadcrumbs':
					woocommerce_breadcrumb();
					break;
				case 'title':
					woocommerce_template_single_title();
					break;
				case 'image':
					echo wp_kses_post( $product->get_image( 'woocommerce_single' ) );
					break;
				case 'price':
					woocommerce_template_single_price();
					break;
				case 'rating':
					woocommerce_template_single_rating();
					break;
				case 'add_to_cart':
					woocommerce_template_single_add_to_cart();
					break;
				case 'short_description':
					woocommerce_template_single_excerpt();
					break;
				case 'description':
					the_content();
					break;
				case 'sku':
					if ( wc_product_sku_enabled() && $product->get_sku() ) {
						echo '<span class="sku_wrapper">' . esc_html__( 'SKU:', 'dotkala' ) . ' <span class="sku">' . esc_html( $product->get_sku() ) . '</span></span>';
					}
					break;
				case 'stock':
					echo wp_kses_post( wc_get_stock_html( $product ) );
					break;
				case 'meta':
					woocommerce_template_single_meta();
					break;
				case 'reviews':
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					break;
				case 'attributes':
					wc_display_product_attributes( $product );
					break;
				case 'sale_badge':
					woocommerce_show_product_sale_flash();
					break;
				case 'wishlist':
					echo dotkala_wishlist_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					break;
				case 'compare':
					echo dotkala_compare_button( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					break;
				case 'trust_badges':
					if ( function_exists( 'dotkala_trust_badges' ) ) {
						dotkala_trust_badges();
					}
					break;
			}
			echo '</div>';
		} finally {
			wp_reset_postdata();
			if ( $had_post ) {
				$GLOBALS['post'] = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				if ( $previous_post instanceof WP_Post ) {
					setup_postdata( $previous_post );
				}
			} else {
				unset( $GLOBALS['post'] );
			}
			if ( $had_product ) {
				$GLOBALS['product'] = $previous_product;
			} else {
				unset( $GLOBALS['product'] );
			}
		}
	}

	private function render_product_archive_component( $component ) {
		switch ( $component ) {
			case 'catalog':
				get_template_part( 'template-parts/shop/builder-catalog' );
				break;
			case 'search':
				get_product_search_form();
				break;
			case 'result_count':
				woocommerce_result_count();
				break;
			case 'sorting':
				woocommerce_catalog_ordering();
				break;
			case 'title':
				echo '<h1 class="dk-page-head__title">' . esc_html( woocommerce_page_title( false ) ) . '</h1>';
				break;
			case 'description':
				do_action( 'woocommerce_archive_description' );
				break;
			case 'loop':
				$this->render_product_archive_loop();
				break;
			case 'pagination':
				global $wp_query;
				if ( $wp_query instanceof WP_Query ) {
					echo dotkala_shop_pagination_html( (int) $wp_query->max_num_pages, max( 1, (int) get_query_var( 'paged' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				break;
			case 'category_filter':
				if ( class_exists( 'WC_Widget_Product_Categories' ) ) {
					the_widget( 'WC_Widget_Product_Categories', array( 'title' => '', 'dropdown' => 0, 'hierarchical' => 1, 'hide_empty' => 1 ) );
				}
				break;
			case 'price_filter':
				if ( class_exists( 'WC_Widget_Price_Filter' ) ) {
					the_widget( 'WC_Widget_Price_Filter', array( 'title' => '' ) );
				}
				break;
		}
	}

	private function render_product_archive_loop() {
		global $wp_query;

		if ( ! $wp_query instanceof WP_Query ) {
			return;
		}
		$products = array();
		foreach ( (array) $wp_query->posts as $post ) {
			if ( $post instanceof WP_Post && 'product' === $post->post_type ) {
				$product = wc_get_product( $post );
				if ( $product instanceof WC_Product ) {
					$products[] = $product;
				}
			}
		}
		if ( empty( $products ) ) {
			if ( dotkala_elementor_is_edit_mode() ) {
				echo '<p class="dk-e-empty">' . esc_html__( 'No products found.', 'dotkala' ) . '</p>';
			}
			return;
		}

		echo '<ul class="products dk-products dk-e-library-products dk-e-products__grid">';
		dotkala_elementor_render_product_cards( $products, dotkala_loop_columns() );
		echo '</ul>';
	}

	private function render_account_component( $component ) {
		echo '<div class="dk-e-account-component dk-e-account-component--' . esc_attr( $component ) . '">';
		switch ( $component ) {
			case 'navigation':
				woocommerce_account_navigation();
				break;
			case 'dashboard':
				if ( is_user_logged_in() ) {
					woocommerce_account_dashboard();
				} else {
					woocommerce_login_form();
				}
				break;
			case 'content':
				woocommerce_account_content();
				break;
			case 'login':
				if ( ! is_user_logged_in() ) {
					woocommerce_login_form();
				}
				break;
			case 'orders':
				if ( is_user_logged_in() ) {
					do_action( 'woocommerce_account_orders_endpoint', max( 1, absint( get_query_var( 'orders', 1 ) ) ) );
				}
				break;
			case 'downloads':
				if ( is_user_logged_in() ) {
					do_action( 'woocommerce_account_downloads_endpoint' );
				}
				break;
			case 'addresses':
				if ( is_user_logged_in() ) {
					do_action( 'woocommerce_account_edit-address_endpoint', sanitize_key( get_query_var( 'edit-address', '' ) ) );
				}
				break;
			case 'details':
				if ( is_user_logged_in() ) {
					do_action( 'woocommerce_account_edit-account_endpoint' );
				}
				break;
			case 'cart':
				dotkala_elementor_commerce_content( 'cart' );
				break;
			case 'mini_cart':
				echo '<div class="widget_shopping_cart_content dk-e-mini-cart">';
				woocommerce_mini_cart();
				echo '</div>';
				break;
			case 'checkout':
				dotkala_elementor_commerce_content( 'checkout' );
				break;
		}
		echo '</div>';
	}

	private function render_posts( $settings ) {
		$limit = min( 12, max( 1, absint( $settings['limit'] ?? 6 ) ) );
		$args  = array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => $limit,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);
		$selected_category = absint( $settings['post_category'] ?? 0 );
		if ( $selected_category ) {
			$args['cat'] = $selected_category;
		}
		$orderby = sanitize_key( $settings['orderby'] ?? 'date' );
		$args['orderby'] = in_array( $orderby, array( 'date', 'title', 'modified', 'comment_count' ), true ) ? $orderby : 'date';
		$args['order'] = 'ASC' === strtoupper( $settings['order'] ?? 'DESC' ) ? 'ASC' : 'DESC';
		switch ( $this->dotkala_widget_config['source'] ) {
			case 'featured':
				$sticky = array_slice( array_map( 'absint', (array) get_option( 'sticky_posts', array() ) ), 0, 100 );
				if ( empty( $sticky ) ) {
					if ( dotkala_elementor_is_edit_mode() ) {
						echo '<p class="dk-e-empty">' . esc_html__( 'No featured posts were found.', 'dotkala' ) . '</p>';
					}
					return;
				}
				$args['post__in'] = $sticky;
				$args['orderby']  = 'post__in';
				break;
			case 'related':
				$post_id   = get_the_ID();
				$categories = $post_id ? wp_get_post_categories( $post_id ) : array();
				if ( ! $categories ) {
					return;
				}
				$args['category__in'] = array_map( 'absint', $categories );
				$args['post__not_in'] = array( absint( $post_id ) );
				break;
			default:
				break;
		}

		$posts = new WP_Query( $args );
		if ( ! $posts->have_posts() ) {
			if ( dotkala_elementor_is_edit_mode() ) {
				echo '<p class="dk-e-empty">' . esc_html__( 'No posts were found.', 'dotkala' ) . '</p>';
			}
			return;
		}

		$display    = in_array( $this->dotkala_widget_config['display'] ?? '', array( 'grid', 'list', 'carousel' ), true ) ? $this->dotkala_widget_config['display'] : 'grid';
		$heading_id = 'dk-e-library-heading-' . esc_attr( $this->get_id() );
		$heading    = trim( (string) ( $settings['heading'] ?? '' ) );
		$description = trim( (string) ( $settings['description'] ?? '' ) );
		?>
		<section class="dk-e-section dk-e-posts">
			<?php $this->render_section_heading( $heading, $description, $heading_id ); ?>
			<div class="dk-posts dk-posts--<?php echo esc_attr( 'carousel' === $display ? 'grid' : $display ); ?> dk-e-posts__items dk-e-library-posts<?php echo 'carousel' === $display ? ' dk-e-posts__items--carousel' : ''; ?>" <?php echo $heading ? 'aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
				<?php
				while ( $posts->have_posts() ) :
					$posts->the_post();
					get_template_part( 'template-parts/content/content', get_post_type() );
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
	}

	private function render_post_categories( $settings ) {
		$limit = min( 16, max( 1, absint( $settings['limit'] ?? 12 ) ) );
		$terms = get_categories( array( 'hide_empty' => true, 'number' => $limit, 'orderby' => 'name', 'order' => 'ASC' ) );
		if ( empty( $terms ) ) {
			return;
		}
		$heading_id = 'dk-e-library-heading-' . esc_attr( $this->get_id() );
		$heading    = trim( (string) ( $settings['heading'] ?? '' ) );
		?>
		<section class="dk-e-section dk-e-blog-categories">
			<?php $this->render_section_heading( $heading, '', $heading_id ); ?>
			<ul class="dk-e-blog-categories__list" <?php echo $heading ? 'aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
				<?php foreach ( $terms as $term ) : ?>
					<li><a href="<?php echo esc_url( get_category_link( $term->term_id ) ); ?>"><?php echo esc_html( $term->name ); ?><span><?php echo esc_html( number_format_i18n( $term->count ) ); ?></span></a></li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	private function render_post_archive_component( $component ) {
		if ( 'loop' === $component ) {
			global $wp_query;
			if ( ! $wp_query instanceof WP_Query || ! ( is_archive() || is_search() || is_home() ) ) {
				if ( dotkala_elementor_is_edit_mode() ) { echo '<p class="dk-e-empty">' . esc_html__( 'This widget needs an archive or search context.', 'dotkala' ) . '</p>'; }
				return;
			}
			if ( empty( $wp_query->posts ) ) { get_template_part( 'template-parts/content/content', 'none' ); return; }
			$had_post = isset( $GLOBALS['post'] );
			$previous_post = $GLOBALS['post'] ?? null;
			$layout = 'list' === dotkala_option( 'blog_layout' ) ? 'list' : 'grid';
			echo '<div class="dk-posts dk-posts--' . esc_attr( $layout ) . '" data-dk-current-results>';
			try {
				foreach ( $wp_query->posts as $item ) {
					if ( ! $item instanceof WP_Post ) { continue; }
					$GLOBALS['post'] = $item;
					setup_postdata( $item );
					get_template_part( 'template-parts/content/content', $item->post_type );
				}
			} finally {
				wp_reset_postdata();
				if ( $had_post ) { $GLOBALS['post'] = $previous_post; setup_postdata( $previous_post ); } else { unset( $GLOBALS['post'] ); }
			}
			echo '</div>';
			return;
		}
		if ( 'title' === $component ) {
			$title = is_search() ? sprintf( __( 'Search results for “%s”', 'dotkala' ), get_search_query( false ) ) : get_the_archive_title();
			if ( $title ) {
				echo '<h1 class="dk-page-head__title">' . ( is_search() ? esc_html( $title ) : wp_kses_post( $title ) ) . '</h1>';
			}
			return;
		}
		$description = get_the_archive_description();
		if ( $description ) {
			echo '<div class="dk-page-head__description">' . wp_kses_post( $description ) . '</div>';
		}
	}

	private function render_post_component( $component ) {
		if ( 'search' === $component ) {
			get_search_form();
			return;
		}
		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return;
		}
		switch ( $component ) {
			case 'title':
				the_title( '<h1 class="dk-page-head__title">', '</h1>' );
				break;
			case 'image':
				if ( has_post_thumbnail( $post_id ) ) {
					echo '<figure class="dk-entry__media">' . get_the_post_thumbnail( $post_id, 'dotkala-blog', array( 'loading' => 'eager' ) ) . '</figure>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				break;
			case 'content':
				echo '<div class="entry-content">';
				the_content();
				echo '</div>';
				break;
			case 'excerpt':
				echo '<div class="dk-post-card__excerpt">';
				the_excerpt();
				echo '</div>';
				break;
			case 'meta':
				dotkala_post_meta();
				break;
			case 'author':
				$this->render_post_author();
				break;
			case 'navigation':
				the_post_navigation(
					array(
						'prev_text' => '<span class="dk-nav-post__label">' . esc_html__( 'Previous', 'dotkala' ) . '</span><span class="dk-nav-post__title">%title</span>',
						'next_text' => '<span class="dk-nav-post__label">' . esc_html__( 'Next', 'dotkala' ) . '</span><span class="dk-nav-post__title">%title</span>',
						'class'     => 'dk-post-nav',
					)
				);
				break;
			case 'comments':
				if ( comments_open( $post_id ) || get_comments_number( $post_id ) ) {
					comments_template();
				}
				break;
			case 'pagination':
				dotkala_pagination();
				break;
		}
	}

	private function render_post_author() {
		$author_id = absint( get_the_author_meta( 'ID' ) );
		$name      = get_the_author_meta( 'display_name', $author_id );
		$bio       = get_the_author_meta( 'description', $author_id );
		?>
		<aside class="dk-e-author">
			<?php echo get_avatar( $author_id, 72, '', $name, array( 'class' => 'dk-e-author__avatar', 'loading' => 'lazy' ) ); ?>
			<div>
				<p class="dk-e-author__name"><?php echo esc_html( $name ); ?></p>
				<?php if ( $bio ) : ?>
					<div class="dk-e-author__bio"><?php echo wp_kses_post( wpautop( $bio ) ); ?></div>
				<?php endif; ?>
			</div>
		</aside>
		<?php
	}

	private function render_section_heading( $heading, $description, $heading_id ) {
		if ( ! $heading && ! $description ) {
			return;
		}
		?>
		<header class="dk-e-section__header">
			<div>
				<?php if ( $heading ) : ?>
					<h2 class="dk-e-section__title" id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $heading ); ?></h2>
				<?php endif; ?>
				<?php if ( $description ) : ?>
					<p class="dk-e-section__description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</div>
		</header>
		<?php
	}
}

function dotkala_elementor_current_product() {
	global $product;

	$post_id = get_the_ID();
	if ( $post_id && 'product' === get_post_type( $post_id ) ) {
		$current_product = wc_get_product( $post_id );
		if ( $current_product instanceof WC_Product ) {
			return $current_product;
		}
	}

	return isset( $product ) && $product instanceof WC_Product ? $product : null;
}

