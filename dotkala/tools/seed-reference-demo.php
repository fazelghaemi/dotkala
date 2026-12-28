<?php
if ( PHP_SAPI !== 'cli' ) { exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
add_filter( 'pre_wp_mail', '__return_true' );
$sample = get_option( 'dotkala_reference_demo', array() ); $customer = get_option( 'dotkala_customer_card_demo', array() ); $feedback = get_option( 'dotkala_feedback_demo', array() );
$password = getenv( 'DOTKALA_DEMO_PASSWORD' );
$observer = get_user_by( 'login', 'dotkala-feedback-observer' );
if ( $observer && ! get_user_meta( $observer->ID, '_dotkala_demo_account', true ) ) { throw new RuntimeException( 'Unowned observer.' ); }
if ( ! $observer ) { $uid = wp_insert_user( array( 'user_login' => 'dotkala-feedback-observer', 'user_pass' => $password, 'user_email' => 'observer@example.invalid', 'role' => 'customer' ) ); if ( is_wp_error( $uid ) ) { throw new RuntimeException( 'Observer creation failed.' ); } update_user_meta( $uid, '_dotkala_demo_account', 1 ); } else { $uid = $observer->ID; wp_set_password( $password, $uid ); }
$sample['observer'] = $uid;
if ( empty( $sample['comment'] ) || ! get_comment_meta( $sample['comment'], '_dotkala_reference_demo', true ) ) {
	$sample['comment'] = wp_insert_comment( array( 'comment_post_ID' => $feedback['post'], 'user_id' => $customer['user'], 'comment_author' => 'نیما — حساب نمونه', 'comment_content' => 'دیدگاه نمونه برای آزمایش رأی‌دهی، سنجاق و پاسخ خصوصی پشتیبانی.', 'comment_approved' => 1, 'comment_meta' => array( '_dotkala_reference_demo' => 1, '_dotkala_demo' => 'feedback-v2' ) ) );
}
$admin = get_user_by( 'login', 'ifusion' );
foreach ( get_comments( array( 'parent' => $sample['comment'], 'post_id' => $feedback['post'], 'type' => 'dk_private_reply', 'status' => 'all', 'dk_private_access' => true ) ) as $reply ) {
	if ( (int) $reply->user_id === (int) $admin->ID && 'پاسخ خصوصی آزمایشی پشتیبانی برای تأیید عملکرد فرم.' === $reply->comment_content ) { wp_delete_comment( $reply->comment_ID, true ); }
}
if ( empty( $sample['private'] ) || ! get_comment_meta( $sample['private'], '_dotkala_reference_demo', true ) ) {
	$sample['private'] = wp_insert_comment( array( 'comment_post_ID' => $feedback['post'], 'comment_parent' => $sample['comment'], 'user_id' => $admin->ID, 'comment_author' => 'پشتیبانی نمونه', 'comment_type' => 'dk_private_reply', 'comment_approved' => 0, 'comment_content' => 'پاسخ خصوصی نمونه: اطلاعات این گفتگو فقط برای صاحب دیدگاه و پشتیبانی قابل مشاهده است.', 'comment_meta' => array( '_dotkala_reference_demo' => 1, '_dk_private_recipient' => $customer['user'] ) ) );
}
global $wpdb; $wpdb->delete( $wpdb->prefix . 'dotkala_feedback_votes', array( 'comment_id' => $sample['comment'] ), array( '%d' ) ); update_comment_meta( $sample['comment'], '_dk_feedback_pinned', '0' );
if ( ! get_option( 'dotkala_reference_auth_backup' ) ) { update_option( 'dotkala_reference_auth_backup', array( 'theme' => get_option( 'ready_form_theme' ), 'replace_wc' => get_option( 'ready_replace_wc_login' ), 'popup' => get_option( 'ready_enable_login_popup' ) ), false ); }
update_option( 'ready_form_theme', 'bakala' ); update_option( 'ready_replace_wc_login', 'yes' ); update_option( 'ready_enable_login_popup', 'yes' );
update_option( 'dotkala_reference_demo', $sample, false );
echo wp_json_encode( array( 'post' => get_permalink( $feedback['post'] ), 'product' => get_permalink( $feedback['product'] ), 'home' => home_url( '/' ), 'account' => wc_get_page_permalink( 'myaccount' ), 'root' => $sample['comment'], 'private' => $sample['private'], 'customer' => $customer['user'] ) );
