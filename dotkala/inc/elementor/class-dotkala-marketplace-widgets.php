<?php
/** Marketplace storefront widgets. */
defined( 'ABSPATH' ) || exit;

abstract class Dotkala_Elementor_Marketplace_Widget extends \Elementor\Widget_Base {
	public function get_categories() { return array( 'dotkala-shop' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-cart'; }
	public function get_style_depends() { return array( 'dotkala-marketplace' ); }
	public function get_script_depends() { return array( 'dotkala-marketplace' ); }
}

class Dotkala_Elementor_Market_Banner extends Dotkala_Elementor_Marketplace_Widget {
	public function get_name() { return 'dotkala-market-banner'; }
	public function get_title() { return __( 'Marketplace banner', 'dotkala' ); }
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'dotkala' ) ) );
		$this->add_control( 'heading_tag', array( 'label' => __( 'Heading HTML tag', 'dotkala' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => array( 'h1' => 'H1', 'h2' => 'H2' ), 'default' => 'h2' ) );
		$this->add_control( 'autoplay', array( 'label' => __( 'پخش خودکار', 'dotkala' ), 'type' => \Elementor\Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'interval', array( 'label' => __( 'فاصله اسلایدها (ثانیه)', 'dotkala' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 3, 'max' => 20, 'default' => 5 ) );
		$repeater = new \Elementor\Repeater();
		foreach ( array( 'title' => __( 'Title', 'dotkala' ), 'description' => __( 'Description', 'dotkala' ), 'button' => __( 'Button text', 'dotkala' ) ) as $key => $label ) {
			$repeater->add_control( $key, array( 'label' => $label, 'type' => \Elementor\Controls_Manager::TEXT ) );
		}
		$repeater->add_control( 'image', array( 'label' => __( 'Image', 'dotkala' ), 'type' => \Elementor\Controls_Manager::MEDIA ) );
		$repeater->add_control( 'link', array( 'label' => __( 'Link', 'dotkala' ), 'type' => \Elementor\Controls_Manager::URL ) );
		$this->add_control( 'slides', array( 'label' => __( 'Slides', 'dotkala' ), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $repeater->get_controls(), 'title_field' => '{{{ title }}}' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$slides = $this->get_settings_for_display( 'slides' );
		if ( ! is_array( $slides ) || ! $slides ) { return; }
		echo '<section class="dk-market-banner" data-dk-market-banner data-interval="' . esc_attr( 'yes' === $this->get_settings_for_display( 'autoplay' ) ? max( 3, min( 20, (int) $this->get_settings_for_display( 'interval' ) ) ) * 1000 : 0 ) . '" aria-roledescription="carousel" aria-label="' . esc_attr__( 'Store promotions', 'dotkala' ) . '">';
		foreach ( $slides as $index => $slide ) {
			echo '<article class="dk-market-banner__slide" data-dk-market-slide' . ( $index ? ' hidden' : '' ) . '>';
			$image = $slide['image'] ?? array();
			if ( ! empty( $image['id'] ) ) {
				echo wp_get_attachment_image( $image['id'], 'full', false, array( 'class' => 'dk-market-banner__image', 'alt' => '', 'loading' => $index ? 'lazy' : 'eager' ) );
			} elseif ( ! empty( $image['url'] ) ) {
				echo '<img class="dk-market-banner__image" src="' . esc_url( $image['url'] ) . '" alt=""' . ( $index ? ' loading="lazy"' : ' fetchpriority="high"' ) . '>';
			}
			$tag = ! $index && 'h1' === $this->get_settings_for_display( 'heading_tag' ) ? 'h1' : 'h2';
			echo '<div class="dk-market-banner__copy"><p>' . esc_html( $slide['description'] ?? '' ) . '</p><' . $tag . '>' . esc_html( $slide['title'] ?? '' ) . '</' . $tag . '>';
			if ( ! empty( $slide['link']['url'] ) ) {
				$this->add_link_attributes( 'slide-link-' . $index, $slide['link'] );
				echo '<a class="dk-market-banner__link" ' . $this->get_render_attribute_string( 'slide-link-' . $index ) . '>' . esc_html( $slide['button'] ?: __( 'Shop now', 'dotkala' ) ) . dotkala_icon( 'chevron-left' ) . '</a>';
			}
			echo '</div></article>';
		}
		if ( count( $slides ) > 1 ) {
			echo '<button type="button" class="dk-banner-arrow dk-banner-arrow--prev" data-dk-banner-prev aria-label="' . esc_attr__( 'اسلاید قبلی', 'dotkala' ) . '">' . dotkala_icon( 'chevron-right' ) . '</button><button type="button" class="dk-banner-arrow dk-banner-arrow--next" data-dk-banner-next aria-label="' . esc_attr__( 'اسلاید بعدی', 'dotkala' ) . '">' . dotkala_icon( 'chevron-left' ) . '</button><button type="button" class="dk-banner-pause" data-dk-banner-pause aria-pressed="false" aria-label="' . esc_attr__( 'توقف پخش خودکار', 'dotkala' ) . '">' . esc_html__( 'توقف', 'dotkala' ) . '</button>';
			echo '<div class="dk-market-banner__pagination">';
			foreach ( $slides as $index => $slide ) { echo '<button type="button" data-dk-slide-to="' . esc_attr( $index ) . '" aria-label="' . esc_attr( $slide['title'] ) . '" aria-pressed="' . ( $index ? 'false' : 'true' ) . '"></button>'; }
			echo '</div>';
		}
		echo '</section>';
	}
}

class Dotkala_Elementor_Story_Strip extends Dotkala_Elementor_Marketplace_Widget {
	public function get_name() { return 'dotkala-story-strip'; }
	public function get_title() { return __( 'Story category strip', 'dotkala' ); }
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'dotkala' ) ) );
		$this->add_control( 'source', array(
			'label' => __( 'Source', 'dotkala' ),
			'type' => \Elementor\Controls_Manager::SELECT,
			'options' => array(
				'categories' => __( 'Categories', 'dotkala' ),
				'products'   => __( 'Products', 'dotkala' ),
				'stories'    => __( 'Published stories', 'dotkala' ),
				'auto'       => __( 'Stories with product fallback', 'dotkala' ),
			),
			'default' => 'categories',
		) );
		$this->add_control( 'limit', array( 'label' => __( 'Count', 'dotkala' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 1, 'max' => 16, 'default' => 12 ) );
		$this->end_controls_section();
	}
	protected function render() {
		$limit = min( 16, max( 1, absint( $this->get_settings_for_display( 'limit' ) ) ) );
		$source = $this->get_settings_for_display( 'source' );
		if ( in_array( $source, array( 'stories', 'auto' ), true ) ) {
			$stories = shortcode_exists( 'storypro_pro' ) ? do_shortcode( '[storypro_pro compact="1" limit="' . $limit . '"]' ) : '';
			if ( '' !== trim( $stories ) || 'stories' === $source ) {
				echo $stories; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered module output.
				return;
			}
		}
		if ( ! taxonomy_exists( 'product_cat' ) ) { return; }
		if ( in_array( $source, array( 'products', 'auto' ), true ) && function_exists( 'wc_get_products' ) ) {
			$products = wc_get_products( array( 'limit' => $limit, 'status' => 'publish', 'visibility' => 'catalog' ) );
			echo '<nav class="dk-market-stories" aria-label="' . esc_attr__( 'Discover products', 'dotkala' ) . '">';
			foreach ( $products as $product ) {
				echo '<a href="' . esc_url( $product->get_permalink() ) . '"><span class="dk-market-stories__ring">' . wp_kses_post( $product->get_image( 'thumbnail', array( 'alt' => '' ) ) ) . '</span><span>' . esc_html( wp_trim_words( $product->get_name(), 5 ) ) . '</span></a>';
			}
			echo '</nav>';
			return;
		}
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => $limit ) );
		if ( is_wp_error( $terms ) || ! $terms ) { return; }
		echo '<nav class="dk-market-stories" aria-label="' . esc_attr__( 'Shop by category', 'dotkala' ) . '">';
		foreach ( $terms as $term ) {
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) { continue; }
			$image = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
			if ( ! $image && function_exists( 'wc_get_products' ) ) {
				$products = wc_get_products( array( 'category' => array( $term->slug ), 'limit' => 1, 'status' => 'publish' ) );
				if ( $products ) { $image = $products[0]->get_image_id(); }
			}
			echo '<a href="' . esc_url( $url ) . '"><span class="dk-market-stories__ring">' . ( $image ? wp_get_attachment_image( $image, 'thumbnail', false, array( 'alt' => '' ) ) : dotkala_icon( 'grid' ) ) . '</span><span>' . esc_html( $term->name ) . '</span></a>';
		}
		echo '</nav>';
	}
}

