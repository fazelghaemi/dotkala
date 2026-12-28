<?php
/** Local fixture for guest story submission and editorial approval. */
if ( PHP_SAPI !== 'cli' ) {
	http_response_code( 404 );
	exit;
}
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( 'StoryPro_Stories_Pro' ) ) {
	exit( 1 );
}

$manifest = sys_get_temp_dir() . '/dotkala-story-fixture.json';
$option = StoryPro_Stories_Pro::OPTION_KEY;
$mode = $argv[1] ?? '';

if ( 'setup' === $mode ) {
	if ( is_file( $manifest ) ) {
		exit( 2 );
	}
	$post_id = wp_insert_post( array(
		'post_type' => 'page',
		'post_status' => 'publish',
		'post_title' => 'Dotkala story QA',
		'post_content' => '[storypro_pro]',
	) );
	update_post_meta( $post_id, '_dotkala_test_fixture', 'yes' );
	$overrides = array(
		'story_source' => 'stories',
		'submit_require_payment' => 0,
		'enable_user_submission' => 1,
		'show_add_story_tile' => 1,
		'guest_submission' => 1,
		'submit_requires_image' => 1,
		'front_theme_mode' => 'light',
		'engagement_mode' => 'real',
		'enable_ad_slot' => 0,
	);
	$previous = get_option( $option, null );
	$data = array(
		'page' => $post_id,
		'title' => 'Dotkala story QA ' . wp_generate_uuid4(),
		'url' => get_permalink( $post_id ),
		'previous' => array_intersect_key( (array) $previous, $overrides ),
		'keys' => array_keys( $overrides ),
		'existed' => null !== $previous,
	);
	file_put_contents( $manifest, wp_json_encode( $data ) );
	update_option( $option, array_replace( (array) $previous, $overrides ) );
	echo wp_json_encode( array_intersect_key( $data, array( 'title' => 1, 'url' => 1 ) ) );
	exit;
}

if ( ! is_file( $manifest ) ) {
	exit( 3 );
}
$data = json_decode( file_get_contents( $manifest ), true );
$story = get_page_by_title( $data['title'], OBJECT, 'storypro_story' );
if ( 'publish' === $mode ) {
	if ( ! $story || 'pending' !== $story->post_status || ! get_post_thumbnail_id( $story->ID ) ) {
		exit( 4 );
	}
	wp_update_post( array( 'ID' => $story->ID, 'post_status' => 'publish' ) );
	if ( ! get_post_meta( $story->ID, '_storypro_story_expire_ts', true ) ) {
		exit( 5 );
	}
	echo (int) $story->ID;
} elseif ( 'cleanup' === $mode ) {
	if ( $story ) {
		$attachment = get_post_thumbnail_id( $story->ID );
		if ( $attachment && $story->ID === (int) get_post_field( 'post_parent', $attachment ) ) {
			wp_delete_attachment( $attachment, true );
		}
		wp_delete_post( $story->ID, true );
	}
	if ( 'yes' === get_post_meta( $data['page'], '_dotkala_test_fixture', true ) ) {
		wp_delete_post( $data['page'], true );
	}
	$options = array_diff_key( (array) get_option( $option, array() ), array_flip( $data['keys'] ) );
	$options = array_replace( $options, $data['previous'] );
	if ( $options || $data['existed'] ) {
		update_option( $option, $options );
	} else {
		delete_option( $option );
	}
	unlink( $manifest );
}
