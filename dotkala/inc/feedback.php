<?php
/** Shared threaded discussion design for posts and native WooCommerce reviews. */
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/feedback-interactions.php';

function dotkala_feedback_open() {
	$post_id = get_the_ID();
	$product = 'product' === get_post_type( $post_id ) && function_exists( 'wc_get_product' ) ? wc_get_product( $post_id ) : null;
	$count = get_comments_number( $post_id );
	echo '<section class="dk-feedback-layout"><aside class="dk-feedback-summary"><h2>' . esc_html__( 'امتیاز و دیدگاه کاربران', 'dotkala' ) . '<span class="dk-feedback-count">' . esc_html( number_format_i18n( $count ) ) . '</span></h2>';
	if ( $product ) {
		echo '<div class="dk-feedback-average">' . esc_html( $product->get_rating_count() ? number_format_i18n( $product->get_average_rating(), 1 ) : '—' ) . '<small>' . esc_html__( 'از ۵', 'dotkala' ) . '</small></div>';
		echo wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="dk-feedback-muted">' . esc_html( sprintf( __( 'از مجموع %s امتیاز', 'dotkala' ), number_format_i18n( $product->get_rating_count() ) ) ) . '</p>';
	}
	echo '<p>' . esc_html( sprintf( __( '%s دیدگاه ثبت‌شده', 'dotkala' ), number_format_i18n( $count ) ) ) . '</p><p class="dk-feedback-muted">' . esc_html__( 'شما هم تجربه و دیدگاه خود را بنویسید.', 'dotkala' ) . '</p><a class="dk-feedback-write" href="#respond">' . esc_html__( 'ثبت دیدگاه جدید', 'dotkala' ) . '</a></aside><div class="dk-feedback-content"><nav class="dk-feedback-sort" aria-label="' . esc_attr__( 'مرتب‌سازی دیدگاه‌ها', 'dotkala' ) . '"><span>' . dotkala_icon( 'filter' ) . esc_html__( 'مرتب‌سازی:', 'dotkala' ) . '</span>';
	$selected = isset( $_GET['dk_comment_order'] ) && in_array( $_GET['dk_comment_order'], array( 'oldest', 'helpful' ), true ) ? $_GET['dk_comment_order'] : 'newest'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	foreach ( array( 'newest' => __( 'جدیدترین', 'dotkala' ), 'oldest' => __( 'قدیمی‌ترین', 'dotkala' ), 'helpful' => __( 'مفیدترین', 'dotkala' ) ) as $key => $label ) {
		$url = add_query_arg( 'dk_comment_order', $key, remove_query_arg( array( 'cpage', 'replytocom' ), get_permalink( $post_id ) ) ) . '#comments';
		echo '<a href="' . esc_url( $url ) . '"' . ( $selected === $key ? ' aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';
}
function dotkala_feedback_close() { echo '</div></section>'; }

function dotkala_feedback_comment( $comment, $args, $depth ) {
	$comment_id = $comment->comment_ID;
	$is_product = 'product' === get_post_type( $comment->comment_post_ID );
	echo '<li id="li-comment-' . esc_attr( $comment_id ) . '" '; comment_class( 'dk-feedback-item', $comment ); echo '><article id="dk-comment-' . esc_attr( $comment_id ) . '" class="dk-feedback-comment">';
	if ( $comment->comment_parent ) {
		$parent = get_comment( $comment->comment_parent );
		if ( $parent && '1' === (string) $parent->comment_approved && (int) $parent->comment_post_ID === (int) $comment->comment_post_ID ) { echo '<p class="dk-feedback-parent">' . dotkala_icon( 'message' ) . esc_html( sprintf( __( 'در پاسخ به %s', 'dotkala' ), get_comment_author( $parent ) ) ) . '</p>'; }
	}
	echo '<header class="dk-feedback-meta"><span class="dk-feedback-avatar">' . dotkala_icon( 'user' ) . '</span><strong>' . esc_html( get_comment_author( $comment ) ) . '</strong>';
	if ( $comment->user_id && user_can( $comment->user_id, 'moderate_comments' ) ) { echo '<span class="dk-feedback-badge dk-feedback-badge--staff">' . esc_html__( 'پشتیبانی سایت', 'dotkala' ) . '</span>'; }
	if ( $is_product && function_exists( 'wc_review_is_from_verified_owner' ) && wc_review_is_from_verified_owner( $comment_id ) ) { echo '<span class="dk-feedback-badge">' . esc_html__( 'خریدار', 'dotkala' ) . '</span>'; }
	if ( get_comment_meta( $comment_id, '_dotkala_demo', true ) ) { echo '<span class="dk-feedback-badge dk-feedback-badge--demo">' . esc_html__( 'دیدگاه نمونه', 'dotkala' ) . '</span>'; }
	if ( '1' === get_comment_meta( $comment_id, '_dk_feedback_pinned', true ) ) { echo '<span class="dk-feedback-badge dk-feedback-badge--pinned">' . dotkala_icon( 'pushpin' ) . esc_html__( 'سنجاق‌شده', 'dotkala' ) . '</span>'; }
	echo '<time datetime="' . esc_attr( get_comment_date( 'c', $comment ) ) . '">' . esc_html( get_comment_date( get_option( 'date_format' ), $comment ) ) . '</time></header>';
	$rating = (int) get_comment_meta( $comment_id, 'rating', true );
	if ( $is_product && $rating >= 1 && $rating <= 5 ) { echo '<div class="dk-feedback-rating">' . wc_get_rating_html( $rating ) . '</div>'; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	if ( '0' === (string) $comment->comment_approved ) { echo '<p class="dk-feedback-pending">' . esc_html__( 'دیدگاه شما در انتظار بررسی است.', 'dotkala' ) . '</p>'; }
	echo '<div class="dk-feedback-text">';
	if ( $is_product ) { do_action( 'woocommerce_review_before_comment_text', $comment ); }
	comment_text( $comment );
	if ( $is_product ) { do_action( 'woocommerce_review_after_comment_text', $comment ); }
	echo '</div><footer class="dk-feedback-actions">';
	dotkala_feedback_actions( $comment );
	comment_reply_link( array_merge( $args, array( 'depth' => $depth, 'add_below' => 'dk-comment', 'reply_text' => dotkala_icon( 'message' ) . esc_html__( 'پاسخ', 'dotkala' ) ) ), $comment );
	edit_comment_link( esc_html__( 'ویرایش', 'dotkala' ) );
	echo '</footer>'; dotkala_feedback_private_ui( $comment ); echo '</article>';
}
add_filter( 'woocommerce_product_review_list_args', static function ( $args ) { $args['callback'] = 'dotkala_feedback_comment'; $args['reverse_top_level'] = false; return $args; } );
add_filter( 'comments_template_query_args', static function ( $args ) {
	if ( is_singular() ) { $args['orderby'] = 'comment_date_gmt'; $args['order'] = isset( $_GET['dk_comment_order'] ) && 'oldest' === $_GET['dk_comment_order'] ? 'ASC' : 'DESC'; $args['dk_feedback_order'] = isset( $_GET['dk_comment_order'] ) && 'helpful' === $_GET['dk_comment_order'] ? 'helpful' : 'date'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return $args;
} );
add_action( 'wp_enqueue_scripts', static function () {
	if ( is_singular() ) { wp_enqueue_style( 'dotkala-feedback', DOTKALA_URI . '/assets/css/feedback.css', array( 'dotkala-main' ), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/css/feedback.css' ) ); }
}, 25 );
