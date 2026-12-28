<?php
/** Customer account shell. Native endpoints retain ownership checks and forms. */
defined( 'ABSPATH' ) || exit;
?>
<div class="dk-account-layout">
 <aside class="dk-account-sidebar"><?php dotkala_account_profile(); do_action( 'woocommerce_account_navigation' ); ?></aside>
 <div class="woocommerce-MyAccount-content dk-account-content"><header class="dk-account-page-title"><h1><?php $endpoint = WC()->query->get_current_endpoint(); echo esc_html( $endpoint ? WC()->query->get_endpoint_title( $endpoint ) : __( 'پیشخوان', 'dotkala' ) ); ?></h1></header><?php do_action( 'woocommerce_account_content' ); ?></div>
</div>
