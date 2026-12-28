<?php
/** Verify the root icon catalog and all persisted navigation choices. */
if ( PHP_SAPI !== 'cli' ) { http_response_code( 404 ); exit; }
require dirname( __DIR__, 4 ) . '/wp-load.php';
$catalog = dotkala_icon_catalog();
foreach ( $catalog as $name => $path ) {
	if ( ! is_readable( DOTKALA_DIR . '/assets/icons/' . $path ) || false === strpos( dotkala_icon( $name ), 'data-dk-pack-icon=' ) ) { throw new RuntimeException( 'Invalid root icon: ' . $name ); }
}
$choices = SeeNav_Plugin::icons();
$legacy_count = 0;
foreach ( $choices as $key => $choice ) {
	if ( ! is_readable( DOTKALA_DIR . '/assets/icons/' . $choice[1] ) ) { throw new RuntimeException( 'Invalid navigation root asset: ' . $key ); }
	if ( 0 === strpos( $key, 'asset_' ) ) { ++$legacy_count; }
}
foreach ( glob( DOTKALA_DIR . '/inc/modules/navigation/assets/icons/*/*.svg' ) as $file ) {
	$relative = str_replace( '\\', '/', substr( $file, strlen( DOTKALA_DIR . '/inc/modules/navigation/assets/' ) ) );
	$key = 'asset_' . substr( sha1( $relative ), 0, 14 );
	if ( ! isset( $choices[ $key ] ) ) { throw new RuntimeException( 'Persisted navigation key lost: ' . $relative ); }
}
echo 'PASS ' . count( $catalog ) . ' root icons, ' . count( $choices ) . ' navigation choices, ' . $legacy_count . ' persisted asset keys.';
