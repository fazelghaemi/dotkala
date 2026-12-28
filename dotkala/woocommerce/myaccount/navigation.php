<?php
defined( 'ABSPATH' ) || exit;
do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation dk-account-navigation" aria-label="<?php esc_attr_e( 'صفحات حساب کاربری', 'dotkala' ); ?>"><ul>
<?php $items = wc_get_account_menu_items(); $logout_label = $items['customer-logout'] ?? ''; unset( $items['customer-logout'] ); foreach ( $items as $endpoint => $label ) : ?>
 <li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>"><a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php if ( wc_is_current_account_menu_item( $endpoint ) ) { echo 'aria-current="page"'; } ?>><?php echo dotkala_account_icon( $endpoint ); ?><span><?php echo esc_html( $label ); ?></span><?php echo dotkala_icon( 'chevron-left' ); ?></a></li>
<?php endforeach; ?>
<?php $pages = get_option( 'dotkala_designed_pages', array() ); foreach ( array( 'wishlist' => array( 'heart', 'لیست علاقه‌مندی‌ها' ), 'tracking' => array( 'truck', 'پیگیری سفارش' ) ) as $key => $item ) : if ( empty( $pages[$key] ) || 'publish' !== get_post_status( $pages[$key] ) ) { continue; } ?>
 <li><a href="<?php echo esc_url( get_permalink( $pages[$key] ) ); ?>"><?php echo dotkala_icon( $item[0] ); ?><span><?php echo esc_html( $item[1] ); ?></span><?php echo dotkala_icon( 'chevron-left' ); ?></a></li>
<?php endforeach; ?>
<?php if ( $logout_label ) : ?><li class="woocommerce-MyAccount-navigation-link--customer-logout"><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'customer-logout' ) ); ?>"><?php echo dotkala_icon( 'link' ); ?><span><?php echo esc_html( $logout_label ); ?></span></a></li><?php endif; ?>
</ul></nav>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>
