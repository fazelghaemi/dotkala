<?php
/**
 * Dotkala promotional hero widget.
 *
 * @package Dotkala
 */

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

class Dotkala_Elementor_Hero_Widget extends Widget_Base {
	public function get_name() {
		return 'dotkala-hero';
	}

	public function get_title() {
		return esc_html__( 'Hero Banner', 'dotkala' );
	}

	public function get_icon() {
		return 'dk-eicon dk-eicon-image';
	}

	public function get_categories() {
		return array( 'dotkala-elements' );
	}

	public function get_keywords() {
		return array( 'dotkala', 'banner', 'hero', 'promotion', 'store' );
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
			'eyebrow',
			array(
				'label'   => esc_html__( 'Eyebrow', 'dotkala' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'A little something special', 'dotkala' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title',
			array(
				'label'       => esc_html__( 'Heading', 'dotkala' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => esc_html__( 'Find your next favorite', 'dotkala' ),
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'title_tag',
			array(
				'label'   => esc_html__( 'Heading HTML tag', 'dotkala' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'h2',
				'options' => array(
					'h1' => 'H1',
					'h2' => 'H2',
					'h3' => 'H3',
					'h4' => 'H4',
					'p'  => esc_html__( 'Paragraph', 'dotkala' ),
				),
			)
		);
		$this->add_control(
			'description',
			array(
				'label'   => esc_html__( 'Description', 'dotkala' ),
				'type'    => Controls_Manager::WYSIWYG,
				'default' => esc_html__( 'Discover thoughtfully selected products for everyday life.', 'dotkala' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'image',
			array(
				'label'   => esc_html__( 'Image', 'dotkala' ),
				'type'    => Controls_Manager::MEDIA,
				'default' => array( 'url' => '' ),
			)
		);
		$this->add_control(
			'image_alt',
			array(
				'label'       => esc_html__( 'Image alternative text', 'dotkala' ),
				'type'        => Controls_Manager::TEXT,
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);
		$this->add_control(
			'primary_text',
			array(
				'label'   => esc_html__( 'Primary button text', 'dotkala' ),
				'type'    => Controls_Manager::TEXT,
				'default' => esc_html__( 'Shop now', 'dotkala' ),
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'primary_link',
			array(
				'label'   => esc_html__( 'Primary button link', 'dotkala' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'secondary_text',
			array(
				'label'   => esc_html__( 'Secondary button text', 'dotkala' ),
				'type'    => Controls_Manager::TEXT,
				'dynamic' => array( 'active' => true ),
			)
		);
		$this->add_control(
			'secondary_link',
			array(
				'label'   => esc_html__( 'Secondary button link', 'dotkala' ),
				'type'    => Controls_Manager::URL,
				'dynamic' => array( 'active' => true ),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'layout_section',
			array(
				'label' => esc_html__( 'Layout', 'dotkala' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Hero layout', 'dotkala' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'split',
				'options' => array(
					'split'    => esc_html__( 'Split', 'dotkala' ),
					'centered' => esc_html__( 'Centered', 'dotkala' ),
				),
			)
		);
		$this->add_control(
			'color_scheme',
			array(
				'label'   => esc_html__( 'Color scheme', 'dotkala' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'light',
				'options' => array(
					'light' => esc_html__( 'Light', 'dotkala' ),
					'dark'  => esc_html__( 'Dark', 'dotkala' ),
				),
			)
		);
		$this->add_responsive_control(
			'min_height',
			array(
				'label'      => esc_html__( 'Minimum height', 'dotkala' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 220, 'max' => 720, 'step' => 10 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 420 ),
				'selectors'  => array(
					'{{WRAPPER}} .dk-e-hero' => 'min-height: {{SIZE}}{{UNIT}};',
				),
			)
		);
		$this->add_responsive_control(
			'content_alignment',
			array(
				'label'     => esc_html__( 'Text alignment', 'dotkala' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'start'  => array( 'title' => esc_html__( 'Start', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-align-start' ),
					'center' => array( 'title' => esc_html__( 'Center', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-align-center' ),
					'end'    => array( 'title' => esc_html__( 'End', 'dotkala' ), 'icon' => 'dk-eicon dk-eicon-align-end' ),
				),
				'default'   => 'start',
				'selectors' => array(
					'{{WRAPPER}} .dk-e-hero__copy' => 'text-align: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'background_color',
			array(
				'label'     => esc_html__( 'Background color', 'dotkala' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dk-e-hero' => 'background: {{VALUE}};',
				),
			)
		);
		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text color', 'dotkala' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .dk-e-hero' => 'color: {{VALUE}};',
				),
			)
		);
		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'title_typography',
				'label'    => esc_html__( 'Heading typography', 'dotkala' ),
				'selector' => '{{WRAPPER}} .dk-e-hero__title',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$layout   = in_array( $settings['layout'] ?? '', array( 'split', 'centered' ), true ) ? $settings['layout'] : 'split';
		$scheme   = in_array( $settings['color_scheme'] ?? '', array( 'light', 'dark' ), true ) ? $settings['color_scheme'] : 'light';
		$title_tag = in_array( $settings['title_tag'] ?? '', array( 'h1', 'h2', 'h3', 'h4', 'p' ), true ) ? $settings['title_tag'] : 'h2';
		$image     = is_array( $settings['image'] ?? null ) ? $settings['image'] : array();

		$this->add_render_attribute( 'hero', 'class', array( 'dk-e-hero', 'dk-e-hero--' . $layout, 'dk-e-hero--' . $scheme ) );
		?>
		<section <?php echo $this->get_render_attribute_string( 'hero' ); ?>>
			<div class="dk-e-hero__copy">
				<?php if ( ! empty( $settings['eyebrow'] ) ) : ?>
					<p class="dk-e-hero__eyebrow"><?php echo esc_html( $settings['eyebrow'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $settings['title'] ) ) : ?>
					<<?php echo tag_escape( $title_tag ); ?> class="dk-e-hero__title"><?php echo wp_kses_post( $settings['title'] ); ?></<?php echo tag_escape( $title_tag ); ?>>
				<?php endif; ?>
				<?php if ( ! empty( $settings['description'] ) ) : ?>
					<div class="dk-e-hero__description"><?php echo wp_kses_post( $settings['description'] ); ?></div>
				<?php endif; ?>
				<div class="dk-e-hero__actions">
					<?php if ( ! empty( $settings['primary_text'] ) && ! empty( $settings['primary_link']['url'] ) ) : ?>
						<?php $this->add_link_attributes( 'primary_link', $settings['primary_link'] ); ?>
						<a class="dk-e-hero__button dk-e-hero__button--primary" <?php echo $this->get_render_attribute_string( 'primary_link' ); ?>>
							<?php echo esc_html( $settings['primary_text'] ); ?>
						</a>
					<?php endif; ?>
					<?php if ( ! empty( $settings['secondary_text'] ) && ! empty( $settings['secondary_link']['url'] ) ) : ?>
						<?php $this->add_link_attributes( 'secondary_link', $settings['secondary_link'] ); ?>
						<a class="dk-e-hero__button dk-e-hero__button--secondary" <?php echo $this->get_render_attribute_string( 'secondary_link' ); ?>>
							<?php echo esc_html( $settings['secondary_text'] ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
			<div class="dk-e-hero__visual">
				<?php
				if ( ! empty( $image['id'] ) ) {
					echo wp_get_attachment_image(
						absint( $image['id'] ),
						'large',
						false,
						array(
							'class'         => 'dk-e-hero__image',
							'alt'           => esc_attr( $settings['image_alt'] ?? '' ),
							'loading'       => 'eager',
							'fetchpriority' => 'high',
						)
					);
				} elseif ( ! empty( $image['url'] ) ) {
					printf(
						'<img class="dk-e-hero__image" src="%1$s" alt="%2$s" loading="eager" fetchpriority="high">',
						esc_url( $image['url'] ),
						esc_attr( $settings['image_alt'] ?? '' )
					);
				} else {
					echo '<span class="dk-e-hero__shape dk-e-hero__shape--one" aria-hidden="true"></span><span class="dk-e-hero__shape dk-e-hero__shape--two" aria-hidden="true"></span>';
				}
				?>
			</div>
		</section>
		<?php
	}
}
