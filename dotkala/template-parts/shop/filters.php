<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Shop filter form (sidebar and mobile drawer share this markup).
 *
 * @package Dotkala
 */

$dotkala_categories = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'number'     => 30,
	)
);

$dotkala_attributes = wc_get_attribute_taxonomies();
$dotkala_max_attrs  = 3;
$dotkala_used_attrs = 0;

$dotkala_selected_cats = isset( $_GET['dk_categories'] ) ? dotkala_rest_parse_ids( wp_unslash( $_GET['dk_categories'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$dotkala_selected_attrs = array();
foreach ( isset( $_GET['attrs'] ) && is_array( $_GET['attrs'] ) ? wp_unslash( $_GET['attrs'] ) : array() as $taxonomy => $values ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$values = is_array( $values ) ? $values : explode( ',', is_scalar( $values ) ? (string) $values : '' );
	$dotkala_selected_attrs[ sanitize_key( $taxonomy ) ] = array_map( 'sanitize_title', array_filter( $values, 'is_scalar' ) );
}
$dotkala_selected_prices = array();
foreach ( array( 'min_price', 'max_price' ) as $key ) { $dotkala_selected_prices[$key] = isset( $_GET[$key] ) && is_scalar( $_GET[$key] ) && is_numeric( $_GET[$key] ) ? (string) max( 0, (float) $_GET[$key] ) : ''; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$dotkala_selected_onsale = isset( $_GET['on_sale'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['on_sale'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$dotkala_selected_instock = isset( $_GET['in_stock'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['in_stock'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<form class="dk-filters" data-dk-filters method="get">
	<?php if ( is_search() && 'product' === get_query_var( 'post_type' ) ) : ?><input type="hidden" name="post_type" value="product"><input type="hidden" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>"><?php endif; ?>
	<div class="dk-filter">
		<h3 class="dk-filter__title"><?php esc_html_e( 'Price', 'dotkala' ); ?></h3>
		<div class="dk-filter__price">
			<label class="screen-reader-text" for="dk-min-price"><?php esc_html_e( 'Minimum price', 'dotkala' ); ?></label>
			<input type="number" id="dk-min-price" name="min_price" min="0" step="1" inputmode="numeric" value="<?php echo esc_attr( $dotkala_selected_prices['min_price'] ); ?>" placeholder="<?php esc_attr_e( 'Min', 'dotkala' ); ?>">
			<span class="dk-filter__price-sep" aria-hidden="true">—</span>
			<label class="screen-reader-text" for="dk-max-price"><?php esc_html_e( 'Maximum price', 'dotkala' ); ?></label>
			<input type="number" id="dk-max-price" name="max_price" min="0" step="1" inputmode="numeric" value="<?php echo esc_attr( $dotkala_selected_prices['max_price'] ); ?>" placeholder="<?php esc_attr_e( 'Max', 'dotkala' ); ?>">
		</div>
	</div>

	<?php if ( ! empty( $dotkala_categories ) && ! is_wp_error( $dotkala_categories ) ) : ?>
		<div class="dk-filter">
			<h3 class="dk-filter__title"><?php esc_html_e( 'Categories', 'dotkala' ); ?></h3>
			<ul class="dk-filter__list">
				<?php foreach ( $dotkala_categories as $dotkala_category ) : ?>
					<?php
					$dotkala_children = get_terms(
						array(
							'taxonomy'   => 'product_cat',
							'hide_empty' => true,
							'parent'     => $dotkala_category->term_id,
						)
					);
					?>
					<li>
						<label class="dk-check">
							<input type="checkbox" name="dk_categories[]" value="<?php echo esc_attr( $dotkala_category->term_id ); ?>" <?php checked( in_array( (int) $dotkala_category->term_id, $dotkala_selected_cats, true ) ); ?>>
							<span class="dk-check__label"><?php echo esc_html( $dotkala_category->name ); ?></span>
							<span class="dk-check__count"><?php echo esc_html( number_format_i18n( $dotkala_category->count ) ); ?></span>
						</label>

						<?php if ( ! empty( $dotkala_children ) && ! is_wp_error( $dotkala_children ) ) : ?>
							<ul class="dk-filter__sublist">
								<?php foreach ( $dotkala_children as $dotkala_child ) : ?>
									<li>
										<label class="dk-check">
											<input type="checkbox" name="dk_categories[]" value="<?php echo esc_attr( $dotkala_child->term_id ); ?>" <?php checked( in_array( (int) $dotkala_child->term_id, $dotkala_selected_cats, true ) ); ?>>
											<span class="dk-check__label"><?php echo esc_html( $dotkala_child->name ); ?></span>
										</label>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php
	foreach ( $dotkala_attributes as $dotkala_attribute ) :
		if ( $dotkala_used_attrs >= $dotkala_max_attrs ) {
			break;
		}

		$dotkala_taxonomy = wc_attribute_taxonomy_name( $dotkala_attribute->attribute_name );
		if ( ! taxonomy_exists( $dotkala_taxonomy ) ) {
			continue;
		}

		$dotkala_terms = get_terms(
			array(
				'taxonomy'   => $dotkala_taxonomy,
				'hide_empty' => true,
				'number'     => 24,
			)
		);

		if ( empty( $dotkala_terms ) || is_wp_error( $dotkala_terms ) ) {
			continue;
		}

		$dotkala_is_color = ( 'color' === $dotkala_attribute->attribute_type || 0 === strpos( $dotkala_attribute->attribute_name, 'color' ) );
		$dotkala_used_attrs++;
		?>
		<div class="dk-filter" data-filter-attribute="<?php echo esc_attr( $dotkala_attribute->attribute_name ); ?>">
			<h3 class="dk-filter__title"><?php echo esc_html( wc_attribute_label( $dotkala_taxonomy ) ); ?></h3>

			<?php if ( $dotkala_is_color ) : ?>
				<div class="dk-filter__swatches">
					<?php
					foreach ( $dotkala_terms as $dotkala_term ) :
						$dotkala_color = get_term_meta( $dotkala_term->term_id, 'dk_color', true );
						$dotkala_image = get_term_meta( $dotkala_term->term_id, 'dk_image', true );
						$dotkala_style = $dotkala_image ? 'background-image:url(' . esc_url( $dotkala_image ) . ')' : 'background-color:' . esc_attr( $dotkala_color ? $dotkala_color : '#cccccc' );
						?>
						<label class="dk-swatch-check" title="<?php echo esc_attr( $dotkala_term->name ); ?>">
							<input type="checkbox" name="attrs[<?php echo esc_attr( $dotkala_taxonomy ); ?>][]" value="<?php echo esc_attr( $dotkala_term->slug ); ?>" <?php checked( in_array( $dotkala_term->slug, $dotkala_selected_attrs[$dotkala_taxonomy] ?? array(), true ) ); ?>>
							<span class="dk-swatch-check__dot" style="<?php echo esc_attr( $dotkala_style ); ?>"></span>
							<span class="screen-reader-text"><?php echo esc_html( $dotkala_term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<ul class="dk-filter__list">
					<?php foreach ( $dotkala_terms as $dotkala_term ) : ?>
						<li>
							<label class="dk-check">
								<input type="checkbox" name="attrs[<?php echo esc_attr( $dotkala_taxonomy ); ?>][]" value="<?php echo esc_attr( $dotkala_term->slug ); ?>" <?php checked( in_array( $dotkala_term->slug, $dotkala_selected_attrs[$dotkala_taxonomy] ?? array(), true ) ); ?>>
								<span class="dk-check__label"><?php echo esc_html( $dotkala_term->name ); ?></span>
								<span class="dk-check__count"><?php echo esc_html( number_format_i18n( $dotkala_term->count ) ); ?></span>
							</label>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>

	<div class="dk-filter">
		<h3 class="dk-filter__title"><?php esc_html_e( 'Availability', 'dotkala' ); ?></h3>
		<ul class="dk-filter__list">
			<li>
				<label class="dk-check">
					<input type="checkbox" name="on_sale" value="1" <?php checked( $dotkala_selected_onsale ); ?>>
					<span class="dk-check__label"><?php esc_html_e( 'On sale', 'dotkala' ); ?></span>
				</label>
			</li>
			<li>
				<label class="dk-check">
					<input type="checkbox" name="in_stock" value="1" <?php checked( $dotkala_selected_instock ); ?>>
					<span class="dk-check__label"><?php esc_html_e( 'In stock', 'dotkala' ); ?></span>
				</label>
			</li>
		</ul>
	</div>

	<div class="dk-filter__actions">
		<button type="submit" class="button dk-filters__apply"><?php esc_html_e( 'Apply filters', 'dotkala' ); ?></button>
		<button type="reset" class="button button--ghost dk-filters__reset"><?php esc_html_e( 'Reset', 'dotkala' ); ?></button>
	</div>
</form>
