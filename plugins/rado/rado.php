<?php
/**
 * Plugin Name: رادو - مدیریت گروهی محصولات استادنو
 * Plugin URI: https://ostadno.com
 * Description: متاسفم که نشستم همچین پلاگینی رو نوشتم ! متاسفم بخاطر شرایطی که هممون داریم باهاش میجنگیم ، امیدوارم یه روزی برسه این پلاگین و امثال این رو رو هیچ سایتی نبینم !
 * Version: 1.1.4.5
 * Author: استادنو
 * Author URI: https://ostadno.com
 * Text Domain: rado
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * WC requires at least: 7.0
 * WC tested up to: 11.0
 *
 * @package Rado_Product_Manager
 */

defined( 'ABSPATH' ) || exit;

define( 'OWPM_VERSION', '1.1.4.5' );
define( 'OWPM_FILE', __FILE__ );
define( 'OWPM_PATH', plugin_dir_path( __FILE__ ) );
define( 'OWPM_URL', plugin_dir_url( __FILE__ ) );

require_once OWPM_PATH . 'includes/class-owpm-utils.php';
require_once OWPM_PATH . 'includes/class-owpm-db.php';
require_once OWPM_PATH . 'includes/class-owpm-brands.php';
require_once OWPM_PATH . 'includes/class-owpm-product-service.php';
require_once OWPM_PATH . 'includes/class-owpm-jobs.php';
require_once OWPM_PATH . 'includes/class-owpm-xlsx.php';
require_once OWPM_PATH . 'includes/class-owpm-csv.php';
require_once OWPM_PATH . 'includes/class-owpm-admin.php';
require_once OWPM_PATH . 'includes/class-owpm-ajax.php';

register_activation_hook( __FILE__, array( 'OWPM_DB', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'OWPM_DB', 'deactivate' ) );

add_action( 'owpm_cleanup_temp_files', array( 'OWPM_Utils', 'cleanup_temp_files' ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'رادو برای اجرا به ووکامرس نیاز دارد.', 'rado' ) . '</p></div>';
					}
				}
			);
			return;
		}

		OWPM_DB::maybe_upgrade();
		OWPM_Admin::init();
		OWPM_Ajax::init();
		OWPM_CSV::init();
	}
);
