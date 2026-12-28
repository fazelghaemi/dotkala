<?php
/** Storefront content widgets with the bundled icon catalog. */
defined( 'ABSPATH' ) || exit;

class Dotkala_Elementor_Service_Grid extends \Elementor\Widget_Base {
	public function get_name() { return 'dotkala-service-grid'; }
	public function get_title() { return __( 'Store services', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-grid'; }
	public function get_categories() { return array( 'dotkala-elements' ); }
	public function get_style_depends() { return array( 'dotkala-elementor-widgets' ); }
	protected function register_controls() {
		$this->start_controls_section( 'services', array( 'label' => __( 'Store services', 'dotkala' ) ) );
		$this->add_control( 'layout', array( 'label' => __( 'Layout', 'dotkala' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => array( 'cards' => __( 'Cards', 'dotkala' ), 'shortcuts' => __( 'Shortcuts', 'dotkala' ) ), 'default' => 'cards' ) );
		$repeater = new \Elementor\Repeater();
		$repeater->add_control( 'title', array( 'label' => __( 'Title', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$repeater->add_control( 'description', array( 'label' => __( 'Description', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXTAREA ) );
		$repeater->add_control( 'icon', array( 'label' => __( 'Icon', 'dotkala' ), 'type' => \Elementor\Controls_Manager::SELECT, 'options' => array_combine( array_keys( dotkala_icon_catalog() ), array_keys( dotkala_icon_catalog() ) ), 'default' => 'shield' ) );
		$repeater->add_control( 'link', array( 'label' => __( 'Link', 'dotkala' ), 'type' => \Elementor\Controls_Manager::URL ) );
		$this->add_control( 'items', array( 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $repeater->get_controls(), 'title_field' => '{{{ title }}}', 'default' => array() ) );
		$this->end_controls_section();
	}
	protected function render() {
		$items = $this->get_settings_for_display( 'items' );
		if ( ! is_array( $items ) || ! $items ) { return; }
		echo '<div class="dk-service-grid' . ( 'shortcuts' === $this->get_settings_for_display( 'layout' ) ? ' dk-service-grid--shortcuts' : '' ) . '">';
		foreach ( $items as $index => $item ) {
			echo '<article class="dk-service-grid__item">' . dotkala_icon( $item['icon'] ?? 'shield' );
			echo '<h3>';
			$url = $item['link']['url'] ?? '';
			if ( $url ) {
				$link_key = 'service-link-' . $index;
				$this->add_link_attributes( $link_key, $item['link'] );
				echo '<a ' . $this->get_render_attribute_string( $link_key ) . '>';
			}
			echo esc_html( $item['title'] ?? '' );
			if ( $url ) { echo '</a>'; }
			echo '</h3><p>' . esc_html( $item['description'] ?? '' ) . '</p></article>';
		}
		echo '</div>';
	}
}

class Dotkala_Elementor_FAQ extends \Elementor\Widget_Base {
	public function get_name() { return 'dotkala-faq'; }
	public function get_title() { return __( 'Frequently asked questions', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-help'; }
	public function get_categories() { return array( 'dotkala-elements' ); }
	public function get_style_depends() { return array( 'dotkala-elementor-widgets' ); }
	protected function register_controls() {
		$this->start_controls_section( 'faq', array( 'label' => __( 'Frequently asked questions', 'dotkala' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Heading', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$repeater = new \Elementor\Repeater();
		$repeater->add_control( 'question', array( 'label' => __( 'Question', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$repeater->add_control( 'answer', array( 'label' => __( 'Answer', 'dotkala' ), 'type' => \Elementor\Controls_Manager::WYSIWYG ) );
		$this->add_control( 'items', array( 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $repeater->get_controls(), 'title_field' => '{{{ question }}}' ) );
		$this->end_controls_section();
	}
	protected function render() {
		$settings = $this->get_settings_for_display();
		echo '<section class="dk-faq">';
		if ( ! empty( $settings['heading'] ) ) { echo '<h2>' . esc_html( $settings['heading'] ) . '</h2>'; }
		foreach ( (array) ( $settings['items'] ?? array() ) as $item ) {
			if ( empty( $item['question'] ) ) { continue; }
			echo '<details><summary><span>' . esc_html( $item['question'] ) . '</span>' . dotkala_icon( 'chevron-down' ) . '</summary><div>' . wp_kses_post( wpautop( $item['answer'] ?? '' ) ) . '</div></details>';
		}
		echo '</section>';
	}
}

class Dotkala_Elementor_Order_Tracking extends \Elementor\Widget_Base {
	public function get_name() { return 'dotkala-order-tracking'; }
	public function get_title() { return __( 'Order tracking', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-truck'; }
	public function get_categories() { return array( 'dotkala-account' ); }
	public function get_style_depends() { return array( 'dotkala-elementor-widgets' ); }
	protected function register_controls() {
		$this->start_controls_section( 'tracking', array( 'label' => __( 'Order tracking', 'dotkala' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Heading', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$this->end_controls_section();
	}
	protected function render() {
		if ( ! class_exists( 'WooCommerce' ) ) { return; }
		echo '<section class="dk-order-tracking">';
		$heading = $this->get_settings_for_display( 'heading' );
		if ( $heading ) { echo '<h2>' . esc_html( $heading ) . '</h2>'; }
		echo do_shortcode( '[woocommerce_order_tracking]' ); // WooCommerce validates the submitted order/email pair.
		echo '</section>';
	}
}

abstract class Dotkala_Elementor_Visitor_List extends \Elementor\Widget_Base {
	abstract protected function list_type();
	public function get_name() { return 'dotkala-' . $this->list_type(); }
	public function get_title() { return 'wishlist' === $this->list_type() ? __( 'Wishlist', 'dotkala' ) : __( 'Compare products', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-grid'; }
	public function get_categories() { return array( 'dotkala-shop' ); }
	public function get_style_depends() { return array( 'dotkala-elementor-widgets' ); }
	protected function render() {
		$type = $this->list_type();
		echo '<div class="dk-list-page" id="dk-' . esc_attr( $type . '-' . $this->get_id() ) . '" data-dk-' . esc_attr( $type ) . '-page aria-live="polite"></div>';
	}
}
class Dotkala_Elementor_Wishlist extends Dotkala_Elementor_Visitor_List { protected function list_type() { return 'wishlist'; } }
class Dotkala_Elementor_Compare extends Dotkala_Elementor_Visitor_List { protected function list_type() { return 'compare'; } }

class Dotkala_Elementor_Customer_Account extends \Elementor\Widget_Base {
	public function get_name() { return 'dotkala-customer-account'; }
	public function get_title() { return __( 'Customer account', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-user'; }
	public function get_categories() { return array( 'dotkala-account' ); }
	public function get_style_depends() { return array( 'dotkala-elementor-widgets' ); }
	protected function render() {
		if ( class_exists( 'WooCommerce' ) ) { echo '<div class="dk-customer-account">' . do_shortcode( '[woocommerce_my_account]' ) . '</div>'; }
	}
}

class Dotkala_Elementor_Editorial extends \Elementor\Widget_Base {
	public function get_name() { return 'dotkala-editorial'; }
	public function get_title() { return __( 'Editorial content', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-grid'; }
	public function get_categories() { return array( 'dotkala-content' ); }
	public function get_style_depends() { return array( 'dotkala-elementor-widgets' ); }
	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'dotkala' ) ) );
		$this->add_control( 'heading', array( 'label' => __( 'Heading', 'dotkala' ), 'type' => \Elementor\Controls_Manager::TEXT ) );
		$this->add_control( 'body', array( 'label' => __( 'Content', 'dotkala' ), 'type' => \Elementor\Controls_Manager::WYSIWYG ) );
		$this->end_controls_section();
	}
	protected function render() {
		$settings = $this->get_settings_for_display();
		echo '<section class="dk-editorial">';
		if ( ! empty( $settings['heading'] ) ) { echo '<h2>' . esc_html( $settings['heading'] ) . '</h2>'; }
		echo wp_kses_post( wpautop( $settings['body'] ?? '' ) ) . '</section>';
	}
}

class Dotkala_Elementor_Store_Contact extends \Elementor\Widget_Base {
	public function get_name() { return 'dotkala-store-contact'; }
	public function get_title() { return __( 'Store contact', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-mail'; }
	public function get_categories() { return array( 'dotkala-content' ); }
	public function get_style_depends() { return array( 'dotkala-elementor-widgets' ); }
	protected function render() {
		$phone = (string) dotkala_option( 'header_phone' );
		$email = sanitize_email( dotkala_option( 'header_email' ) );
		echo '<div class="dk-store-contact">';
		if ( $phone ) { echo '<a href="tel:' . esc_attr( preg_replace( '/[^+0-9]/', '', $phone ) ) . '">' . dotkala_icon( 'phone' ) . '<bdi>' . esc_html( $phone ) . '</bdi></a>'; }
		if ( $email ) { echo '<a href="mailto:' . esc_attr( $email ) . '">' . dotkala_icon( 'mail' ) . '<bdi>' . esc_html( $email ) . '</bdi></a>'; }
		echo '</div>';
	}
}
