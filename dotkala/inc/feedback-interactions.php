<?php
/** Persistent feedback votes and moderation; private replies never enter public queries. */
defined( 'ABSPATH' ) || exit;
function dotkala_feedback_install() {
	if ( '1' === get_option( 'dotkala_feedback_schema' ) ) { return; }
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = $wpdb->prefix . 'dotkala_feedback_votes';
	dbDelta( "CREATE TABLE $table (
		comment_id bigint(20) unsigned NOT NULL,
		user_id bigint(20) unsigned NOT NULL,
		vote tinyint NOT NULL DEFAULT 0,
		PRIMARY KEY  (comment_id,user_id)
	) " . $wpdb->get_charset_collate() . ';' );
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) { update_option( 'dotkala_feedback_schema', '1', false ); }
}
add_action( 'init', 'dotkala_feedback_install', 20 );
function dotkala_feedback_votes( $id ) {
	global $wpdb;
	$row = $wpdb->get_row( $wpdb->prepare( "SELECT COALESCE(SUM(vote=1),0) up, COALESCE(SUM(vote=-1),0) down, COALESCE(SUM(CASE WHEN user_id=%d THEN vote ELSE 0 END),0) selected FROM {$wpdb->prefix}dotkala_feedback_votes WHERE comment_id=%d", get_current_user_id(), $id ), ARRAY_A );
	return array_map( 'intval', $row ?: array( 'up' => 0, 'down' => 0, 'selected' => 0 ) );
}
function dotkala_feedback_root( $comment ) {
	$seen = array();
	while ( $comment && $comment->comment_parent && ! isset( $seen[$comment->comment_ID] ) ) {
		$seen[$comment->comment_ID] = true; $parent = get_comment( $comment->comment_parent );
		if ( ! $parent || $parent->comment_post_ID !== $comment->comment_post_ID ) { break; }
		$comment = $parent;
	}
	return $comment;
}
function dotkala_feedback_can_moderate( $comment ) { return current_user_can( 'moderate_comments' ) && current_user_can( 'edit_post', $comment->comment_post_ID ); }
function dotkala_feedback_can_read_private( $comment ) { return is_user_logged_in() && ( dotkala_feedback_can_moderate( $comment ) || (int) get_comment_meta( $comment->comment_ID, '_dk_private_recipient', true ) === get_current_user_id() ); }
add_filter( 'comments_clauses', static function ( $clauses, $query ) {
	global $wpdb;
	if ( ! ( is_admin() && ! wp_doing_ajax() ) && empty( $query->query_vars['dk_private_access'] ) ) { $clauses['where'] .= " AND {$wpdb->comments}.comment_type <> 'dk_private_reply'"; }
	if ( ! empty( $query->query_vars['dk_feedback_order'] ) ) {
		$pinned = "EXISTS (SELECT 1 FROM {$wpdb->commentmeta} dkpin WHERE dkpin.comment_id={$wpdb->comments}.comment_ID AND dkpin.meta_key='_dk_feedback_pinned' AND dkpin.meta_value='1') DESC";
		$score = 'helpful' === $query->query_vars['dk_feedback_order'] ? "(SELECT COALESCE(SUM(dkv.vote),0) FROM {$wpdb->prefix}dotkala_feedback_votes dkv WHERE dkv.comment_id={$wpdb->comments}.comment_ID) DESC, " : '';
		$clauses['orderby'] = $pinned . ', ' . $score . $clauses['orderby'];
	}
	return $clauses;
}, 20, 2 );
add_filter( 'rest_prepare_comment', static function ( $response, $comment ) {
	return 'dk_private_reply' === $comment->comment_type && ! dotkala_feedback_can_read_private( $comment ) ? new WP_Error( 'rest_comment_invalid_id', __( 'دیدگاه پیدا نشد.', 'dotkala' ), array( 'status' => 404 ) ) : $response;
}, 20, 2 );
add_filter( 'comment_text', static function ( $text, $comment ) { return $comment && 'dk_private_reply' === $comment->comment_type && ! dotkala_feedback_can_read_private( $comment ) ? '' : $text; }, 1, 2 );
add_filter( 'comment_text', static function ( $text, $comment ) { return is_admin() && ! wp_doing_ajax() && $comment && 'dk_private_reply' === $comment->comment_type && dotkala_feedback_can_read_private( $comment ) ? '<p><strong>' . esc_html__( 'پاسخ خصوصی — فقط نویسنده دیدگاه و مدیران دسترسی دارند.', 'dotkala' ) . '</strong></p>' . $text : $text; }, 20, 2 );
add_filter( 'comment_row_actions', static function ( $actions, $comment ) { if ( 'dk_private_reply' === $comment->comment_type ) { unset( $actions['approve'], $actions['unapprove'], $actions['reply'], $actions['quickedit'] ); } return $actions; }, 20, 2 );
add_action( 'transition_comment_status', static function ( $new, $old, $comment ) { if ( 'dk_private_reply' === $comment->comment_type && 'approved' === $new ) { wp_set_comment_status( $comment->comment_ID, 'hold' ); } }, 10, 3 );
add_action( 'delete_comment', static function ( $id ) { global $wpdb; $wpdb->delete( $wpdb->prefix . 'dotkala_feedback_votes', array( 'comment_id' => $id ), array( '%d' ) ); } );
function dotkala_feedback_private_list( $root ) {
	if ( ! dotkala_feedback_can_moderate( $root ) && (int) $root->user_id !== get_current_user_id() ) { return array(); }
	$rows = get_comments( array( 'post_id' => $root->comment_post_ID, 'parent' => $root->comment_ID, 'type' => 'dk_private_reply', 'status' => array( 'hold', 'approve' ), 'orderby' => 'comment_date_gmt', 'order' => 'ASC', 'number' => 50, 'dk_private_access' => true ) );
	return array_values( array_map( static function ( $reply ) { return array( 'id' => (int) $reply->comment_ID, 'author' => get_comment_author( $reply ), 'html' => wpautop( wp_kses_post( $reply->comment_content ) ), 'date' => get_comment_date( get_option( 'date_format' ), $reply ) ); }, array_filter( $rows, 'dotkala_feedback_can_read_private' ) ) );
}
function dotkala_feedback_ajax() {
	nocache_headers();
	if ( ! is_user_logged_in() ) { wp_send_json_error( array( 'message' => __( 'ابتدا وارد حساب شوید.', 'dotkala' ) ), 401 ); }
	check_ajax_referer( 'dotkala-feedback', 'nonce' );
	$id = isset( $_POST['comment_id'] ) && is_scalar( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
	$comment = get_comment( $id );
	$post = $comment ? get_post( $comment->comment_post_ID ) : null;
	if ( ! $comment || '1' !== (string) $comment->comment_approved || 'dk_private_reply' === $comment->comment_type || ! $post || ! is_post_publicly_viewable( $post ) || post_password_required( $post ) ) { wp_send_json_error( array( 'message' => __( 'دیدگاه در دسترس نیست.', 'dotkala' ) ), 404 ); }
	$operation = isset( $_POST['operation'] ) && is_scalar( $_POST['operation'] ) ? sanitize_key( $_POST['operation'] ) : '';
	if ( 'vote' === $operation ) {
		$vote = isset( $_POST['vote'] ) && is_scalar( $_POST['vote'] ) ? (int) $_POST['vote'] : 0;
		if ( ! in_array( $vote, array( -1, 1 ), true ) ) { wp_send_json_error( array( 'message' => __( 'رأی نامعتبر است.', 'dotkala' ) ), 400 ); }
		global $wpdb;
		$result = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}dotkala_feedback_votes (comment_id,user_id,vote) VALUES (%d,%d,%d) ON DUPLICATE KEY UPDATE vote=IF(vote=VALUES(vote),0,VALUES(vote))", $id, get_current_user_id(), $vote ) );
		if ( false === $result ) { wp_send_json_error( array( 'message' => __( 'ثبت رأی انجام نشد.', 'dotkala' ) ), 500 ); }
		wp_send_json_success( dotkala_feedback_votes( $id ) );
	}
	if ( 'pin' === $operation ) {
		if ( ! dotkala_feedback_can_moderate( $comment ) ) { wp_send_json_error( array( 'message' => __( 'دسترسی ندارید.', 'dotkala' ) ), 403 ); }
		$pinned = '1' !== get_comment_meta( $id, '_dk_feedback_pinned', true );
		update_comment_meta( $id, '_dk_feedback_pinned', $pinned ? '1' : '0' ); clean_comment_cache( $id );
		wp_send_json_success( array( 'pinned' => $pinned ) );
	}
	$root = dotkala_feedback_root( $comment );
	if ( ! $root || ! $root->user_id || ( ! dotkala_feedback_can_moderate( $root ) && (int) $root->user_id !== get_current_user_id() ) ) { wp_send_json_error( array( 'message' => __( 'دسترسی ندارید.', 'dotkala' ) ), 403 ); }
	if ( 'private-send' === $operation ) {
		if ( ! dotkala_feedback_can_moderate( $root ) ) { wp_send_json_error( array( 'message' => __( 'دسترسی ندارید.', 'dotkala' ) ), 403 ); }
		$content = isset( $_POST['content'] ) && is_scalar( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '';
		if ( ! trim( wp_strip_all_tags( $content ) ) || mb_strlen( $content ) > 5000 ) { wp_send_json_error( array( 'message' => __( 'پاسخ باید بین ۱ تا ۵۰۰۰ نویسه باشد.', 'dotkala' ) ), 400 ); }
		$user = wp_get_current_user();
		$reply = wp_insert_comment( array( 'comment_post_ID' => $root->comment_post_ID, 'comment_parent' => $root->comment_ID, 'comment_type' => 'dk_private_reply', 'comment_approved' => 0, 'comment_content' => $content, 'user_id' => $user->ID, 'comment_author' => $user->display_name, 'comment_author_email' => $user->user_email, 'comment_meta' => array( '_dk_private_recipient' => (int) $root->user_id ) ) );
		if ( ! $reply ) { wp_send_json_error( array( 'message' => __( 'پاسخ ذخیره نشد.', 'dotkala' ) ), 500 ); }
	} elseif ( 'private-list' !== $operation ) { wp_send_json_error( array( 'message' => __( 'عملیات نامعتبر است.', 'dotkala' ) ), 400 ); }
	wp_send_json_success( array( 'replies' => dotkala_feedback_private_list( $root ) ) );
}
add_action( 'wp_ajax_dotkala_feedback', 'dotkala_feedback_ajax' );
add_action( 'wp_ajax_nopriv_dotkala_feedback', 'dotkala_feedback_ajax' );
function dotkala_feedback_actions( $comment ) {
	$id = $comment->comment_ID; $votes = dotkala_feedback_votes( $id );
	foreach ( array( 1 => array( 'like', 'مفید', 'up' ), -1 => array( 'dislike', 'نامفید', 'down' ) ) as $value => $item ) {
		echo '<button type="button" data-dk-feedback-vote="' . esc_attr( $value ) . '" data-comment-id="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $item[1] ) . '" aria-pressed="' . ( $votes['selected'] === $value ? 'true' : 'false' ) . '">' . dotkala_icon( $item[0] ) . '<span>' . esc_html( number_format_i18n( $votes[$item[2]] ) ) . '</span></button>';
	}
	if ( dotkala_feedback_can_moderate( $comment ) ) { echo '<button type="button" data-dk-feedback-pin data-comment-id="' . esc_attr( $id ) . '" aria-pressed="' . ( '1' === get_comment_meta( $id, '_dk_feedback_pinned', true ) ? 'true' : 'false' ) . '">' . dotkala_icon( 'pushpin' ) . esc_html__( 'سنجاق', 'dotkala' ) . '</button>'; }
}
function dotkala_feedback_private_ui( $comment ) {
	if ( ! is_user_logged_in() || $comment->comment_parent || ! $comment->user_id || ( ! dotkala_feedback_can_moderate( $comment ) && (int) $comment->user_id !== get_current_user_id() ) ) { return; }
	echo '<div class="dk-feedback-private" data-dk-private-thread="' . esc_attr( $comment->comment_ID ) . '"><div data-dk-private-replies></div>';
	if ( dotkala_feedback_can_moderate( $comment ) ) { echo '<details><summary>' . dotkala_icon( 'shield' ) . esc_html__( 'ارسال پاسخ خصوصی', 'dotkala' ) . '</summary><form data-dk-private-form><label>' . esc_html__( 'فقط نویسنده این دیدگاه و مدیران می‌توانند پاسخ را ببینند.', 'dotkala' ) . '<textarea name="content" required maxlength="5000" rows="3"></textarea></label><button class="button" type="submit">' . esc_html__( 'ارسال پاسخ خصوصی', 'dotkala' ) . '</button></form></details>'; }
	echo '<p class="dk-feedback-action-message" role="status" aria-live="polite"></p></div>';
}
add_action( 'wp_enqueue_scripts', static function () {
	if ( ! is_singular() ) { return; }
	wp_enqueue_script( 'dotkala-feedback', DOTKALA_URI . '/assets/js/feedback.js', array(), DOTKALA_VERSION . '.' . filemtime( DOTKALA_DIR . '/assets/js/feedback.js' ), true );
	wp_localize_script( 'dotkala-feedback', 'dotkalaFeedback', array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'dotkala-feedback' ), 'loggedIn' => is_user_logged_in(), 'login' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url( get_permalink() ) ) );
}, 30 );
