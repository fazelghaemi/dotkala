<?php
/** Product video and size guide tabs inspired by common shop theme features. */
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

function dotkala_product_extras_fields() {
	woocommerce_wp_text_input(
		array(
			'id'          => '_dotkala_video_url',
			'label'       => __( 'Product video URL', 'dotkala' ),
			'description' => __( 'Paste a video URL supported by WordPress embeds.', 'dotkala' ),
			'desc_tip'    => true,
			'type'        => 'url',
		)
	);
	woocommerce_wp_textarea_input(
		array(
			'id'          => '_dotkala_size_guide',
			'label'       => __( 'Size guide', 'dotkala' ),
			'description' => __( 'Add measurements or sizing advice for this product.', 'dotkala' ),
			'desc_tip'    => true,
		)
	);
}
add_action( 'woocommerce_product_options_general_product_data', 'dotkala_product_extras_fields' );

/** Use WooCommerce's searchable product control in the Linked Products panel. */
function dotkala_related_product_field() {
	global $product_object;
	if ( ! $product_object instanceof WC_Product ) {
		return;
	}
	?>
	<p class="form-field">
		<label for="_dotkala_related_ids"><?php esc_html_e( 'Selected related products', 'dotkala' ); ?></label>
		<input type="hidden" name="_dotkala_related_ids_present" value="1">
		<select id="_dotkala_related_ids" name="_dotkala_related_ids[]" class="wc-product-search"
			multiple="multiple" style="width: 50%;" data-limit="20" data-action="woocommerce_json_search_products"
			data-exclude="<?php echo esc_attr( $product_object->get_id() ); ?>"
			data-placeholder="<?php esc_attr_e( 'Search for a product&hellip;', 'woocommerce' ); ?>">
			<?php foreach ( (array) $product_object->get_meta( '_dotkala_related_ids' ) as $id ) : ?>
				<?php $related = wc_get_product( $id ); ?>
				<?php if ( $related ) : ?>
					<option value="<?php echo esc_attr( $id ); ?>" selected="selected"><?php echo esc_html( wp_strip_all_tags( $related->get_formatted_name() ) ); ?></option>
				<?php endif; ?>
			<?php endforeach; ?>
		</select>
		<?php echo wc_help_tip( __( 'Choose which products appear in the related products section. Leave empty for automatic suggestions.', 'dotkala' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</p>
	<?php
}
add_action( 'woocommerce_product_options_related', 'dotkala_related_product_field' );

function dotkala_save_product_extras( $product ) {
	if ( ! $product instanceof WC_Product || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
		return;
	}

	if ( isset( $_POST['_dotkala_video_url'] ) ) {
		$video_url = esc_url_raw( wp_unslash( $_POST['_dotkala_video_url'] ) );
		$product->update_meta_data( '_dotkala_video_url', $video_url );
	}
	if ( isset( $_POST['_dotkala_size_guide'] ) ) {
		$product->update_meta_data( '_dotkala_size_guide', wp_kses_post( wp_unslash( $_POST['_dotkala_size_guide'] ) ) );
	}
	if ( isset( $_POST['_dotkala_related_ids_present'] ) ) {
		$selected = isset( $_POST['_dotkala_related_ids'] ) && is_array( $_POST['_dotkala_related_ids'] )
			? wp_unslash( $_POST['_dotkala_related_ids'] )
			: array();
		$ids = array_unique( array_map( 'absint', array_filter( $selected, 'is_scalar' ) ) );
		$ids = array_diff( $ids, array( $product->get_id(), 0 ) );
		$ids = array_slice( $ids, 0, 20 );
		$ids = array_values( array_filter( $ids, static function ( $id ) {
			return 'product' === get_post_type( $id );
		} ) );
		if ( $ids ) {
			$product->update_meta_data( '_dotkala_related_ids', $ids );
		} else {
			$product->delete_meta_data( '_dotkala_related_ids' );
		}
	}
}
add_action( 'woocommerce_admin_process_product_object', 'dotkala_save_product_extras' );

/** Affects both the native product summary and Elementor related collections. */
function dotkala_selected_related_products( $automatic, $product_id, $args ) {
	$product = wc_get_product( $product_id );
	$selected = $product ? $product->get_meta( '_dotkala_related_ids' ) : array();
	if ( ! is_array( $selected ) || ! $selected ) {
		return $automatic;
	}

	$selected = array_diff( $selected, $args['excluded_ids'] ?? array( $product_id ) );
	$visible = array_filter( $selected, static function ( $id ) {
		$related = wc_get_product( $id );
		return $related
			&& 'publish' === $related->get_status()
			&& in_array( $related->get_catalog_visibility(), array( 'visible', 'catalog' ), true )
			&& $related->is_visible();
	} );
	return $visible ? array_values( $visible ) : $automatic;
}
add_filter( 'woocommerce_related_products', 'dotkala_selected_related_products', 10, 3 );

function dotkala_product_extras_tabs( $tabs ) {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return $tabs;
	}
	$video = $product->get_meta( '_dotkala_video_url' );
	$guide = $product->get_meta( '_dotkala_size_guide' );
	if ( $video ) {
		$tabs['dotkala_video'] = array(
			'title'    => __( 'Product video', 'dotkala' ),
			'priority' => 35,
			'callback' => 'dotkala_product_video_tab',
		);
	}
	if ( $guide ) {
		$tabs['dotkala_size_guide'] = array(
			'title'    => __( 'Size guide', 'dotkala' ),
			'priority' => 36,
			'callback' => 'dotkala_product_size_guide_tab',
		);
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'dotkala_product_extras_tabs' );

function dotkala_product_video_tab() {
	global $product;
	$video = $product instanceof WC_Product ? $product->get_meta( '_dotkala_video_url' ) : '';
	$embed = $video ? wp_oembed_get( $video ) : false;
	if ( $embed ) {
		echo wp_kses( $embed, array( 'iframe' => array( 'src' => true, 'width' => true, 'height' => true, 'title' => true, 'frameborder' => true, 'allow' => true, 'allowfullscreen' => true, 'loading' => true ), 'div' => array( 'class' => true ) ) );
	} elseif ( $video ) {
		echo '<p><a href="' . esc_url( $video ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Watch product video', 'dotkala' ) . '</a></p>';
	}
}

function dotkala_product_size_guide_tab() {
	global $product;
	$guide = $product instanceof WC_Product ? $product->get_meta( '_dotkala_size_guide' ) : '';
	if ( $guide ) {
		echo wp_kses_post( wpautop( $guide ) );
	}
}