class Dotkala_Elementor_Offer_Rail extends Dotkala_Elementor_Marketplace_Widget {
	public function get_name() { return 'dotkala-offer-rail'; }
	public function get_title() { return __( 'Marketplace product rail', 'dotkala' ); }
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'dotkala' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Heading', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$this->add_control( 'source', array( 'label' => __( 'Products', 'dotkala' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => array( 'recent' => __( 'Latest products', 'dotkala' ), 'sale' => __( 'Sale products', 'dotkala' ), 'popular' => __( 'Best sellers', 'dotkala' ) ), 'default' => 'recent' ) );
		$this->add_control( 'scheme', array( 'label' => __( 'Color scheme', 'dotkala' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => array( 'pink' => __( 'Pink', 'dotkala' ), 'dark' => __( 'Dark', 'dotkala' ), 'plain' => __( 'Plain', 'dotkala' ) ), 'default' => 'pink' ) );
		$this->add_control( 'limit', array( 'label' => __( 'Count', 'dotkala' ), 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 1, 'max' => 20, 'default' => 10 ) );
		$this->end_controls_section();
	}
	protected function render() {
		if ( ! class_exists( 'WooCommerce' ) ) { return; }
		$s = $this->get_settings_for_display();
		$args = array( 'limit' => min( 20, max( 1, absint( $s['limit'] ?? 10 ) ) ), 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'visibility' => 'catalog' );
		if ( 'sale' === ( $s['source'] ?? '' ) ) { $args['include'] = wc_get_product_ids_on_sale() ?: array( 0 ); }
		if ( 'popular' === ( $s['source'] ?? '' ) ) { $args['orderby'] = 'popularity'; }
		$products = wc_get_products( $args );
		if ( ! $products ) { return; }
		$scheme = in_array( $s['scheme'] ?? '', array( 'pink', 'dark', 'plain' ), true ) ? $s['scheme'] : 'pink';
		if ( 'plain' === $scheme ) { echo '<header class="dk-market-rail-heading"><h2>' . esc_html( $s['heading'] ?? '' ) . '</h2><span></span><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'مشاهده همه', 'dotkala' ) . dotkala_icon( 'chevron-left' ) . '</a></header>'; }
		echo '<section class="dk-market-rail dk-market-rail--' . esc_attr( $scheme ) . '" data-dk-product-rail>';
		if ( 'plain' !== $scheme ) { echo '<div class="dk-market-rail__intro"><h2>' . esc_html( $s['heading'] ?? '' ) . '</h2>' . dotkala_icon( 'tag' ) . '<a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'View all', 'dotkala' ) . dotkala_icon( 'chevron-left' ) . '</a></div>'; }
		echo '<div class="dk-market-rail__viewport"><ul class="products dk-products dk-market-rail__products" tabindex="0" aria-label="' . esc_attr( $s['heading'] ?? '' ) . '">';
		dotkala_elementor_render_product_cards( $products, 5, 'marketplace' );
		echo '</ul><button type="button" class="dk-rail-arrow dk-rail-arrow--prev" data-dk-rail-prev aria-label="' . esc_attr__( 'محصولات قبلی', 'dotkala' ) . '">' . dotkala_icon( 'chevron-right' ) . '</button><button type="button" class="dk-rail-arrow dk-rail-arrow--next" data-dk-rail-next aria-label="' . esc_attr__( 'محصولات بعدی', 'dotkala' ) . '">' . dotkala_icon( 'chevron-left' ) . '</button></div></section>';
	}
}

class Dotkala_Elementor_Promo_Tiles extends Dotkala_Elementor_Marketplace_Widget {
	public function get_name() { return 'dotkala-promo-tiles'; }
	public function get_title() { return __( 'Promotional tiles', 'dotkala' ); }
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'dotkala' ) ) );
		$r = new \Elementor\Repeater();
		$r->add_control( 'title', array( 'label' => __( 'Title', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$r->add_control( 'description', array( 'label' => __( 'Description', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$r->add_control( 'image', array( 'label' => __( 'Image', 'dotkala' ), 'type' => \Elementor\Controls_Manager::MEDIA ) );
		$r->add_control( 'link', array( 'label' => __( 'Link', 'dotkala' ), 'type' => \Elementor\Controls_Manager::URL ) );
		$r->add_control( 'color', array( 'label' => __( 'Background color', 'dotkala' ), 'type' => \Elementor\Controls_Manager::COLOR ) );
		$this->add_control( 'items', array( 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ title }}}' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$items = $this->get_settings_for_display( 'items' );
		if ( ! is_array( $items ) || ! $items ) { return; }
		echo '<div class="dk-market-promo-tiles">';
		foreach ( $items as $index => $item ) {
			$this->add_link_attributes( 'tile-' . $index, $item['link'] ?? array() );
			$color = sanitize_hex_color( $item['color'] ?? '' ) ?: '#f5e7e2';
			echo '<a class="dk-market-promo-tile" style="--dk-promo-bg:' . esc_attr( $color ) . '" ' . $this->get_render_attribute_string( 'tile-' . $index ) . '><span><small>' . esc_html( $item['description'] ?? '' ) . '</small><strong>' . esc_html( $item['title'] ?? '' ) . '</strong>' . dotkala_icon( 'chevron-left' ) . '</span>';
			if ( ! empty( $item['image']['id'] ) ) { echo wp_get_attachment_image( $item['image']['id'], 'medium_large', false, array( 'alt' => '' ) ); }
			echo '</a>';
		}
		echo '</div>';
	}
}
