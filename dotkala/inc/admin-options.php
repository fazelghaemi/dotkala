<?php
/** Native Dotkala settings, stored in the same theme mods as the Customizer. */
defined( 'ABSPATH' ) || exit;

function dotkala_admin_field_groups() {
	return array(
		'templates' => array(
			'title' => __( 'Dynamic Elementor layouts', 'dotkala' ),
			'fields' => array(
				'template_product' => array( __( 'Single product template', 'dotkala' ), 'select', dotkala_builder_template_choices() ),
				'template_shop' => array( __( 'Shop and product taxonomy template', 'dotkala' ), 'select', dotkala_builder_template_choices() ),
				'template_post' => array( __( 'Single post template', 'dotkala' ), 'select', dotkala_builder_template_choices() ),
				'template_post_archive' => array( __( 'Post archive template', 'dotkala' ), 'select', dotkala_builder_template_choices() ),
				'template_search' => array( __( 'Search results template', 'dotkala' ), 'select', dotkala_builder_template_choices() ),
				'template_not_found' => array( __( '404 page template', 'dotkala' ), 'select', dotkala_builder_template_choices() ),
			),
		),
		'general' => array(
			'title' => __( 'General', 'dotkala' ),
			'fields' => array(
				'favicon' => array( __( 'Favicon image', 'dotkala' ), 'media' ),
				'favicon_retina' => array( __( 'Retina favicon image', 'dotkala' ), 'media' ),
				'woocommerce_notice_toast' => array( __( 'Show WooCommerce notices as toasts', 'dotkala' ), 'checkbox' ),
				'woocommerce_notice_desktop_position' => array( __( 'WooCommerce notice position on desktop', 'dotkala' ), 'select', dotkala_notice_position_choices(), 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_mobile_position' => array( __( 'WooCommerce notice position on mobile', 'dotkala' ), 'select', dotkala_notice_position_choices(), 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_desktop_timeout' => array( __( 'WooCommerce notice duration on desktop (seconds)', 'dotkala' ), 'number', 0, 60, 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_mobile_timeout' => array( __( 'WooCommerce notice duration on mobile (seconds)', 'dotkala' ), 'number', 0, 60, 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_close_button' => array( __( 'Show WooCommerce notice close button', 'dotkala' ), 'checkbox', 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_close_on_click' => array( __( 'Close WooCommerce notice when clicked', 'dotkala' ), 'checkbox', 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_progress_bar' => array( __( 'Show WooCommerce notice progress bar', 'dotkala' ), 'checkbox', 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_pause_on_hover' => array( __( 'Pause WooCommerce notice on hover', 'dotkala' ), 'checkbox', 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_drag' => array( __( 'Allow dismissing WooCommerce notices by dragging', 'dotkala' ), 'checkbox', 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_close_on_escape' => array( __( 'Close WooCommerce notices with Escape', 'dotkala' ), 'checkbox', 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_transition_in' => array( __( 'WooCommerce notice entrance animation', 'dotkala' ), 'select', dotkala_notice_entrance_choices(), 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'woocommerce_notice_transition_out' => array( __( 'WooCommerce notice exit animation', 'dotkala' ), 'select', dotkala_notice_exit_choices(), 'condition' => array( 'woocommerce_notice_toast', '1' ) ),
				'preloader_enabled' => array( __( 'Enable page preloader', 'dotkala' ), 'checkbox' ),
				'preloader_type' => array( __( 'Preloader style', 'dotkala' ), 'select', array( 'spinner' => __( 'Spinner', 'dotkala' ), 'dots' => __( 'Dots', 'dotkala' ), 'pulse' => __( 'Pulse', 'dotkala' ), 'double' => __( 'Double ring', 'dotkala' ) ), 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_background' => array( __( 'Preloader background color', 'dotkala' ), 'color', 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_color' => array( __( 'Preloader color', 'dotkala' ), 'color', 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_image' => array( __( 'Preloader image', 'dotkala' ), 'media', 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_image_width' => array( __( 'Preloader image width (px)', 'dotkala' ), 'number', 1, 600, 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_image_height' => array( __( 'Preloader image height (px)', 'dotkala' ), 'number', 1, 600, 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_image_margin_top' => array( __( 'Preloader image top margin (px)', 'dotkala' ), 'number', 0, 200, 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_image_margin_right' => array( __( 'Preloader image right margin (px)', 'dotkala' ), 'number', 0, 200, 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_image_margin_bottom' => array( __( 'Preloader image bottom margin (px)', 'dotkala' ), 'number', 0, 200, 'condition' => array( 'preloader_enabled', '1' ) ),
				'preloader_image_margin_left' => array( __( 'Preloader image left margin (px)', 'dotkala' ), 'number', 0, 200, 'condition' => array( 'preloader_enabled', '1' ) ),
				'topbar_enabled' => array( __( 'Enable top bar', 'dotkala' ), 'checkbox' ),
				'topbar_type' => array( __( 'Top bar content type', 'dotkala' ), 'select', array( 'text' => __( 'Text', 'dotkala' ), 'image' => __( 'Responsive image or GIF', 'dotkala' ), 'image_slider' => __( 'Full-width image slider', 'dotkala' ), 'text_slider' => __( 'Vertical text slider', 'dotkala' ) ), 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_height_desktop' => array( __( 'Top bar desktop height (px)', 'dotkala' ), 'number', 24, 200, 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_height_mobile' => array( __( 'Top bar mobile height (px)', 'dotkala' ), 'number', 24, 160, 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_sticky' => array( __( 'Sticky top bar', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_delay' => array( __( 'Top bar display delay (ms)', 'dotkala' ), 'number', 0, 10000, 'step' => 100, 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_duration' => array( __( 'Top bar open and close animation duration (ms)', 'dotkala' ), 'number', 100, 2000, 'step' => 50, 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_z_index' => array( __( 'Top bar z-index', 'dotkala' ), 'number', 1, 99999, 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_display_device' => array( __( 'Top bar device visibility', 'dotkala' ), 'select', array( 'all' => __( 'All devices', 'dotkala' ), 'desktop' => __( 'Desktop only', 'dotkala' ), 'mobile' => __( 'Mobile and tablet only', 'dotkala' ) ), 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_remember_close' => array( __( 'Remember closing the top bar', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_remember_hours' => array( __( 'Hours to keep the top bar closed', 'dotkala' ), 'number', 1, 720, 'condition' => array( 'topbar_remember_close', '1' ) ),
				'topbar_exclude_contexts' => array( __( 'Hide top bar on selected page types', 'dotkala' ), 'textarea', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_exclude_ids' => array( __( 'Hide top bar on content IDs', 'dotkala' ), 'text', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_exclude_product_terms' => array( __( 'Hide top bar on product categories or tags', 'dotkala' ), 'text', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_home_only' => array( __( 'Show top bar on homepage only (legacy)', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_desktop_only' => array( __( 'Show top bar on desktop only (legacy)', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_text' => array( __( 'Top bar message', 'dotkala' ), 'text', 'condition' => array( 'topbar_type', 'text' ) ),
				'topbar_text_color' => array( __( 'Top bar text color', 'dotkala' ), 'color', 'condition' => array( 'topbar_type', array( 'text', 'text_slider' ) ) ),
				'topbar_text_center' => array( __( 'Center top bar text', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_type', 'text' ) ),
				'topbar_marquee_enable' => array( __( 'Scroll long top bar message', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_type', 'text' ) ),
				'topbar_marquee_speed' => array( __( 'Top bar message scroll speed (seconds)', 'dotkala' ), 'number', 12, 120, 'condition' => array( 'topbar_marquee_enable', '1' ) ),
				'topbar_image_desktop' => array( __( 'Top bar desktop image or GIF', 'dotkala' ), 'media', 'condition' => array( 'topbar_type', 'image' ) ),
				'topbar_image_mobile' => array( __( 'Top bar mobile image or GIF', 'dotkala' ), 'media', 'condition' => array( 'topbar_type', 'image' ) ),
				'topbar_image_alt' => array( __( 'Top bar image alternative text', 'dotkala' ), 'text', 'condition' => array( 'topbar_type', 'image' ) ),
				'topbar_image_url' => array( __( 'Top bar image link', 'dotkala' ), 'url', 'condition' => array( 'topbar_type', 'image' ) ),
				'topbar_image_fit' => array( __( 'Top bar image fit', 'dotkala' ), 'select', array( 'cover' => __( 'Cover', 'dotkala' ), 'contain' => __( 'Contain', 'dotkala' ), 'fill' => __( 'Stretch', 'dotkala' ), 'none' => __( 'Original size', 'dotkala' ) ), 'condition' => array( 'topbar_type', array( 'image', 'image_slider' ) ) ),
				'topbar_image_position' => array( __( 'Top bar image position', 'dotkala' ), 'select', array( 'center center' => __( 'Center', 'dotkala' ), 'center top' => __( 'Top center', 'dotkala' ), 'center bottom' => __( 'Bottom center', 'dotkala' ), 'right center' => __( 'Right center', 'dotkala' ), 'left center' => __( 'Left center', 'dotkala' ) ), 'condition' => array( 'topbar_type', array( 'image', 'image_slider' ) ) ),
				'topbar_image_bg_color' => array( __( 'Top bar image background color', 'dotkala' ), 'color', 'condition' => array( 'topbar_type', array( 'image', 'image_slider' ) ) ),
				'topbar_slider_images' => array( __( 'Top bar image slider items', 'dotkala' ), 'repeater', array(
					'desktop_image' => array( __( 'Desktop image', 'dotkala' ), 'media' ),
					'mobile_image' => array( __( 'Mobile image', 'dotkala' ), 'media' ),
					'url' => array( __( 'Link', 'dotkala' ), 'url' ),
					'alt' => array( __( 'Alternative text', 'dotkala' ), 'text' ),
				), 'condition' => array( 'topbar_type', 'image_slider' ) ),
				'topbar_slider_effect' => array( __( 'Top bar image slider effect', 'dotkala' ), 'select', array( 'slide' => __( 'Slide', 'dotkala' ), 'fade' => __( 'Fade', 'dotkala' ) ), 'condition' => array( 'topbar_type', 'image_slider' ) ),
				'topbar_slider_delay' => array( __( 'Top bar image slide interval (ms)', 'dotkala' ), 'number', 800, 10000, 'step' => 100, 'condition' => array( 'topbar_type', 'image_slider' ) ),
				'topbar_slider_duration' => array( __( 'Top bar image slide duration (ms)', 'dotkala' ), 'number', 100, 2000, 'step' => 50, 'condition' => array( 'topbar_type', 'image_slider' ) ),
				'topbar_text_slider_items' => array( __( 'Top bar text slider items', 'dotkala' ), 'repeater', array(
					'icon' => array( __( 'Icon image', 'dotkala' ), 'media' ),
					'text' => array( __( 'Text', 'dotkala' ), 'text' ),
					'color' => array( __( 'Text color', 'dotkala' ), 'color' ),
					'url' => array( __( 'Link', 'dotkala' ), 'url' ),
				), 'condition' => array( 'topbar_type', 'text_slider' ) ),
				'topbar_text_slider_height' => array( __( 'Top bar text slider height (px)', 'dotkala' ), 'number', 24, 200, 'condition' => array( 'topbar_type', 'text_slider' ) ),
				'topbar_text_slider_delay' => array( __( 'Top bar text slide interval (ms)', 'dotkala' ), 'number', 800, 10000, 'step' => 100, 'condition' => array( 'topbar_type', 'text_slider' ) ),
				'topbar_text_slider_duration' => array( __( 'Top bar text slide duration (ms)', 'dotkala' ), 'number', 100, 2000, 'step' => 50, 'condition' => array( 'topbar_type', 'text_slider' ) ),
				'topbar_bg_color' => array( __( 'Top bar background color', 'dotkala' ), 'color', 'condition' => array( 'topbar_type', array( 'text', 'text_slider' ) ) ),
				'topbar_bg_image' => array( __( 'Top bar background image (legacy)', 'dotkala' ), 'media', 'condition' => array( 'topbar_type', 'text' ) ),
				'topbar_close' => array( __( 'Show top bar close button', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_close_color' => array( __( 'Top bar close button color', 'dotkala' ), 'color', 'condition' => array( 'topbar_close', '1' ) ),
				'topbar_link_new_tab' => array( __( 'Open top bar links in a new tab', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_enabled', '1' ) ),
				'topbar_button_enabled' => array( __( 'Show top bar action button', 'dotkala' ), 'checkbox', 'condition' => array( 'topbar_type', 'text' ) ),
				'topbar_button_text' => array( __( 'Top bar button text', 'dotkala' ), 'text', 'condition' => array( 'topbar_button_enabled', '1' ) ),
				'topbar_button_url' => array( __( 'Top bar button link', 'dotkala' ), 'url', 'condition' => array( 'topbar_button_enabled', '1' ) ),
				'topbar_button_color' => array( __( 'Top bar button text color', 'dotkala' ), 'color', 'condition' => array( 'topbar_button_enabled', '1' ) ),
				'topbar_button_bg_color' => array( __( 'Top bar button background color', 'dotkala' ), 'color', 'condition' => array( 'topbar_button_enabled', '1' ) ),
			),
		),
		'design' => array(
			'title' => __( 'Design and colors', 'dotkala' ),
			'fields' => array(
				'accent' => array( __( 'Accent color', 'dotkala' ), 'color' ),
				'accent_hover' => array( __( 'Accent hover color', 'dotkala' ), 'color' ),
				'text_color' => array( __( 'Body text color', 'dotkala' ), 'color' ),
				'container_width' => array( __( 'Container width (px)', 'dotkala' ), 'number', 960, 1600 ),
				'radius' => array( __( 'Corner radius (px)', 'dotkala' ), 'number', 0, 30 ),
				'dark_mode_toggle' => array( __( 'Show dark mode toggle', 'dotkala' ), 'checkbox' ),
			),
		),
		'header' => array(
			'title' => __( 'Header', 'dotkala' ),
			'fields' => array(
				'header_layout' => array( __( 'Header layout', 'dotkala' ), 'select', array( 'marketplace' => __( 'Marketplace', 'dotkala' ), 'classic' => __( 'Classic — logo left, menu center', 'dotkala' ), 'centered' => __( 'Centered — logo centered, menu below', 'dotkala' ), 'minimal' => __( 'Minimal — logo left, menu right', 'dotkala' ) ) ),
				'sticky_header' => array( __( 'Sticky header', 'dotkala' ), 'checkbox' ),
				'header_phone' => array( __( 'Phone number', 'dotkala' ), 'text' ),
				'header_email' => array( __( 'Email address', 'dotkala' ), 'email' ),
			),
		),
		'shop' => array(
			'title' => __( 'Shop', 'dotkala' ),
			'fields' => array(
				'shop_columns' => array( __( 'Products per row', 'dotkala' ), 'select', array( 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6' ) ),
				'product_card_style' => array( __( 'طراحی کارت محصول', 'dotkala' ), 'select', dotkala_card_style_choices() ),
				'shop_per_page' => array( __( 'Products per page', 'dotkala' ), 'number', 4, 48 ),
				'product_hover' => array( __( 'Product image hover', 'dotkala' ), 'select', array( 'swap' => __( 'Swap to gallery image', 'dotkala' ), 'zoom' => __( 'Zoom image', 'dotkala' ), 'fade' => __( 'Fade overlay', 'dotkala' ), 'none' => __( 'None', 'dotkala' ) ) ),
				'show_badges' => array( __( 'Product badges', 'dotkala' ), 'checkbox' ),
				'quick_view' => array( __( 'Quick view', 'dotkala' ), 'checkbox' ),
				'wishlist' => array( __( 'Wishlist', 'dotkala' ), 'checkbox' ),
				'compare' => array( __( 'Compare', 'dotkala' ), 'checkbox' ),
				'sticky_add_to_cart' => array( __( 'Sticky add to cart bar', 'dotkala' ), 'checkbox' ),
				'shop_filters' => array( __( 'Shop filters sidebar', 'dotkala' ), 'checkbox' ),
				'service_shipping' => array( __( 'Shipping service message', 'dotkala' ), 'text' ),
				'service_returns' => array( __( 'Returns service message', 'dotkala' ), 'text' ),
				'service_checkout' => array( __( 'Checkout service message', 'dotkala' ), 'text' ),
			),
		),
		'blog' => array(
			'title' => __( 'Blog', 'dotkala' ),
			'fields' => array( 'blog_layout' => array( __( 'Blog layout', 'dotkala' ), 'select', array( 'grid' => __( 'Grid', 'dotkala' ), 'list' => __( 'List', 'dotkala' ) ) ) ),
		),
		'footer' => array(
			'title' => __( 'Footer', 'dotkala' ),
			'fields' => array(
				'footer_columns' => array( __( 'Footer columns', 'dotkala' ), 'select', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ) ),
				'footer_text' => array( __( 'Footer intro text', 'dotkala' ), 'textarea' ),
				'footer_copyright' => array( __( 'Copyright text', 'dotkala' ), 'text' ),
				'newsletter_enabled' => array( __( 'Footer newsletter form', 'dotkala' ), 'checkbox' ),
				'back_to_top' => array( __( 'Back to top button', 'dotkala' ), 'checkbox' ),
			),
		),
	);
}

function dotkala_notice_position_choices() {
	return array(
		'bottom-right'  => __( 'Bottom right', 'dotkala' ),
		'bottom-left'   => __( 'Bottom left', 'dotkala' ),
		'bottom-center' => __( 'Bottom center', 'dotkala' ),
		'top-right'     => __( 'Top right', 'dotkala' ),
		'top-left'      => __( 'Top left', 'dotkala' ),
		'top-center'    => __( 'Top center', 'dotkala' ),
		'center'        => __( 'Center of screen', 'dotkala' ),
	);
}

function dotkala_notice_entrance_choices() {
	return array(
		'slide'       => __( 'Slide', 'dotkala' ),
		'fade'        => __( 'Fade', 'dotkala' ),
		'fade-top'    => __( 'Fade from top', 'dotkala' ),
		'fade-bottom' => __( 'Fade from bottom', 'dotkala' ),
		'fade-right'  => __( 'Fade from right', 'dotkala' ),
		'fade-left'   => __( 'Fade from left', 'dotkala' ),
		'bounce-top'  => __( 'Bounce from top', 'dotkala' ),
		'bounce-bottom' => __( 'Bounce from bottom', 'dotkala' ),
		'flip'        => __( 'Horizontal flip', 'dotkala' ),
	);
}

function dotkala_notice_exit_choices() {
	return array(
		'fade'       => __( 'Fade', 'dotkala' ),
		'fade-top'   => __( 'Fade to top', 'dotkala' ),
		'fade-bottom' => __( 'Fade to bottom', 'dotkala' ),
		'fade-right' => __( 'Fade to right', 'dotkala' ),
		'fade-left'  => __( 'Fade to left', 'dotkala' ),
		'flip'       => __( 'Horizontal flip', 'dotkala' ),
	);
}

function dotkala_admin_options_error( $message ) {
	if ( wp_doing_ajax() ) {
		wp_send_json_error( array( 'message' => $message ), 400 );
	}
	wp_die( esc_html( $message ) );
}

function dotkala_admin_render_repeater_row( $group_key, $index, $fields, $values = array() ) {
	?>
	<div class="dk-admin-repeater-row">
		<?php foreach ( $fields as $subkey => $subfield ) : ?>
			<?php
			$input_id = 'dotkala-' . $group_key . '-' . $index . '-' . $subkey;
			$name     = 'dotkala[' . $group_key . '][' . $index . '][' . $subkey . ']';
			$value    = isset( $values[ $subkey ] ) ? $values[ $subkey ] : '';
			?>
			<div class="dk-admin-repeater-control">
				<label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $subfield[0] ); ?></label>
				<?php if ( 'media' === $subfield[1] ) : ?>
					<input id="<?php echo esc_attr( $input_id ); ?>" type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
					<span class="dk-admin-media-preview"><?php if ( $value ) : echo wp_get_attachment_image( absint( $value ), 'thumbnail' ); endif; ?></span>
					<button type="button" class="button dk-admin-media-select" data-media-target="<?php echo esc_attr( $input_id ); ?>"><?php esc_html_e( 'Choose image', 'dotkala' ); ?></button>
					<button type="button" class="button dk-admin-media-remove" data-media-target="<?php echo esc_attr( $input_id ); ?>" <?php disabled( ! $value ); ?>><?php esc_html_e( 'Remove image', 'dotkala' ); ?></button>
				<?php else : ?>
					<input id="<?php echo esc_attr( $input_id ); ?>" type="<?php echo esc_attr( $subfield[1] ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<button type="button" class="button dk-admin-repeater-remove"><?php esc_html_e( 'Remove item', 'dotkala' ); ?></button>
	</div>
	<?php
}

function dotkala_admin_save_options() {
	if ( ! current_user_can( 'manage_options' ) ) {
		dotkala_admin_options_error( __( 'You are not allowed to manage these settings.', 'dotkala' ) );
	}
	check_admin_referer( 'dotkala_save_options' );
	$section = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	$groups = dotkala_admin_field_groups();
	if ( ! isset( $groups[ $section ] ) ) {
		dotkala_admin_options_error( __( 'Invalid settings section.', 'dotkala' ) );
	}
	$values = isset( $_POST['dotkala'] ) && is_array( $_POST['dotkala'] ) ? wp_unslash( $_POST['dotkala'] ) : array();
	$sanitized = array();
	foreach ( $groups[ $section ]['fields'] as $key => $field ) {
		$raw = isset( $values[ $key ] ) ? $values[ $key ] : '';
		if ( 'repeater' === $field[1] ) {
			$raw = is_array( $raw ) ? $raw : array();
		} elseif ( ! is_scalar( $raw ) ) {
			$raw = '';
		}
		switch ( $field[1] ) {
			case 'checkbox': $value = ! empty( $raw ); break;
			case 'color':
				$value = sanitize_hex_color( $raw );
				if ( '' !== $raw && ! $value ) {
					dotkala_admin_options_error( __( 'Please enter a valid color.', 'dotkala' ) );
				}
				break;
			case 'number':
				if ( ! is_numeric( $raw ) ) {
					dotkala_admin_options_error( __( 'Please enter a valid number.', 'dotkala' ) );
				}
				$value = min( $field[3], max( $field[2], intval( $raw ) ) );
				break;
			case 'select':
				if ( ! array_key_exists( (string) $raw, $field[2] ) ) {
					dotkala_admin_options_error( __( 'Please select a valid option.', 'dotkala' ) );
				}
				$value = $raw;
				break;
			case 'media':
				$value = absint( $raw );
				if ( $value && ! wp_attachment_is_image( $value ) ) {
					dotkala_admin_options_error( __( 'Please select a valid image.', 'dotkala' ) );
				}
				break;
			case 'email': $value = sanitize_email( $raw ); break;
			case 'url': $value = esc_url_raw( $raw ); break;
			case 'textarea': $value = sanitize_textarea_field( $raw ); break;
			case 'repeater':
				$value = array();
				foreach ( array_slice( $raw, 0, 50, true ) as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean_row = array();
					foreach ( $field[2] as $subkey => $subfield ) {
						$item = isset( $row[ $subkey ] ) && is_scalar( $row[ $subkey ] ) ? $row[ $subkey ] : '';
						if ( 'media' === $subfield[1] ) {
							$item = absint( $item );
							if ( $item && ! wp_attachment_is_image( $item ) ) {
								dotkala_admin_options_error( __( 'Please select a valid image.', 'dotkala' ) );
							}
						} elseif ( 'url' === $subfield[1] ) {
							$item = esc_url_raw( $item );
						} elseif ( 'color' === $subfield[1] ) {
							$color = sanitize_hex_color( $item );
							if ( '' !== $item && ! $color ) {
								dotkala_admin_options_error( __( 'Please enter a valid color.', 'dotkala' ) );
							}
							$item = $color;
						} else {
							$item = sanitize_text_field( $item );
						}
						$clean_row[ $subkey ] = $item;
					}
					if ( 'topbar_text_slider_items' === $key && empty( $clean_row['text'] ) ) {
						continue;
					}
					if ( 'topbar_slider_images' === $key && array_filter( $clean_row ) && empty( $clean_row['desktop_image'] ) && empty( $clean_row['mobile_image'] ) ) {
						dotkala_admin_options_error( __( 'Each image slider item needs a desktop or mobile image.', 'dotkala' ) );
					}
					if ( array_filter( $clean_row ) ) {
						$value[] = $clean_row;
					}
				}
				break;
			default: $value = sanitize_text_field( $raw );
		}
		$sanitized[ $key ] = $value;
	}
	if ( 'general' === $section && ! empty( $sanitized['topbar_enabled'] ) && 'image' === $sanitized['topbar_type'] && empty( $sanitized['topbar_image_desktop'] ) && empty( $sanitized['topbar_image_mobile'] ) ) {
		dotkala_admin_options_error( __( 'Select a desktop or mobile image for the top bar.', 'dotkala' ) );
	}
	if ( 'general' === $section && ! empty( $sanitized['topbar_enabled'] ) && 'image_slider' === $sanitized['topbar_type'] && empty( $sanitized['topbar_slider_images'] ) ) {
		dotkala_admin_options_error( __( 'Add at least one image to the top bar slider.', 'dotkala' ) );
	}
	if ( 'general' === $section && ! empty( $sanitized['topbar_enabled'] ) && 'text_slider' === $sanitized['topbar_type'] && empty( $sanitized['topbar_text_slider_items'] ) ) {
		dotkala_admin_options_error( __( 'Add at least one text item to the top bar slider.', 'dotkala' ) );
	}
	foreach ( $sanitized as $key => $value ) {
		set_theme_mod( 'dotkala_' . $key, $value );
	}
	if ( wp_doing_ajax() ) {
		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'dotkala' ) ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=dotkala-settings&section=' . rawurlencode( $section ) . '&updated=1' ) );
	exit;
}
add_action( 'admin_post_dotkala_save_options', 'dotkala_admin_save_options' );
add_action( 'wp_ajax_dotkala_save_options', 'dotkala_admin_save_options' );

function dotkala_admin_options_form( $section ) {
	$groups = dotkala_admin_field_groups();
	if ( ! isset( $groups[ $section ] ) ) {
		return;
	}
	$fields = $groups[ $section ]['fields'];
	$panels = dotkala_admin_panels( $section );
	$selected_panel = isset( $_GET['panel'] ) && is_scalar( $_GET['panel'] ) ? sanitize_key( wp_unslash( $_GET['panel'] ) ) : '';
	if ( ! isset( $panels[$selected_panel] ) ) { $selected_panel = array_key_first( $panels ); }
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" class="dk-admin-options">
		<?php wp_nonce_field( 'dotkala_save_options' ); ?>
		<input type="hidden" name="action" value="dotkala_save_options">
		<input type="hidden" name="section" value="<?php echo esc_attr( $section ); ?>">
		<h2><?php echo esc_html( $groups[ $section ]['title'] ); ?></h2>
		<?php if ( count( $panels ) > 1 ) : ?><nav class="dk-admin-panel-tabs" aria-label="<?php esc_attr_e( 'زیر‌بخش تنظیمات', 'dotkala' ); ?>"><?php foreach ( $panels as $panel => $label ) : ?><button type="button" data-dk-settings-panel="<?php echo esc_attr( $panel ); ?>" aria-pressed="<?php echo $selected_panel === $panel ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button><?php endforeach; ?></nav><?php endif; ?>
		<?php if ( 'templates' === $section ) : ?>
			<p><?php esc_html_e( 'Create and publish a saved Elementor template using Dotkala widgets, then assign it here. Choose the default layout to restore the native theme design.', 'dotkala' ); ?> <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=elementor_library' ) ); ?>"><?php esc_html_e( 'Manage saved templates', 'dotkala' ); ?></a></p>
		<?php endif; ?>
		<div class="dk-admin-fields">
		<?php foreach ( $fields as $key => $field ) : $value = dotkala_option( $key ); $condition = isset( $field['condition'] ) ? $field['condition'] : array(); ?>
			<?php $master = ''; foreach ( array( 'topbar_' => 'topbar_enabled', 'preloader_' => 'preloader_enabled', 'woocommerce_notice_' => 'woocommerce_notice_toast' ) as $prefix => $toggle ) { if ( 0 === strpos( $key, $prefix ) && $key !== $toggle ) { $master = $toggle; break; } } ?>
			<div class="dk-admin-field<?php echo 'checkbox' === $field[1] ? ' dk-admin-field--toggle' : ''; echo dotkala_admin_field_panel( $section, $key ) !== $selected_panel ? ' dk-panel-hidden' : ''; ?>" data-dk-field-panel="<?php echo esc_attr( dotkala_admin_field_panel( $section, $key ) ); ?>" <?php if ( $master ) : ?>data-setting-master="<?php echo esc_attr( $master ); ?>"<?php endif; ?> <?php if ( $condition ) : ?>data-setting-condition="<?php echo esc_attr( wp_json_encode( $condition ) ); ?>"<?php endif; ?>>
			<label for="dotkala-<?php echo esc_attr( $key ); ?>"><span><?php echo esc_html( $field[0] ); ?></span></label>
			<?php if ( 'select' === $field[1] ) : ?>
				<select id="dotkala-<?php echo esc_attr( $key ); ?>" name="dotkala[<?php echo esc_attr( $key ); ?>]">
				<?php foreach ( $field[2] as $choice => $label ) : ?><option value="<?php echo esc_attr( $choice ); ?>" <?php selected( (string) $value, (string) $choice ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
				</select>
			<?php elseif ( 'checkbox' === $field[1] ) : ?>
				<span class="dk-toggle-switch">
					<input id="dotkala-<?php echo esc_attr( $key ); ?>" type="checkbox" role="switch" name="dotkala[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $value ); ?>>
					<span class="dk-toggle-switch__track" aria-hidden="true"></span>
				</span>
			<?php elseif ( 'media' === $field[1] ) : ?>
				<div class="dk-admin-media-control">
				<input id="dotkala-<?php echo esc_attr( $key ); ?>" type="hidden" name="dotkala[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>">
				<span class="dk-admin-media-preview"><?php if ( $value ) : echo wp_get_attachment_image( absint( $value ), 'thumbnail' ); endif; ?></span>
				<button type="button" class="button dk-admin-media-select" data-media-target="dotkala-<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Choose image', 'dotkala' ); ?></button>
				<button type="button" class="button dk-admin-media-remove" data-media-target="dotkala-<?php echo esc_attr( $key ); ?>" <?php disabled( ! $value ); ?>><?php esc_html_e( 'Remove image', 'dotkala' ); ?></button>
				</div>
			<?php elseif ( 'color' === $field[1] ) : ?>
				<div class="dk-admin-color-control"><input type="color" value="<?php echo esc_attr( $value ?: '#ffffff' ); ?>" data-dk-color-picker="dotkala-<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $field[0] ); ?>"><input id="dotkala-<?php echo esc_attr( $key ); ?>" type="text" name="dotkala[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" pattern="#[a-fA-F0-9]{3}([a-fA-F0-9]{3})?" placeholder="<?php esc_attr_e( 'پیش‌فرض', 'dotkala' ); ?>" dir="ltr"></div>
			<?php elseif ( 'textarea' === $field[1] ) : ?>
				<textarea id="dotkala-<?php echo esc_attr( $key ); ?>" name="dotkala[<?php echo esc_attr( $key ); ?>]" rows="4"><?php echo esc_textarea( $value ); ?></textarea>
			<?php elseif ( 'repeater' === $field[1] ) : ?>
				<div class="dk-admin-repeater" data-repeater-key="<?php echo esc_attr( $key ); ?>" data-next-index="<?php echo esc_attr( is_array( $value ) ? count( $value ) : 0 ); ?>">
					<div class="dk-admin-repeater-items">
						<?php if ( is_array( $value ) ) : ?>
							<?php foreach ( $value as $index => $row ) : dotkala_admin_render_repeater_row( $key, $index, $field[2], is_array( $row ) ? $row : array() ); endforeach; ?>
						<?php endif; ?>
					</div>
					<template data-repeater-template><?php dotkala_admin_render_repeater_row( $key, '__INDEX__', $field[2] ); ?></template>
					<button type="button" class="button dk-admin-repeater-add"><?php esc_html_e( 'Add item', 'dotkala' ); ?></button>
				</div>
			<?php else : ?>
				<input id="dotkala-<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" name="dotkala[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" <?php if ( 'number' === $field[1] ) : ?>min="<?php echo esc_attr( $field[2] ); ?>" max="<?php echo esc_attr( $field[3] ); ?>" step="<?php echo esc_attr( isset( $field['step'] ) ? $field['step'] : 1 ); ?>"<?php endif; ?>>
			<?php endif; ?>
			</div>
		<?php endforeach; ?>
		</div>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'dotkala' ); ?></button>
	</form>
	<?php
}
