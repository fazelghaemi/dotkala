<?php
/**
 * WooCommerce product collection widget.
 *
 * @package Dotkala
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Dotkala_Elementor_Product_Collection_Widget extends Widget_Base {
	public function get_name() {
		return 'dotkala-product-collection';
	}

	public function get_title() {
		return esc_html__( 'Product Collection', 'dotkala' );
	}

	public function get_icon() {
		return 'dk-eicon dk-eicon-cart';
	}

	public function get_categories() {
		return array( 'dotkala-elements' );
	}

	public function get_keywords() {
		return array( 'dotkala', 'woocommerce', 'products', 'sale', 'shop' );
	}

	public function get_style_depends() {
		return array( 'dotkala-elementor-widgets' );
	}

	protected function register_controls() {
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
				'default'     => esc_html__( 'Popular right now', 'dotkala' ),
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
			'source',
			array(
				'label'   => esc_html__( 'Product source', 'dotkala' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'recent',
				'options' => array(
					'recent'     => esc_html__( 'Latest products', 'dotkala' ),
					'featured'   => esc_html__( 'Featured products', 'dotkala' ),
					'sale'       => esc_html__( 'On-sale products', 'dotkala' ),
					'popular'    => esc_html__( 'Best sellers', 'dotkala' ),
					'rated'      => esc_html__( 'Top rated', 'dotkala' ),
					'category'   => esc_html__( 'Products from category', 'dotkala' ),
					'related'    => esc_html__( 'Related to current product', 'dotkala' ),
				),
			)
		);
		$this->add_control(
			'category',
			array(
				'label'       => esc_html__( 'Product category', 'dotkala' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => dotkala_elementor_product_category_options(),
				'label_block' => true,
				'condition'   => array( 'source' => 'category' ),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => esc_html__( 'Products to show', 'dotkala' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => 24,
				'step'    => 1,
			)
		);
		$this->add_control(
			'orderby',
			array(
				'label'   => esc_html__( 'Order by', 'dotkala' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'       => esc_html__( 'Date', 'dotkala' ),
					'popularity' => esc_html__( 'Popularity', 'dotkala' ),
					'rating'     => esc_html__( 'Rating', 'dotkala' ),
					'price'      => esc_html__( 'Price', 'dotkala' ),
					'title'      => esc_html__( 'Title', 'dotkala' ),
					'rand'       => esc_html__( 'Random', 'dotkala' ),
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
		$this->add_control(
			'show_view_all',
			array(
				'label'        => esc_html__( 'Show view-all link', 'dotkala' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'dotkala' ),
				'label_off'    => esc_html__( 'No', 'dotkala' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section(
			'style_section',
			array(
				'label' => esc_html__( 'Style', 'dotkala' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => esc_html__( 'Columns', 'dotkala' ),
				'type'           => Controls_Manager::NUMBER,
				'default'        => 4,
				'tablet_default' => 3,
				'mobile_default' => 2,
				'min'            => 1,
				'max'            => 6,
				'selectors'      => array(
					'{{WRAPPER}} .dk-e-products__grid' => '--dk-e-product-columns: {{VALUE}};',
				),
			)
		);
		$this->add_control( 'card_style', array( 'label' => __( 'طراحی کارت محصول', 'dotkala' ), 'type' => Controls_Manager::SELECT, 'options' => array( '' => __( 'پیش‌فرض قالب', 'dotkala' ) ) + dotkala_card_style_choices(), 'default' => '' ) );
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Gap', 'dotkala' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 48, 'step' => 2 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 20 ),
				'selectors'  => array(
					'{{WRAPPER}} .dk-e-products__grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'title_color',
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
				'name'     => 'heading_typography',
				'label'    => esc_html__( 'Heading typography', 'dotkala' ),
				'selector' => '{{WRAPPER}} .dk-e-section__title',
			)
		);
		$this->end_controls_section();
	}

	private function get_products( $settings ) {
		$source = sanitize_key( $settings['source'] ?? 'recent' );
		$limit  = min( 24, max( 1, absint( $settings['limit'] ?? 8 ) ) );
		$orderby = sanitize_key( $settings['orderby'] ?? 'date' );
		$allowed_orderby = array( 'date', 'popularity', 'rating', 'price', 'title', 'rand' );
		if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
			$orderby = 'date';
		}
		$order   = 'ASC' === strtoupper( $settings['order'] ?? 'DESC' ) ? 'ASC' : 'DESC';
		$args    = array(
			'status'  => 'publish',
			'limit'   => $limit,
			'orderby' => $orderby,
			'order'   => $order,
			'return'  => 'objects',
		);

		switch ( $source ) {
			case 'featured':
				$args['featured'] = true;
				break;
			case 'sale':
				$sale_ids = array_slice( array_map( 'absint', wc_get_product_ids_on_sale() ), 0, 100 );
				if ( empty( $sale_ids ) ) {
					return array();
				}
				$args['include'] = $sale_ids;
				$args['orderby'] = 'include';
				break;
			case 'popular':
				$args['orderby'] = 'popularity';
				break;
			case 'rated':
				$args['orderby'] = 'rating';
				break;
			case 'category':
				$term = get_term( absint( $settings['category'] ?? 0 ), 'product_cat' );
				if ( ! $term || is_wp_error( $term ) ) {
					return array();
				}
				$args['category'] = array( $term->slug );
				break;
			case 'related':
				$product_id = get_the_ID();
				if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
					return array();
				}
				$related_ids = wc_get_related_products( $product_id, $limit );
				if ( empty( $related_ids ) ) {
					return array();
				}
				$args['include'] = array_map( 'absint', $related_ids );
				$args['orderby'] = 'include';
				break;
		}

		$products = wc_get_products( $args );
		return is_array( $products ) ? $products : array();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$products = $this->get_products( $settings );

		if ( empty( $products ) ) {
			if ( dotkala_elementor_is_edit_mode() ) {
				echo '<p class="dk-e-empty">' . esc_html__( 'No products found.', 'dotkala' ) . '</p>';
			}
			return;
		}

		$columns = min( 6, max( 1, absint( $settings['columns'] ?? 4 ) ) );
		$shop_url = wc_get_page_permalink( 'shop' );
		if ( 'category' === ( $settings['source'] ?? '' ) && ! empty( $settings['category'] ) ) {
			$term_link = get_term_link( absint( $settings['category'] ), 'product_cat' );
			if ( ! is_wp_error( $term_link ) ) {
				$shop_url = $term_link;
			}
		}

		$heading_id      = 'dk-e-products-heading-' . esc_attr( $this->get_id() );
		?>
		<section class="dk-e-section dk-e-products">
			<?php if ( ! empty( $settings['heading'] ) || ! empty( $settings['description'] ) || 'yes' === ( $settings['show_view_all'] ?? 'yes' ) ) : ?>
				<header class="dk-e-section__header">
					<div>
						<?php if ( ! empty( $settings['heading'] ) ) : ?>
							<h2 class="dk-e-section__title" id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $settings['heading'] ); ?></h2>
						<?php endif; ?>
						<?php if ( ! empty( $settings['description'] ) ) : ?>
							<p class="dk-e-section__description"><?php echo esc_html( $settings['description'] ); ?></p>
						<?php endif; ?>
					</div>
					<?php if ( 'yes' === ( $settings['show_view_all'] ?? 'yes' ) && $shop_url ) : ?>
						<a class="dk-e-section__more" href="<?php echo esc_url( $shop_url ); ?>">
							<?php esc_html_e( 'View all', 'dotkala' ); ?>
							<span aria-hidden="true">←</span>
						</a>
					<?php endif; ?>
				</header>
			<?php endif; ?>
			<ul class="products dk-products dk-e-products__grid" <?php echo ! empty( $settings['heading'] ) ? 'aria-labelledby="' . esc_attr( $heading_id ) . '"' : ''; ?>>
				<?php dotkala_elementor_render_product_cards( $products, $columns, $settings['card_style'] ?? '' ); ?>
			</ul>
		</section>
		<?php
	}
}
