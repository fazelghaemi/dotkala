<?php
/** Central theme settings landing page. */
defined( 'ABSPATH' ) || exit;

function dotkala_admin_menu() {
	$icon_file = DOTKALA_DIR . '/assets/icons/Shopping, Ecommerce/shop.svg';
	$icon      = is_readable( $icon_file ) ? file_get_contents( $icon_file ) : '';
	$icon      = $icon ? 'data:image/svg+xml;base64,' . base64_encode( str_replace( 'currentColor', '#a7aaad', $icon ) ) : 'dashicons-store';
	add_menu_page(
		__( 'Dotkala settings', 'dotkala' ),
		__( 'Dotkala', 'dotkala' ),
		'manage_options',
		'dotkala-settings',
		'dotkala_admin_dashboard',
		$icon,
		3
	);
}
add_action( 'admin_menu', 'dotkala_admin_menu', 0 );

function dotkala_admin_assets( $hook ) {
	wp_register_style( 'dotkala-admin-navigation', false, array(), DOTKALA_VERSION );
	wp_enqueue_style( 'dotkala-admin-navigation' );
	wp_add_inline_style( 'dotkala-admin-navigation', '#toplevel_page_dotkala-settings .wp-submenu{display:none!important}#toplevel_page_dotkala-settings.wp-has-submenu>a:after{display:none}' );
	if ( 'toplevel_page_dotkala-settings' !== $hook && 0 !== strpos( $hook, 'dotkala_page_' ) ) {
		return;
	}
	wp_enqueue_style( 'dotkala-admin', DOTKALA_URI . '/assets/css/admin.css', array(), DOTKALA_VERSION );
	if ( 'toplevel_page_dotkala-settings' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'dotkala-admin-dashboard', DOTKALA_URI . '/assets/js/admin-dashboard.js', array(), DOTKALA_VERSION, true );
	wp_localize_script(
		'dotkala-admin-dashboard',
		'dotkalaAdmin',
		array(
			'routes'       => dotkala_admin_routes(),
			'canonicalRoutes' => array_values( array_map( static function ( $module ) { return $module['route']; }, dotkala_modules() ) ),
			'loading'      => __( 'Loading settings…', 'dotkala' ),
			'loadingError' => __( 'The settings could not be loaded. Please try again.', 'dotkala' ),
			'saving'       => __( 'Saving settings…', 'dotkala' ),
			'unsavedChanges' => __( 'You have unsaved changes. Leave without saving?', 'dotkala' ),
			'saved'        => __( 'Settings saved.', 'dotkala' ),
			'saveError'    => __( 'Settings could not be saved. Please try again.', 'dotkala' ),
			'downloadReady' => __( 'Your download is ready.', 'dotkala' ),
			'chooseImage' => __( 'Choose image', 'dotkala' ),
			'useImage' => __( 'Use image', 'dotkala' ),
			'mediaError' => __( 'The selected image is invalid or the media library is unavailable.', 'dotkala' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'dotkala_admin_assets' );

function dotkala_admin_icon_url( $path ) {
	$segments = array_map( 'rawurlencode', explode( '/', $path ) );
	return DOTKALA_URI . '/assets/icons/' . implode( '/', $segments );
}

function dotkala_dashboard_link( $label, $url, $icon ) {
	echo '<a class="dk-admin-link" href="' . esc_url( admin_url( $url ) ) . '"><span class="dk-admin-icon" style="--dk-icon:url(\'' . esc_url( dotkala_admin_icon_url( $icon ) ) . '\')" aria-hidden="true"></span><span>' . esc_html( $label ) . '</span><span class="dk-admin-chevron" aria-hidden="true">‹</span></a>';
}

function dotkala_admin_route_aliases() {
	$aliases = array();
	foreach ( dotkala_modules() as $module ) {
		$aliases[ $module['route'] ] = $module['page'];
		foreach ( $module['legacy_routes'] as $legacy_route ) {
			$aliases[ $legacy_route ] = $module['page'];
		}
	}
	return $aliases;
}

function dotkala_admin_routes() {
	global $submenu;
	$routes  = array();
	$aliases = dotkala_admin_route_aliases();
	foreach ( (array) ( $submenu['dotkala-settings'] ?? array() ) as $item ) {
		if ( empty( $item[2] ) || false !== strpos( $item[2], '.php' ) ) {
			continue;
		}
		$routes[ $item[2] ] = $item[2];
		$routes[ dotkala_admin_route_for_page( $item[2] ) ] = $item[2];
	}
	foreach ( $aliases as $route => $page ) {
		$routes[ $route ] = $page;
	}
	foreach ( array( 'readysms-google-settings', 'readysms-form-settings', 'readysms-redirect-settings', 'readysms-api-test' ) as $page ) {
		$routes[ $page ] = $page;
		$routes[ dotkala_admin_route_for_page( $page ) ] = $page;
	}
	return $routes;
}

function dotkala_admin_route_for_page( $page ) {
	foreach ( dotkala_admin_route_aliases() as $route => $target ) {
		if ( $target === $page ) {
			return $route;
		}
	}
	$prefixes = array(
		'nias-spotplayer-' => 'dotkala-course-spotplayer-',
		'nias-course-' => 'dotkala-course-',
		'owpm-' => 'dotkala-products-',
		'readysms-' => 'dotkala-login-sms-',
		'readystore-' => 'dotkala-store-',
		'rsdb-' => 'dotkala-security-',
		'storypro-' => 'dotkala-stories-',
	);
	foreach ( $prefixes as $legacy_prefix => $dotkala_prefix ) {
		if ( 0 === strpos( $page, $legacy_prefix ) ) {
			return $dotkala_prefix . substr( $page, strlen( $legacy_prefix ) );
		}
	}
	return $page;
}

function dotkala_admin_render_module( $route ) {
	global $submenu;
	$routes = dotkala_admin_routes();
	if ( ! isset( $routes[ $route ] ) ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Invalid settings section.', 'dotkala' ) . '</p></div>';
		return;
	}
	$page = $routes[ $route ];
	foreach ( (array) ( $submenu['dotkala-settings'] ?? array() ) as $item ) {
		if ( empty( $item[2] ) || $item[2] !== $page ) {
			continue;
		}
		if ( ! current_user_can( $item[1] ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'You are not allowed to manage these settings.', 'dotkala' ) . '</p></div>';
			return;
		}
		$callback = isset( $item[4] ) && is_callable( $item[4] ) ? $item[4] : null;
		$page_hook = ! $callback && function_exists( 'get_plugin_page_hook' ) ? get_plugin_page_hook( $page, 'dotkala-settings' ) : false;
		if ( $callback || $page_hook ) {
			$had_page             = isset( $_GET['page'] );
			$previous_page        = $had_page ? $_GET['page'] : null;
			$had_request_page     = isset( $_REQUEST['page'] );
			$previous_request_page = $had_request_page ? $_REQUEST['page'] : null;
			$_GET['page']         = $_REQUEST['page'] = $page;
			if ( $callback ) {
				call_user_func( $callback );
			} else {
				do_action( $page_hook );
			}
			if ( $had_page ) {
				$_GET['page'] = $previous_page;
			} else {
				unset( $_GET['page'] );
			}
			if ( $had_request_page ) {
				$_REQUEST['page'] = $previous_request_page;
			} else {
				unset( $_REQUEST['page'] );
			}
			return;
		}
	}
	$callbacks = array(
		'readysms-google-settings' => 'readysms_render_google_settings_page',
		'readysms-form-settings' => 'readysms_render_form_settings_page',
		'readysms-redirect-settings' => 'readysms_render_redirect_settings_page',
		'readysms-api-test' => 'readysms_render_api_test_page',
	);
	if ( isset( $callbacks[ $page ] ) && is_callable( $callbacks[ $page ] ) && current_user_can( 'manage_options' ) ) {
		$had_page = isset( $_GET['page'] );
		$previous_page = $had_page ? $_GET['page'] : null;
		$had_request_page = isset( $_REQUEST['page'] );
		$previous_request_page = $had_request_page ? $_REQUEST['page'] : null;
		$_GET['page'] = $_REQUEST['page'] = $page;
		call_user_func( $callbacks[ $page ] );
		if ( $had_page ) {
			$_GET['page'] = $previous_page;
		} else {
			unset( $_GET['page'] );
		}
		if ( $had_request_page ) {
			$_REQUEST['page'] = $previous_request_page;
		} else {
			unset( $_REQUEST['page'] );
		}
		return;
	}
	echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Invalid settings section.', 'dotkala' ) . '</p></div>';
}

function dotkala_admin_dashboard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$sections = array(
		array( __( 'General', 'dotkala' ), 'general', 'Settings, Fine Tuning/settings.svg' ),
		array( __( 'Design and colors', 'dotkala' ), 'design', 'Design, Tools/palette.svg' ),
		array( __( 'Header', 'dotkala' ), 'header', 'Settings, Fine Tuning/widget.svg' ),
		array( __( 'Shop', 'dotkala' ), 'shop', 'Shopping, Ecommerce/shop.svg' ),
		array( __( 'Blog', 'dotkala' ), 'blog', 'Notes/document-text.svg' ),
		array( __( 'Footer', 'dotkala' ), 'footer', 'Settings, Fine Tuning/settings.svg' ),
	);
	$current_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	$current_module  = isset( $_GET['module'] ) ? sanitize_key( wp_unslash( $_GET['module'] ) ) : '';
	?>
	<div class="wrap dk-admin" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>" data-routes="<?php echo esc_attr( wp_json_encode( dotkala_admin_routes() ) ); ?>">
		<header class="dk-admin-header">
			<div><span class="dk-admin-mark" style="--dk-icon:url('<?php echo esc_url( dotkala_admin_icon_url( 'Shopping, Ecommerce/shop.svg' ) ); ?>')" aria-hidden="true"></span><h1><?php esc_html_e( 'Dotkala', 'dotkala' ); ?></h1><p><?php esc_html_e( 'Theme settings and features', 'dotkala' ); ?></p></div>
			<div class="dk-admin-search">
				<label class="screen-reader-text" for="dk-admin-search"><?php esc_html_e( 'Search settings', 'dotkala' ); ?></label>
				<input id="dk-admin-search" type="search" placeholder="<?php echo esc_attr__( 'Search settings', 'dotkala' ); ?>" autocomplete="off">
				<kbd>Ctrl K</kbd>
			</div>
			<a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View site', 'dotkala' ); ?></a>
		</header>
		<div class="dk-admin-layout">
			<aside class="dk-admin-sidebar">
				<h2><?php esc_html_e( 'Theme settings', 'dotkala' ); ?></h2>
				<?php foreach ( $sections as $section ) : ?>
					<?php dotkala_dashboard_link( $section[0], 'admin.php?page=dotkala-settings&section=' . rawurlencode( $section[1] ), $section[2] ); ?>
				<?php endforeach; ?>
				<h2><?php esc_html_e( 'More settings', 'dotkala' ); ?></h2>
				<?php
				global $submenu;
				$module_pages = array_map( static function ( $module ) { return $module['page']; }, dotkala_modules() );
				foreach ( (array) ( $submenu['dotkala-settings'] ?? array() ) as $item ) {
					if ( empty( $item[2] ) || ! current_user_can( $item[1] ) || in_array( $item[2], array_merge( array( 'dotkala-settings' ), $module_pages ), true ) || false !== strpos( $item[2], '.php' ) ) {
						continue;
					}
					$route = dotkala_admin_route_for_page( $item[2] );
					dotkala_dashboard_link( wp_strip_all_tags( $item[0] ), 'admin.php?page=dotkala-settings&module=' . rawurlencode( $route ), 'Settings, Fine Tuning/settings.svg' );
				}
				?>
			</aside>
			<main class="dk-admin-main">
				<?php if ( $current_module ) : ?>
					<?php dotkala_admin_render_module( $current_module ); ?>
				<?php elseif ( $current_section && isset( dotkala_admin_field_groups()[ $current_section ] ) ) : ?>
					<?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success inline"><p><?php esc_html_e( 'Settings saved.', 'dotkala' ); ?></p></div><?php endif; ?>
					<?php dotkala_admin_options_form( $current_section ); ?>
				<?php else : ?>
				<div class="dk-admin-welcome"><div><h2><?php esc_html_e( 'Welcome to Dotkala', 'dotkala' ); ?></h2><p><?php esc_html_e( 'Manage your storefront and its built-in tools from one place.', 'dotkala' ); ?></p></div><span class="dk-admin-version"><?php echo esc_html( DOTKALA_VERSION ); ?></span></div>
				<h2><?php esc_html_e( 'Built-in features', 'dotkala' ); ?></h2>
				<div class="dk-admin-grid">
				<?php
				$icons = array( 'course-management' => 'School/book.svg', 'product-management' => 'Shopping, Ecommerce/cart.svg', 'access-management' => 'Security/lock.svg', 'login-sms' => 'Messages, Coversation/chat-round.svg', 'store-features' => 'Shopping, Ecommerce/shop.svg', 'domain-security' => 'Security/shield.svg', 'navigation' => 'Settings, Fine Tuning/widget.svg', 'stories' => 'Video, Audio, Sound/video-library.svg' );
				foreach ( dotkala_modules() as $slug => $module ) {
					dotkala_dashboard_link( $module['name'], 'admin.php?page=dotkala-settings&module=' . rawurlencode( $module['route'] ), $icons[ $slug ] );
				}
				?>
				</div>
				<?php endif; ?>
			</main>
		</div>
	</div>
	<?php
}
