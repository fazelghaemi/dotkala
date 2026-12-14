<?php
/**
 * WooCommerce product category cards widget.
 *
 * @package Dotkala
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Dotkala_Elementor_Category_Cards_Widget extends Widget_Base {
	public function get_name() {
		return 'dotkala-category-cards';
	}

	public function get_title() {
		return esc_html__( 'Product Categories', 'dotkala' );
	}

	public function get_icon() {
		return 'eicon-product-categories';
	}

	public function get_categories() {
		return array( 'dotkala-elements' );
	}

	public function get_keywords() {
		return array( 'dotkala', 'woocommerce', 'categories', 'shop' );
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
				'default'     => esc_html__( 'Shop by category', 'dotkala' ),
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
			'categories',
			array(
				'label'       => esc_html__( 'Choose categories', 'dotkala' ),
				'type'        => Controls_Manager::SELECT2,
				'options'     => dotkala_elementor_product_category_options(),
				'multiple'    => true,
				'label_block' => true,
				'description' => esc_html__( 'Leave empty to show categories automatically.', 'dotkala' ),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => esc_html__( 'Number of categories', 'dotkala' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 8,
				'min'     => 1,
				'max'     => 24,
				'step'    => 1,
			)
		);
		$this->add_control(
			'hide_empty',
			array(
				'label'        => esc_html__( 'Hide empty categories', 'dotkala' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'dotkala' ),
				'label_off'    => esc_html__( 'No', 'dotkala' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'show_count',
			array(
				'label'        => esc_html__( 'Show product count', 'dotkala' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => esc_html__( 'Yes', 'dotkala' ),
				'label_off'    => esc_html__( 'No', 'dotkala' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'show_image',
			array(
				'label'        => esc_html__( 'Show category images', 'dotkala' ),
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
				'default'        => 5,
				'tablet_default'  => 3,
				'mobile_default'  => 2,
				'min'             => 1,
				'max'             => 8,
				'selectors'       => array(
					'{{WRAPPER}} .dk-e-category-grid' => '--dk-e-category-columns: {{VALUE}};',
				),
			)
		);
		$this->add_responsive_control(
			'gap',
			array(
				'label'      => esc_html__( 'Gap', 'dotkala' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 8, 'max' => 48, 'step' => 2 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 20 ),
				'selectors'  => array(
					'{{WRAPPER}} .dk-e-category-grid' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_control(
			'card_background',
			array(
				'label'     => esc_html__( 'Card background', 'dotkala' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dk-e-category-card' => 'background-color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'category_typography',
				'label'    => esc_html__( 'Category typography', 'dotkala' ),
				'selector' => '{{WRAPPER}} .dk-e-category-card__title',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		if ( ! taxonomy_exists( 'product_cat' ) ) {
			return;
		}

		$settings = $this->get_settings_for_display();
		$limit    = min( 24, max( 1, absint( $settings['limit'] ?? 8 ) ) );
		$selected = array_values( array_filter( array_map( 'absint', (array) ( $settings['categories'] ?? array() ) ) ) );
		$args     = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => 'yes' === ( $settings['hide_empty'] ?? 'yes' ),
			'number'     => $limit,
			'orderby'    => 'name',
			'order'      => 'ASC',
		);
		if ( $selected ) {
			$args['include'] = $selected;
			$args['orderby'] = 'include';
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			if ( dotkala_elementor_is_edit_mode() ) {
				echo '<p class="dk-e-empty">' . esc_html__( 'No product categories were found.', 'dotkala' ) . '</p>';
			}
			return;
		}

		$heading_id = 'dk-e-category-heading-' . esc_attr( $this->get_id() );
		?>
		<section class="dk-e-section dk-e-categories">
			<?php if ( ! empty( $settings['heading'] ) || ! empty( $settings['description'] ) ) : ?>
				<header class="dk-e-section__header">
					<div>
						<?php if ( ! empty( $settings['heading'] ) ) : ?>
							<h2 class="dk-e-section__title" id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $settings['heading'] ); ?></h2>
						<?php endif; ?>
						<?php if ( ! empty( $settings['description'] ) ) : ?>
							<p class="dk-e-section__description"><?php echo esc_html( $settings['description'] ); ?></p>
						<?php endif; ?>
					</div>
				</header>
			<?php endif; ?>
			<div class="dk-e-category-grid">
				<?php foreach ( $terms as $term ) : ?>
					<?php
					$link = get_term_link( $term );
					if ( is_wp_error( $link ) ) {
						continue;
					}
					$image_id = absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) );
					$count    = (int) $term->count;
					?>
					<a class="dk-e-category-card" href="<?php echo esc_url( $link ); ?>">
						<span class="dk-e-category-card__media">
							<?php if ( 'yes' === ( $settings['show_image'] ?? 'yes' ) && $image_id ) : ?>
								<?php echo wp_get_attachment_image( $image_id, 'woocommerce_thumbnail', false, array( 'class' => 'dk-e-category-card__image', 'alt' => '', 'loading' => 'lazy', 'aria-hidden' => 'true' ) ); ?>
							<?php else : ?>
								<span class="dk-e-category-card__placeholder" aria-hidden="true"><span></span></span>
							<?php endif; ?>
						</span>
						<span class="dk-e-category-card__title"><?php echo esc_html( $term->name ); ?></span>
						<?php if ( 'yes' === ( $settings['show_count'] ?? 'yes' ) ) : ?>
							<span class="dk-e-category-card__count">
								<?php
								printf(
									/* translators: %s: number of products in a category. */
									esc_html( _n( '%s product', '%s products', $count, 'dotkala' ) ),
									esc_html( number_format_i18n( $count ) )
								);
								?>
							</span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}
}
