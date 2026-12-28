<?php
/** Install the Elementor layouts bundled with Dotkala. */
defined( 'ABSPATH' ) || exit;

function dotkala_starter_available() {
	return class_exists( '\Elementor\Plugin' ) && class_exists( 'WooCommerce' ) && wc_get_page_id( 'shop' ) > 0;
}

function dotkala_starter_admin_menu() {
	add_submenu_page(
		'tools.php',
		__( 'Dotkala starter layouts', 'dotkala' ),
		__( 'Dotkala starter layouts', 'dotkala' ),
		'manage_options',
		'dotkala-starter-layouts',
		'dotkala_starter_admin_screen'
	);
}
add_action( 'admin_menu', 'dotkala_starter_admin_menu' );

function dotkala_starter_admin_screen() {
	?>
	<div class="wrap dk-admin">
		<h1><?php esc_html_e( 'Dotkala starter layouts', 'dotkala' ); ?></h1>
		<?php if ( ! dotkala_starter_available() ) : ?>
			<p><?php esc_html_e( 'Activate Elementor and WooCommerce and assign a WooCommerce shop page before installing the layouts.', 'dotkala' ); ?></p>
		<?php else : ?>
			<?php if ( isset( $_GET['dotkala_installed'] ) ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'The starter layouts are active. Open Pages or Elementor to edit them.', 'dotkala' ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'Install the Dotkala storefront pages and templates and assign the homepage, cart, checkout and account pages. Existing page and template content is preserved.', 'dotkala' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="dotkala_install_starter">
				<?php wp_nonce_field( 'dotkala_install_starter' ); ?>
				<?php submit_button( __( 'Install and activate layouts', 'dotkala' ) ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

function dotkala_starter_handle_install() {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		wp_die( esc_html__( 'You are not allowed to manage these settings.', 'dotkala' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'dotkala_install_starter' );
	$result = dotkala_install_starter_layouts();
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=dotkala-starter-layouts&dotkala_installed=1' ), 303 );
	exit;
}
add_action( 'admin_post_dotkala_install_starter', 'dotkala_starter_handle_install' );

function dotkala_install_starter_layouts() {
	if ( ! dotkala_starter_available() ) {
		return new WP_Error( 'dotkala_starter_dependencies', __( 'Activate Elementor and WooCommerce and assign a WooCommerce shop page before installing the layouts.', 'dotkala' ) );
	}
	if ( ! add_option( 'dotkala_starter_install_lock', time(), '', false ) ) {
		return new WP_Error( 'dotkala_starter_running', __( 'A starter layout installation is already running.', 'dotkala' ) );
	}
	try {
		$file = DOTKALA_DIR . '/assets/demo/starter-layouts.json';
		$layouts = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : null;
		if ( empty( $layouts['pages']['home'] ) || empty( $layouts['templates'] ) ) {
			return new WP_Error( 'dotkala_starter_layouts', __( 'The starter layout file could not be loaded.', 'dotkala' ) );
		}

		$groups = array(
			'pages' => array( 'page', '_dotkala_designed_page', 'dotkala_designed_pages', 'wp-page' ),
			'templates' => array( 'elementor_library', '_dotkala_designed_template', 'dotkala_designed_templates', 'section' ),
		);
		$page_options = array( 'cart' => 'cart', 'checkout' => 'checkout', 'myaccount' => 'account' );
		$commerce = array();
		foreach ( array( 'cart', 'checkout' ) as $key ) {
			$id = wc_get_page_id( $key );
			$content = get_post_meta( $id, '_dotkala_commerce_block_content', true ) ?: get_post_field( 'post_content', $id );
			$commerce[ $key ] = has_block( 'woocommerce/' . $key, $content ) ? $content : '[woocommerce_' . $key . ']';
		}

		$replacements = array(
			'{{home}}'       => home_url( '/' ),
			'{{shop}}'       => wc_get_page_permalink( 'shop' ),
			'{{assets}}'     => DOTKALA_URI . '/assets',
			'{{store_name}}' => get_bloginfo( 'name' ),
		);
		$documents = array();
		$pending = array();
		foreach ( $groups as $group => list( $type, $marker, $option, $elementor_type ) ) {
			$known = (array) get_option( $option, array() );
			foreach ( $layouts[ $group ] as $key => $layout ) {
				$id = absint( $known[ $key ] ?? 0 );
				if ( $type !== get_post_type( $id ) || $key !== get_post_meta( $id, $marker, true ) || 'publish' !== get_post_status( $id ) ) {
					$id = wp_insert_post( array(
						'post_type'    => $type,
						'post_status'  => 'publish',
						'post_name'    => 'dotkala-' . $key,
						'post_title'   => $layout['title'],
						'post_content' => $commerce[ $key ] ?? '',
						'meta_input'   => array( $marker => $key ),
					), true );
					if ( is_wp_error( $id ) ) {
						return $id;
					}
					$known[ $key ] = $id;
					update_option( $option, $known, false );
				}
				if ( 'builder' !== get_post_meta( $id, '_elementor_edit_mode', true ) && '' === get_post_meta( $id, '_elementor_data', true ) ) {
					$pending[ $id ] = array( 'type' => $elementor_type, 'elements' => $layout['elements'] );
				}
				$documents[ $group ][ $key ] = $id;
				if ( 'pages' === $group ) {
					$replacements[ '{{page:' . $key . '}}' ] = get_permalink( $id );
				}
			}
		}

		foreach ( $pending as $id => $layout ) {
			array_walk_recursive( $layout['elements'], static function ( &$value ) use ( $replacements ) {
				if ( is_string( $value ) ) {
					$value = strtr( $value, $replacements );
				}
			} );
			update_post_meta( $id, '_elementor_template_type', $layout['type'] );
			update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $layout['elements'] ) ) );
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		}

		$commerce_backup = array();
		foreach ( $page_options as $key => $page ) {
			$commerce_backup[ $key ] = wc_get_page_id( $key );
		}
		add_option( 'dotkala_commerce_design_backup', $commerce_backup, '', false );
		add_option( 'dotkala_home_design_backup', array( 'show_on_front' => get_option( 'show_on_front' ), 'page_on_front' => get_option( 'page_on_front' ) ), '', false );
		$template_backup = array();
		foreach ( $documents['templates'] as $location => $id ) {
			$template_backup[ $location ] = get_theme_mod( 'dotkala_template_' . $location, '' );
		}
		add_option( 'dotkala_template_design_backup', $template_backup, '', false );

		foreach ( $page_options as $key => $page ) {
			update_option( 'woocommerce_' . $key . '_page_id', $documents['pages'][ $page ] );
		}
		update_option( 'page_on_front', $documents['pages']['home'] );
		update_option( 'show_on_front', 'page' );
		if ( '' === get_theme_mod( 'dotkala_header_layout', '' ) ) {
			set_theme_mod( 'dotkala_header_layout', 'marketplace' );
		}
		foreach ( $documents['templates'] as $location => $id ) {
			set_theme_mod( 'dotkala_template_' . $location, $id );
		}

		return $documents;
	} finally {
		delete_option( 'dotkala_starter_install_lock' );
	}
}
