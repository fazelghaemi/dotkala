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
		'course-management' => array( 'file' => 'course-management.php', 'legacy_plugin' => 'course/nias-course-widget.php', 'translation_domain' => 'nias-course-widget', 'translation_file' => 'course-management', 'name' => __( 'Course management', 'dotkala' ), 'route' => 'dotkala-course-management', 'page' => 'nias-course-settings', 'legacy_routes' => array( 'nias-course-player', 'nias-course-settings' ) ),
		'product-management' => array( 'file' => 'product-management.php', 'legacy_plugin' => 'rado/rado.php', 'name' => __( 'Product management', 'dotkala' ), 'route' => 'dotkala-product-management', 'page' => 'owpm-products', 'legacy_routes' => array( 'dotkala-product-manager' ) ),
		'access-management' => array( 'file' => 'access-management.php', 'legacy_plugin' => 'readylock/barbari.php', 'name' => __( 'Access management', 'dotkala' ), 'route' => 'dotkala-access-management', 'page' => 'readylock', 'legacy_routes' => array( 'dotkala-access-control' ) ),
		'login-sms' => array( 'file' => 'sms-login.php', 'legacy_plugin' => 'readysms/readysms.php', 'translation_domain' => 'readysms', 'name' => __( 'Login and SMS', 'dotkala' ), 'route' => 'dotkala-login-sms', 'page' => 'readysms-sms-settings', 'legacy_routes' => array( 'readysms-sms-settings' ) ),
		'store-features' => array( 'file' => 'store-features.php', 'legacy_plugin' => 'readystore/readystore.php', 'translation_domain' => 'readystore', 'name' => __( 'Store features', 'dotkala' ), 'route' => 'dotkala-store-tools', 'page' => 'readystore-settings', 'legacy_routes' => array( 'dotkala-store-settings' ) ),
		'domain-security' => array( 'file' => 'domain-security.php', 'legacy_plugin' => 'readystudio-bad-domain-blocker/readystudio-bad-domain-blocker.php', 'name' => __( 'Security and domains', 'dotkala' ), 'route' => 'dotkala-domain-security', 'page' => 'rsdb-domain-blocker', 'legacy_routes' => array( 'dotkala-security-settings' ) ),
		'navigation' => array( 'file' => 'navigation.php', 'legacy_plugin' => 'seenav/seenav.php', 'translation_domain' => 'seenav', 'name' => __( 'Navigation management', 'dotkala' ), 'route' => 'dotkala-navigation', 'page' => 'seenav', 'legacy_routes' => array( 'dotkala-navigation-settings' ) ),
		'stories' => array( 'file' => 'stories.php', 'legacy_plugin' => 'story-pro/storypro-stories-pro.php', 'translation_domain' => 'story-pro', 'name' => __( 'Stories management', 'dotkala' ), 'route' => 'dotkala-stories', 'page' => 'storypro-stories-pro', 'legacy_routes' => array( 'dotkala-stories-settings' ) ),
	);
}

/** An installed copy takes precedence so its classes and hooks are never declared twice. */
function dotkala_module_is_external( $slug, $file ) {
	$basename = $slug . '/' . $file;
	$active   = (array) get_option( 'active_plugins', array() );
	$network  = (array) get_site_option( 'active_sitewide_plugins', array() );
	$modules  = dotkala_modules();
	$legacy   = $modules[ $slug ]['legacy_plugin'] ?? '';
	$external = in_array( $basename, $active, true ) || isset( $network[ $basename ] );
	if ( $legacy ) {
		$external = $external || in_array( $legacy, $active, true ) || isset( $network[ $legacy ] );
	}
	return $external;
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
	$initialized = get_option( 'dotkala_modules_initialized', array() );
	if ( ! is_array( $initialized ) ) {
		$initialized = array();
	}

	$changed = false;
	foreach ( dotkala_modules() as $slug => $module ) {
		if ( dotkala_module_is_external( $slug, $module['file'] ) || ( $initialized[ $slug ] ?? '' ) === DOTKALA_VERSION ) {
			continue;
		}

		switch ( $slug ) {
			case 'product-management':
				if ( ! class_exists( 'OWPM_DB' ) ) {
					continue 2;
				}
				OWPM_DB::activate();
				break;
			case 'login-sms':
				if ( ! function_exists( 'readysms_activate' ) ) {
					continue 2;
				}
				readysms_activate();
				break;
			case 'navigation':
				if ( ! class_exists( 'SeeNav_Plugin' ) ) {
					continue 2;
				}
				SeeNav_Plugin::activate();
				break;
			case 'course-management':
				if ( ! function_exists( 'nias_corse_plugin_activation' ) ) {
					continue 2;
				}
				nias_corse_plugin_activation();
				break;
		}

		$initialized[ $slug ] = DOTKALA_VERSION;
		$changed              = true;
	}

	if ( $changed ) {
		update_option( 'dotkala_modules_initialized', $initialized, false );
		flush_rewrite_rules( false );
	}
}
add_action( 'init', 'dotkala_initialize_modules', 99 );

function dotkala_deactivate_module_jobs() {
	if ( ! dotkala_module_is_external( 'product-management', 'product-management.php' ) && class_exists( 'OWPM_DB' ) ) {
		OWPM_DB::deactivate();
	}
}
add_action( 'switch_theme', 'dotkala_deactivate_module_jobs' );

/** Load bundled translations from their real filesystem location. */
function dotkala_load_module_textdomains() {
	$locale = determine_locale();
	foreach ( dotkala_modules() as $module => $settings ) {
		if ( empty( $settings['translation_domain'] ) ) {
			continue;
		}
		$translation_file = $settings['translation_file'] ?? $settings['translation_domain'];
		$translation = DOTKALA_DIR . '/inc/modules/' . $module . '/languages/' . $translation_file . '-' . $locale . '.mo';
		if ( is_readable( $translation ) ) {
			load_textdomain( $settings['translation_domain'], $translation );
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
		$basenames = array( $slug . '/' . $module['file'] );
		if ( ! empty( $module['legacy_plugin'] ) ) {
			$basenames[] = $module['legacy_plugin'];
		}
		foreach ( $basenames as $basename ) {
			if ( in_array( $basename, $active, true ) ) {
				$copies[] = $basename;
			}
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
