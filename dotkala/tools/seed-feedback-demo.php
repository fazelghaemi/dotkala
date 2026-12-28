<?php
/** Persistent, visibly labelled sample discussions requested for the local demo. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
$demo = get_option( 'dotkala_feedback_demo', array() );
$admin = get_user_by( 'login', 'ifusion' );
foreach ( array( 'product', 'post' ) as $kind ) {
	$id = absint( $demo[$kind] ?? 0 );
	if ( ! $id || 'feedback-' . $kind !== get_post_meta( $id, '_dotkala_demo_kind', true ) ) {
		if ( 'product' === $kind ) {
			$p = new WC_Product_Simple(); $p->set_name( 'کلاه روزمره — نمونه دیدگاه‌های دات‌کالا' ); $p->set_status( 'publish' ); $p->set_regular_price( '1250000' ); $p->set_description( 'این محصول و دیدگاه‌های آن برای نمایش و اعتبارسنجی طراحی قالب ساخته شده‌اند.' ); $p->set_reviews_allowed( true );
			$source = wc_get_product( 106 ); if ( $source ) { $p->set_image_id( $source->get_image_id() ); }
			$p->update_meta_data( '_dotkala_demo_kind', 'feedback-product' ); $id = $p->save();
		} else {
			$id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'گفت‌وگوی نمونه دات‌کالا', 'post_content' => 'این صفحه با دیدگاه‌های نمونه و پاسخ‌های تو‌در‌تو، برای نمایش و اعتبارسنجی رابط گفت‌وگو ساخته شده است.', 'comment_status' => 'open', 'meta_input' => array( '_dotkala_demo_kind' => 'feedback-post' ) ), true );
			if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); }
		}
		$demo[$kind] = $id; update_option( 'dotkala_feedback_demo', $demo, false );
	}
	$slots = array(
		'mary' => array( 'مریم', 'مدت زیادی دنبال محصولی با این طراحی بودم. کیفیت دوخت و بسته‌بندی خوب بود و اندازه با توضیحات مطابقت داشت. بهتر است تصویر رنگ‌ها در نور طبیعی هم اضافه شود.', '', 4, false ),
		'support' => array( 'پشتیبانی دات‌کالا', 'از اینکه تجربه‌تان را به اشتراک گذاشتید ممنونیم. پیشنهاد تصویر در نور طبیعی را برای تکمیل گالری ثبت کردیم.', 'mary', 0, true ),
		'mary-reply' => array( 'مریم', 'ممنون از پاسخ شما. امکان شست‌وشو با آب سرد هم وجود دارد؟', 'support', 0, false ),
		'ali' => array( 'علی', 'رنگ و جنس با توضیحات هماهنگ بود. قبل از انتخاب اندازه، راهنمای محصول را خواندم و نتیجه مناسب بود.', '', 5, false ),
		'answer' => array( 'پشتیبانی دات‌کالا', 'خوشحالیم که راهنمای اندازه برایتان مفید بوده است. برای نگهداری بهتر، دستور روی برچسب محصول را رعایت کنید.', 'ali', 0, true ),
		'sara' => array( 'سارا', 'طراحی و ظاهر را دوست داشتم. برای انتخاب دقیق‌تر، اندازه‌گیری دور سر در راهنمای محصول کمک‌کننده خواهد بود.', '', 3, false ),
	);
	$comments = array();
	foreach ( $slots as $slot => $data ) {
		$timestamp = time() - ( count( $slots ) - array_search( $slot, array_keys( $slots ), true ) ) * DAY_IN_SECONDS;
		$existing = get_comments( array( 'post_id' => $id, 'type' => 'product' === $kind ? 'review' : 'comment', 'status' => 'all', 'number' => 1, 'meta_key' => '_dotkala_demo_slot', 'meta_value' => $kind . '-' . $slot ) );
		if ( $existing ) {
			$comments[$slot] = $existing[0]->comment_ID;
			if ( ! get_comment_meta( $comments[$slot], '_dotkala_demo_dated', true ) ) { wp_update_comment( array( 'comment_ID' => $comments[$slot], 'comment_date' => wp_date( 'Y-m-d H:i:s', $timestamp ), 'comment_date_gmt' => gmdate( 'Y-m-d H:i:s', $timestamp ) ) ); update_comment_meta( $comments[$slot], '_dotkala_demo_dated', 1 ); }
			continue;
		}
		$meta = array( '_dotkala_demo' => 'feedback-v1', '_dotkala_demo_slot' => $kind . '-' . $slot, '_dotkala_demo_dated' => 1 );
		if ( 'product' === $kind && $data[3] ) { $meta['rating'] = $data[3]; }
		$comments[$slot] = wp_insert_comment( array( 'comment_post_ID' => $id, 'comment_author' => $data[0], 'comment_author_email' => $slot . '@example.invalid', 'comment_content' => $data[1], 'comment_type' => 'product' === $kind ? 'review' : 'comment', 'comment_parent' => $data[2] ? $comments[$data[2]] : 0, 'comment_approved' => 1, 'user_id' => $data[4] && $admin ? $admin->ID : 0, 'comment_meta' => $meta, 'comment_date' => wp_date( 'Y-m-d H:i:s', $timestamp ), 'comment_date_gmt' => gmdate( 'Y-m-d H:i:s', $timestamp ) ) );
		if ( ! $comments[$slot] ) { throw new RuntimeException( 'Sample comment insertion failed.' ); }
	}
	wp_update_comment_count_now( $id );
	if ( 'product' === $kind ) { WC_Comments::maybe_update_product_average_rating( $id ); }
}
if ( false === get_option( 'dotkala_feedback_thread_backup', false ) ) { add_option( 'dotkala_feedback_thread_backup', array( 'thread_comments' => get_option( 'thread_comments' ), 'thread_comments_depth' => get_option( 'thread_comments_depth' ) ), '', false ); }
update_option( 'thread_comments', 1 ); update_option( 'thread_comments_depth', 5 );
echo wp_json_encode( array_map( 'get_permalink', $demo ) );
