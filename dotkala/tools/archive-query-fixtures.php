<?php
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) ) { exit( 1 ); }
$key = 'dotkala_qa_archive_fixture';
if ( 'create' === ( $argv[1] ?? '' ) ) {
	if ( false !== get_option( $key, false ) ) { throw new RuntimeException( 'Archive fixture already exists.' ); }
	$tag = 'DotkalaQAArchive' . wp_generate_password( 10, false );
	$term = wp_insert_term( $tag, 'category' ); if ( is_wp_error( $term ) ) { throw new RuntimeException( $term->get_error_message() ); }
	$category = $term['term_id']; update_term_meta( $category, '_dotkala_qa_fixture', $tag );
	add_option( $key, array( 'tag' => $tag, 'category' => $category, 'per_page' => get_option( 'posts_per_page' ) ), '', false );
	$ids = array();
	foreach ( array( 'A1', 'A2', 'B1' ) as $index => $suffix ) {
		$id = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $tag . ' ' . $suffix, 'post_content' => 'Local query fixture.', 'post_date' => wp_date( 'Y-m-d H:i:s', time() - ( 3 - $index ) * MINUTE_IN_SECONDS ), 'post_category' => 'B1' === $suffix ? array( (int) get_option( 'default_category' ) ) : array( $category ), 'meta_input' => array( '_dotkala_qa_fixture' => $tag ) ), true );
		if ( is_wp_error( $id ) ) { throw new RuntimeException( $id->get_error_message() ); } $ids[ $suffix ] = $id;
	}
	update_option( 'posts_per_page', 1 );
	echo wp_json_encode( array( 'category' => $category, 'search' => $tag, 'ids' => $ids ) );
} elseif ( 'cleanup' === ( $argv[1] ?? '' ) ) {
	$fixture = get_option( $key ); if ( ! is_array( $fixture ) ) { throw new RuntimeException( 'No owned archive fixture.' ); }
	update_option( 'posts_per_page', $fixture['per_page'] );
	if ( get_option( 'posts_per_page' ) != $fixture['per_page'] ) { throw new RuntimeException( 'Posts-per-page restoration failed.' ); }
	$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_dotkala_qa_fixture', 'meta_value' => $fixture['tag'] ) );
	foreach ( $ids as $id ) { if ( $fixture['tag'] !== get_post_meta( $id, '_dotkala_qa_fixture', true ) ) { throw new RuntimeException( 'Ownership mismatch.' ); } wp_delete_post( $id, true ); }
	if ( $fixture['tag'] !== get_term_meta( $fixture['category'], '_dotkala_qa_fixture', true ) ) { throw new RuntimeException( 'Category ownership mismatch.' ); }
	wp_delete_term( $fixture['category'], 'category' ); delete_option( $key ); echo 'owned posts/category removed and posts-per-page restored';
}
