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
}
add_action( 'admin_enqueue_scripts', 'dotkala_admin_assets' );

function dotkala_admin_icon_url( $path ) {
	$segments = array_map( 'rawurlencode', explode( '/', $path ) );
	return DOTKALA_URI . '/assets/icons/' . implode( '/', $segments );
}

function dotkala_dashboard_link( $label, $url, $icon ) {
	echo '<a class="dk-admin-link" href="' . esc_url( admin_url( $url ) ) . '"><span class="dk-admin-icon" style="--dk-icon:url(\'' . esc_url( dotkala_admin_icon_url( $icon ) ) . '\')" aria-hidden="true"></span><span>' . esc_html( $label ) . '</span><span class="dk-admin-chevron" aria-hidden="true">‹</span></a>';
}

function dotkala_admin_dashboard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$sections = array(
		array( __( 'Design and colors', 'dotkala' ), 'design', 'Design, Tools/palette.svg' ),
		array( __( 'Header', 'dotkala' ), 'header', 'Settings, Fine Tuning/widget.svg' ),
		array( __( 'Shop', 'dotkala' ), 'shop', 'Shopping, Ecommerce/shop.svg' ),
		array( __( 'Blog', 'dotkala' ), 'blog', 'Notes/document-text.svg' ),
		array( __( 'Footer', 'dotkala' ), 'footer', 'Settings, Fine Tuning/settings.svg' ),
	);
	$current_section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	?>
	<div class="wrap dk-admin" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
		<header class="dk-admin-header">
			<div><span class="dk-admin-mark" style="--dk-icon:url('<?php echo esc_url( dotkala_admin_icon_url( 'Shopping, Ecommerce/shop.svg' ) ); ?>')" aria-hidden="true"></span><h1><?php esc_html_e( 'Dotkala', 'dotkala' ); ?></h1><p><?php esc_html_e( 'Theme settings and features', 'dotkala' ); ?></p></div>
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
				$module_pages = array_map( static function ( $module ) { return substr( $module['url'], strlen( 'admin.php?page=' ) ); }, dotkala_modules() );
				foreach ( (array) ( $submenu['dotkala-settings'] ?? array() ) as $item ) {
					if ( ! current_user_can( $item[1] ) || in_array( $item[2], array_merge( array( 'dotkala-settings' ), $module_pages ), true ) ) {
						continue;
					}
					$url = strpos( $item[2], '.php' ) !== false ? $item[2] : 'admin.php?page=' . rawurlencode( $item[2] );
					dotkala_dashboard_link( wp_strip_all_tags( $item[0] ), $url, 'Settings, Fine Tuning/settings.svg' );
				}
				?>
			</aside>
			<main class="dk-admin-main">
				<div class="dk-admin-welcome"><div><h2><?php esc_html_e( 'Welcome to Dotkala', 'dotkala' ); ?></h2><p><?php esc_html_e( 'Manage your storefront and its built-in tools from one place.', 'dotkala' ); ?></p></div><span class="dk-admin-version"><?php echo esc_html( DOTKALA_VERSION ); ?></span></div>
				<?php if ( $current_section && isset( dotkala_admin_field_groups()[ $current_section ] ) ) : ?>
					<?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success inline"><p><?php esc_html_e( 'Settings saved.', 'dotkala' ); ?></p></div><?php endif; ?>
					<?php dotkala_admin_options_form( $current_section ); ?>
				<?php else : ?>
				<label class="dk-admin-search-label" for="dk-admin-search"><?php esc_html_e( 'Search settings', 'dotkala' ); ?></label>
				<input id="dk-admin-search" type="search" placeholder="<?php echo esc_attr__( 'Search settings', 'dotkala' ); ?>" oninput="document.querySelectorAll('.dk-admin-link').forEach(function(a){a.hidden=!a.textContent.toLocaleLowerCase().includes(this.value.toLocaleLowerCase())}.bind(this))">
				<h2><?php esc_html_e( 'Built-in features', 'dotkala' ); ?></h2>
				<div class="dk-admin-grid">
				<?php
				$icons = array( 'course' => 'School/book.svg', 'rado' => 'Shopping, Ecommerce/cart.svg', 'readylock' => 'Security/lock.svg', 'readysms' => 'Messages, Coversation/chat-round.svg', 'readystore' => 'Shopping, Ecommerce/shop.svg', 'readystudio-bad-domain-blocker' => 'Security/shield.svg', 'seenav' => 'Settings, Fine Tuning/widget.svg', 'story-pro' => 'Video, Audio, Sound/video-library.svg' );
				foreach ( dotkala_modules() as $slug => $module ) {
					dotkala_dashboard_link( __( $module['name'], 'dotkala' ), $module['url'], $icons[ $slug ] );
				}
				?>
				</div>
				<?php endif; ?>
			</main>
		</div>
	</div>
	<?php
}
