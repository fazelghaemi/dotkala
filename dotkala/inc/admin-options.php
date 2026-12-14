<?php
/** Native Dotkala settings, stored in the same theme mods as the Customizer. */
defined( 'ABSPATH' ) || exit;

function dotkala_admin_field_groups() {
	return array(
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
				'header_layout' => array( __( 'Header layout', 'dotkala' ), 'select', array( 'classic' => __( 'Classic — logo left, menu center', 'dotkala' ), 'centered' => __( 'Centered — logo centered, menu below', 'dotkala' ), 'minimal' => __( 'Minimal — logo left, menu right', 'dotkala' ) ) ),
				'sticky_header' => array( __( 'Sticky header', 'dotkala' ), 'checkbox' ),
				'topbar_enabled' => array( __( 'Show top bar', 'dotkala' ), 'checkbox' ),
				'topbar_text' => array( __( 'Top bar message', 'dotkala' ), 'text' ),
				'header_phone' => array( __( 'Phone number', 'dotkala' ), 'text' ),
				'header_email' => array( __( 'Email address', 'dotkala' ), 'email' ),
			),
		),
		'shop' => array(
			'title' => __( 'Shop', 'dotkala' ),
			'fields' => array(
				'shop_columns' => array( __( 'Products per row', 'dotkala' ), 'select', array( 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6' ) ),
				'shop_per_page' => array( __( 'Products per page', 'dotkala' ), 'number', 4, 48 ),
				'product_hover' => array( __( 'Product image hover', 'dotkala' ), 'select', array( 'swap' => __( 'Swap to gallery image', 'dotkala' ), 'zoom' => __( 'Zoom image', 'dotkala' ), 'fade' => __( 'Fade overlay', 'dotkala' ), 'none' => __( 'None', 'dotkala' ) ) ),
				'show_badges' => array( __( 'Product badges', 'dotkala' ), 'checkbox' ),
				'quick_view' => array( __( 'Quick view', 'dotkala' ), 'checkbox' ),
				'wishlist' => array( __( 'Wishlist', 'dotkala' ), 'checkbox' ),
				'compare' => array( __( 'Compare', 'dotkala' ), 'checkbox' ),
				'sticky_add_to_cart' => array( __( 'Sticky add to cart bar', 'dotkala' ), 'checkbox' ),
				'shop_filters' => array( __( 'Shop filters sidebar', 'dotkala' ), 'checkbox' ),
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

function dotkala_admin_save_options() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage these settings.', 'dotkala' ) );
	}
	check_admin_referer( 'dotkala_save_options' );
	$section = isset( $_POST['section'] ) ? sanitize_key( wp_unslash( $_POST['section'] ) ) : '';
	$groups = dotkala_admin_field_groups();
	if ( ! isset( $groups[ $section ] ) ) {
		wp_die( esc_html__( 'Invalid settings section.', 'dotkala' ) );
	}
	$values = isset( $_POST['dotkala'] ) && is_array( $_POST['dotkala'] ) ? wp_unslash( $_POST['dotkala'] ) : array();
	foreach ( $groups[ $section ]['fields'] as $key => $field ) {
		$raw = isset( $values[ $key ] ) && is_scalar( $values[ $key ] ) ? $values[ $key ] : '';
		switch ( $field[1] ) {
			case 'checkbox': $value = ! empty( $raw ); break;
			case 'color': $value = sanitize_hex_color( $raw ); break;
			case 'number': $value = min( $field[3], max( $field[2], absint( $raw ) ) ); break;
			case 'select': $value = array_key_exists( (string) $raw, $field[2] ) ? $raw : array_key_first( $field[2] ); break;
			case 'email': $value = sanitize_email( $raw ); break;
			case 'textarea': $value = sanitize_textarea_field( $raw ); break;
			default: $value = sanitize_text_field( $raw );
		}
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
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" class="dk-admin-options">
		<?php wp_nonce_field( 'dotkala_save_options' ); ?>
		<input type="hidden" name="action" value="dotkala_save_options">
		<input type="hidden" name="section" value="<?php echo esc_attr( $section ); ?>">
		<h2><?php echo esc_html( $groups[ $section ]['title'] ); ?></h2>
		<div class="dk-admin-fields">
		<?php foreach ( $fields as $key => $field ) : $value = dotkala_option( $key ); ?>
			<label class="dk-admin-field" for="dotkala-<?php echo esc_attr( $key ); ?>"><span><?php echo esc_html( $field[0] ); ?></span>
			<?php if ( 'select' === $field[1] ) : ?>
				<select id="dotkala-<?php echo esc_attr( $key ); ?>" name="dotkala[<?php echo esc_attr( $key ); ?>]">
				<?php foreach ( $field[2] as $choice => $label ) : ?><option value="<?php echo esc_attr( $choice ); ?>" <?php selected( (string) $value, (string) $choice ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
				</select>
			<?php elseif ( 'checkbox' === $field[1] ) : ?>
				<input id="dotkala-<?php echo esc_attr( $key ); ?>" type="checkbox" name="dotkala[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $value ); ?>>
			<?php elseif ( 'textarea' === $field[1] ) : ?>
				<textarea id="dotkala-<?php echo esc_attr( $key ); ?>" name="dotkala[<?php echo esc_attr( $key ); ?>]" rows="4"><?php echo esc_textarea( $value ); ?></textarea>
			<?php else : ?>
				<input id="dotkala-<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" name="dotkala[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" <?php if ( 'number' === $field[1] ) : ?>min="<?php echo esc_attr( $field[2] ); ?>" max="<?php echo esc_attr( $field[3] ); ?>"<?php endif; ?>>
			<?php endif; ?>
			</label>
		<?php endforeach; ?>
		</div>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'dotkala' ); ?></button>
	</form>
	<?php
}
