<?php
/**
 * Elementor widgets for building single-product templates.
 *
 * @package Dotkala
 */

use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

abstract class Dotkala_Elementor_Single_Product_Widget extends Widget_Base {
	public function get_categories() {
		return array( 'dotkala-elements' );
	}

	public function get_style_depends() {
		return array( 'dotkala-elementor-widgets' );
	}

	protected function get_current_product() {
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

	protected function render_product_context( $callback ) {
		$current_product = $this->get_current_product();
		if ( ! $current_product ) {
			if ( dotkala_elementor_is_edit_mode() ) {
				echo '<p class="dk-e-empty">' . esc_html__( 'This widget needs a WooCommerce product context.', 'dotkala' ) . '</p>';
			}
			return;
		}

		$had_post         = array_key_exists( 'post', $GLOBALS );
		$previous_post    = $GLOBALS['post'] ?? null;
		$had_product      = array_key_exists( 'product', $GLOBALS );
		$previous_product = $GLOBALS['product'] ?? null;
		$product_post     = get_post( $current_product->get_id() );

		if ( $product_post instanceof WP_Post ) {
			$GLOBALS['post'] = $product_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $product_post );
			wc_setup_product_data( $product_post );
		}
		$GLOBALS['product'] = $current_product;

		$callback( $current_product );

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

class Dotkala_Elementor_Product_Gallery_Widget extends Dotkala_Elementor_Single_Product_Widget {
	public function get_name() {
		return 'dotkala-product-gallery';
	}

	public function get_title() {
		return esc_html__( 'Product Gallery', 'dotkala' );
	}

	public function get_icon() {
		return 'dk-eicon dk-eicon-image';
	}

	protected function render() {
		$this->render_product_context(
			static function () {
				echo '<div class="dk-single__media dk-e-product-gallery">';
				do_action( 'woocommerce_before_single_product_summary' );
				echo '</div>';
			}
		);
	}
}

class Dotkala_Elementor_Product_Summary_Widget extends Dotkala_Elementor_Single_Product_Widget {
	public function get_name() {
		return 'dotkala-product-summary';
	}

	public function get_title() {
		return esc_html__( 'Product Summary', 'dotkala' );
	}

	public function get_icon() {
		return 'dk-eicon dk-eicon-cart';
	}

	protected function render() {
		$this->render_product_context(
			static function () {
				echo '<div class="dk-single__summary summary entry-summary dk-e-product-summary" id="dk-product-form">';
				do_action( 'woocommerce_single_product_summary' );
				echo '</div>';
			}
		);
	}
}

class Dotkala_Elementor_Product_After_Summary_Widget extends Dotkala_Elementor_Single_Product_Widget {
	public function get_name() { return 'dotkala-product-after-summary'; }
	public function get_title() { return esc_html__( 'Product tabs, upsells and related products', 'dotkala' ); }
	public function get_icon() { return 'dk-eicon dk-eicon-grid'; }
	protected function render() {
		$this->render_product_context( static function () {
			echo '<div class="dk-single__after dk-e-product-after-summary">';
			do_action( 'woocommerce_after_single_product_summary' );
			echo '</div>';
		} );
	}
}

class Dotkala_Elementor_Product_Tabs_Widget extends Dotkala_Elementor_Single_Product_Widget {
	public function get_name() {
		return 'dotkala-product-tabs';
	}

	public function get_title() {
		return esc_html__( 'Product Tabs', 'dotkala' );
	}

	public function get_icon() {
		return 'dk-eicon dk-eicon-grid';
	}

	protected function render() {
		$this->render_product_context(
			static function () {
				echo '<div class="dk-single__after dk-e-product-tabs">';
				woocommerce_output_product_data_tabs();
				echo '</div>';
			}
		);
	}
}
