<?php
defined( 'ABSPATH' ) || exit;
$user = wp_get_current_user();
$days = max( 0, (int) floor( ( time() - strtotime( $user->user_registered . ' UTC' ) ) / DAY_IN_SECONDS ) );
$recent = wc_get_orders( array( 'customer_id' => $user->ID, 'limit' => 4, 'orderby' => 'date', 'order' => 'DESC', 'status' => array_keys( wc_get_order_statuses() ) ) );
?>
<section class="dk-account-welcome"><div><h2><?php echo esc_html( sprintf( __( 'سلام %s، خوش آمدید', 'dotkala' ), $user->display_name ) ); ?></h2><p><?php echo esc_html( sprintf( __( '%s روز است که همراه فروشگاه هستید.', 'dotkala' ), number_format_i18n( $days ) ) ); ?></p></div><a class="button" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'مشاهده محصولات', 'dotkala' ); ?><?php echo dotkala_icon( 'chevron-left' ); ?></a></section>
<div class="dk-account-stats">
<?php foreach ( array( array( 'bag', 'همه سفارش‌ها', dotkala_account_order_count(), 'orders' ), array( 'truck', 'در حال انجام', dotkala_account_order_count( array( 'pending', 'on-hold', 'processing' ) ), 'orders' ), array( 'check', 'تکمیل‌شده', dotkala_account_order_count( array( 'completed' ) ), 'orders' ), array( 'pin', 'مدیریت نشانی‌ها', null, 'edit-address' ) ) as $index => $stat ) : ?>
 <a class="dk-account-stat dk-account-stat--<?php echo esc_attr( $index ); ?>" href="<?php echo esc_url( wc_get_account_endpoint_url( $stat[3] ) ); ?>"><span><?php echo dotkala_icon( $stat[0] ); ?></span><strong><?php echo null === $stat[2] ? dotkala_icon( 'chevron-left' ) : esc_html( number_format_i18n( $stat[2] ) ); ?></strong><small><?php echo esc_html( $stat[1] ); ?></small></a>
<?php endforeach; ?>
</div>
<?php if ( dotkala_has_wallet() ) : ?><a class="dk-account-wallet-summary" href="<?php echo esc_url( dotkala_wallet_url() ); ?>"><span><?php echo dotkala_icon( 'wallet' ); ?><?php esc_html_e( 'موجودی کیف پول', 'dotkala' ); ?></span><strong><?php echo wp_kses_post( woo_wallet()->wallet->get_wallet_balance( get_current_user_id() ) ); ?></strong><?php echo dotkala_icon( 'chevron-left' ); ?></a><?php endif; ?>
<section class="dk-account-recent"><header><h3><?php esc_html_e( 'سفارش‌های اخیر', 'dotkala' ); ?></h3><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'مشاهده همه', 'dotkala' ); ?></a></header>
<?php if ( ! $recent ) : ?><div class="dk-account-empty"><?php echo dotkala_icon( 'bag' ); ?><p><?php esc_html_e( 'هنوز سفارشی ثبت نکرده‌اید.', 'dotkala' ); ?></p></div>
<?php else : foreach ( $recent as $order ) : ?>
 <a class="dk-account-order" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><strong><?php echo esc_html( '#' . $order->get_order_number() ); ?></strong><time><?php echo esc_html( $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '' ); ?></time><span class="dk-account-order-status"><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></span><bdi><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></bdi><?php echo dotkala_icon( 'chevron-left' ); ?></a>
<?php endforeach; endif; ?>
</section>
<?php do_action( 'woocommerce_account_dashboard' ); do_action( 'woocommerce_before_my_account' ); do_action( 'woocommerce_after_my_account' ); ?>
