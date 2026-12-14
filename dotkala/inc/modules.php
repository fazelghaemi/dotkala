<?php
/** Bundled feature modules. */
defined( 'ABSPATH' ) || exit;

/** Resolve a bundled module's public directory from its PHP file or directory. */
function dotkala_module_url( $file ) {
	$directory = str_replace( '\\', '/', dirname( $file ) );
	$root      = str_replace( '\\', '/', DOTKALA_DIR );
	$relative  = ltrim( substr( $directory, strlen( $root ) ), '/' );
	return trailingslashit( DOTKALA_URI . '/' . $relative );
}

/** Equivalent of plugins_url() for the bundled modules. */
function dotkala_module_asset_url( $path, $file ) {
	return dotkala_module_url( $file ) . ltrim( $path, '/' );
}

function dotkala_modules() {
	return array(
		'course' => array( 'file' => 'nias-course-widget.php', 'name' => 'Dotkala Courses', 'route' => 'nias-course-player', 'page' => 'nias-course-player' ),
		'rado' => array( 'file' => 'rado.php', 'name' => 'Dotkala Product Manager', 'route' => 'dotkala-product-manager', 'page' => 'owpm-products' ),
		'readylock' => array( 'file' => 'barbari.php', 'name' => 'Dotkala Access Control', 'route' => 'dotkala-access-control', 'page' => 'readylock' ),
		'readysms' => array( 'file' => 'readysms.php', 'name' => 'Dotkala SMS and Login', 'route' => 'readysms-sms-settings', 'page' => 'readysms-sms-settings' ),
		'readystore' => array( 'file' => 'readystore.php', 'name' => 'Dotkala Store', 'route' => 'dotkala-store-settings', 'page' => 'readystore-settings' ),
		'readystudio-bad-domain-blocker' => array( 'file' => 'readystudio-bad-domain-blocker.php', 'name' => 'Dotkala Security', 'route' => 'dotkala-security-settings', 'page' => 'rsdb-domain-blocker' ),
		'seenav' => array( 'file' => 'seenav.php', 'name' => 'Dotkala Navigation', 'route' => 'dotkala-navigation-settings', 'page' => 'seenav' ),
		'story-pro' => array( 'file' => 'storypro-stories-pro.php', 'name' => 'Dotkala Stories', 'route' => 'dotkala-stories-settings', 'page' => 'storypro-stories-pro' ),
	);
}

/** An installed copy takes precedence so its classes and hooks are never declared twice. */
function dotkala_module_is_external( $slug, $file ) {
	$basename = $slug . '/' . $file;
	$active   = (array) get_option( 'active_plugins', array() );
	$network  = (array) get_site_option( 'active_sitewide_plugins', array() );
	return in_array( $basename, $active, true ) || isset( $network[ $basename ] );
}

function dotkala_load_modules() {
	foreach ( dotkala_modules() as $slug => $module ) {
		if ( dotkala_module_is_external( $slug, $module['file'] ) ) {
			continue;
		}
		$file = DOTKALA_DIR . '/inc/modules/' . $slug . '/' . $module['file'];
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
add_action( 'init', 'dotkala_load_modules', -100 );

/** Activation hooks in bundled plugins do not run when their code lives in a theme. */
function dotkala_initialize_modules() {
	if ( get_option( 'dotkala_modules_initialized' ) === DOTKALA_VERSION ) {
		return;
	}
	if ( ! dotkala_module_is_external( 'rado', 'rado.php' ) && class_exists( 'OWPM_DB' ) ) {
		OWPM_DB::activate();
	}
	if ( ! dotkala_module_is_external( 'readysms', 'readysms.php' ) && function_exists( 'readysms_activate' ) ) {
		readysms_activate();
	}
	if ( ! dotkala_module_is_external( 'seenav', 'seenav.php' ) && class_exists( 'SeeNav_Plugin' ) ) {
		SeeNav_Plugin::activate();
	}
	if ( ! dotkala_module_is_external( 'course', 'nias-course-widget.php' ) && function_exists( 'nias_corse_plugin_activation' ) ) {
		nias_corse_plugin_activation();
	}
	update_option( 'dotkala_modules_initialized', DOTKALA_VERSION, false );
	flush_rewrite_rules( false );
}
add_action( 'init', 'dotkala_initialize_modules', 99 );

function dotkala_deactivate_module_jobs() {
	if ( ! dotkala_module_is_external( 'rado', 'rado.php' ) && class_exists( 'OWPM_DB' ) ) {
		OWPM_DB::deactivate();
	}
}
add_action( 'switch_theme', 'dotkala_deactivate_module_jobs' );

/** Load bundled translations from their real filesystem location. */
function dotkala_load_module_textdomains() {
	$locale = determine_locale();
	$domains = array(
		'course' => 'nias-course-widget',
		'readysms' => 'readysms',
		'readystore' => 'readystore',
		'rado' => 'rado',
		'readylock' => 'readylock',
		'seenav' => 'seenav',
		'story-pro' => 'story-pro',
	);
	foreach ( $domains as $module => $domain ) {
		$translation = DOTKALA_DIR . '/inc/modules/' . $module . '/languages/' . $domain . '-' . $locale . '.mo';
		if ( is_readable( $translation ) ) {
			load_textdomain( $domain, $translation );
		}
	}
}
add_action( 'init', 'dotkala_load_module_textdomains', 1 );

/** Replace matching standalone copies with the bundled features, preserving options/data. */
function dotkala_migrate_standalone_modules() {
	if ( ! current_user_can( 'activate_plugins' ) || get_option( 'dotkala_standalone_migration' ) === DOTKALA_VERSION ) {
		return;
	}
	$active = (array) get_option( 'active_plugins', array() );
	$copies = array();
	foreach ( dotkala_modules() as $slug => $module ) {
		$basename = $slug . '/' . $module['file'];
		if ( in_array( $basename, $active, true ) ) {
			$copies[] = $basename;
		}
	}
	if ( $copies ) {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		deactivate_plugins( $copies, true );
	}
	update_option( 'dotkala_standalone_migration', DOTKALA_VERSION, false );
}
add_action( 'admin_init', 'dotkala_migrate_standalone_modules', 1 );
