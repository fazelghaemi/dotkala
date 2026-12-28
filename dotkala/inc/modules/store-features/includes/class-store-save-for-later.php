<?php
/** Move ordinary WooCommerce cart lines to and from a session list. */
defined( 'ABSPATH' ) || exit;

class Dotkala_Store_Save_For_Later extends BebanStore_Feature {
	const SESSION_KEY = 'dotkala_saved_cart_items';
	const MAX_ITEMS = 50;

	public function __construct() {
		parent::__construct( 'save_for_later_cart', __( 'Save for later', 'dotkala' ), '' );
	}

	protected function register_hooks() {
		add_action( 'template_redirect', array( $this, 'handle_action' ) );
		add_action( 'woocommerce_after_cart', array( $this, 'render_classic' ) );
		add_action( 'woocommerce_cart_is_empty', array( $this, 'render_classic' ) );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'render_block' ) );
	}

	private function is_available() {
		return is_cart() && WC()->session && WC()->cart && WC()->session->has_session();
	}

	private function nonce_action() {
		return 'dotkala_saved_cart_' . WC()->session->get_customer_id();
	}

	private function is_supported( $item ) {
		$core_fields = array(
			'key', 'product_id', 'variation_id', 'variation', 'quantity', 'data', 'data_hash',
			'line_tax_data', 'line_subtotal', 'line_subtotal_tax', 'line_total', 'line_tax',
		);
		return $item && $item['data']->is_type( array( 'simple', 'variation' ) )
			&& ! array_diff_key( $item, array_flip( $core_fields ) );
	}

	public function handle_action() {
		$command = isset( $_POST['dk_saved_cart'] ) && is_string( $_POST['dk_saved_cart'] )
			? wp_unslash( $_POST['dk_saved_cart'] )
			: '';
		if ( ! $command || ! $this->is_available() ) {
			return;
		}

		$nonce = isset( $_POST['_dk_saved_cart_nonce'] ) && is_string( $_POST['_dk_saved_cart_nonce'] )
			? sanitize_text_field( wp_unslash( $_POST['_dk_saved_cart_nonce'] ) )
			: '';
		if ( ! wp_verify_nonce( $nonce, $this->nonce_action() ) ) {
			wp_die( esc_html__( 'Your cart session has expired. Reload the cart and try again.', 'dotkala' ), '', array( 'response' => 403 ) );
		}

		$parts = explode( ':', $command, 2 );
		if ( count( $parts ) !== 2 || ! preg_match( '/^[a-f0-9]{32}$/D', $parts[1] ) ) {
			return;
		}

		list( $action, $key ) = $parts;
		$saved = WC()->session->get( self::SESSION_KEY, array() );

		if ( 'save' === $action ) {
			$item = WC()->cart->get_cart_item( $key );
			if ( ! $this->is_supported( $item ) ) {
				wc_add_notice( __( 'This item cannot be saved for later.', 'dotkala' ), 'error' );
			} elseif ( ! isset( $saved[ $key ] ) && count( $saved ) >= self::MAX_ITEMS ) {
				wc_add_notice( __( 'Remove an item from your saved list before adding another.', 'dotkala' ), 'error' );
			} elseif ( WC()->cart->remove_cart_item( $key ) ) {
				$item = array_intersect_key( $item, array_flip( array( 'product_id', 'variation_id', 'variation', 'quantity' ) ) );
				$item['quantity'] += $saved[ $key ]['quantity'] ?? 0;
				$saved[ $key ] = $item;
			}
		} elseif ( isset( $saved[ $key ] ) ) {
			if ( 'delete' === $action || ( 'restore' === $action && $this->restore_item( $saved[ $key ] ) ) ) {
				unset( $saved[ $key ] );
			}
		}

		WC()->session->set( self::SESSION_KEY, $saved );
		wp_safe_redirect( wc_get_cart_url(), 303 );
		exit;
	}

	private function restore_item( $item ) {
		$product_id = $item['product_id'];
		$quantity = $item['quantity'];
		$variation_id = $item['variation_id'];
		$variation = $item['variation'];
		$product = wc_get_product( $variation_id ?: $product_id );
		if ( ! $product || ( $variation_id && $product_id !== $product->get_parent_id() ) ) {
			wc_add_notice( __( 'This product is no longer available.', 'dotkala' ), 'error' );
			return false;
		}

		$errors = wc_notice_count( 'error' );
		$allowed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation );
		if ( $allowed && WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation ) ) {
			return true;
		}
		if ( wc_notice_count( 'error' ) === $errors ) {
			wc_add_notice( __( 'The saved item could not be returned to the cart.', 'dotkala' ), 'error' );
		}
		return false;
	}

	public function render_classic() {
		// The Cart block runs classic hooks internally and can discard their HTML.
		$cart_id = wc_get_page_id( 'cart' );
		if ( ! has_block( 'woocommerce/cart', $cart_id ) && ! has_block( 'woocommerce/cart', get_post_meta( $cart_id, '_dotkala_commerce_block_content', true ) ) ) {
			$this->render_list();
		}
	}

	public function render_block( $content ) {
		ob_start();
		$this->render_list();
		return $content . ob_get_clean();
	}

	private function render_list() {
		if ( ! $this->is_available() ) {
			return;
		}
		$active = array_filter( WC()->cart->get_cart(), array( $this, 'is_supported' ) );
		$saved = WC()->session->get( self::SESSION_KEY, array() );
		if ( ! $active && ! $saved ) {
			return;
		}
		$heading_id = wp_unique_id( 'dk-saved-cart-heading-' );
		?>
		<section class="dk-saved-cart" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
			<h2 id="<?php echo esc_attr( $heading_id ); ?>"><?php esc_html_e( 'Save for later', 'dotkala' ); ?></h2>
			<form method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
				<?php wp_nonce_field( $this->nonce_action(), '_dk_saved_cart_nonce', false ); ?>
				<?php if ( $active ) : ?>
					<div data-dk-active-cart>
					<h3><?php esc_html_e( 'Items in your cart', 'dotkala' ); ?></h3>
					<ul>
					<?php foreach ( $active as $key => $item ) : ?>
						<li data-dk-cart-key="<?php echo esc_attr( $key ); ?>">
							<span><?php echo esc_html( $item['data']->get_name() ); ?></span>
							<button type="submit" class="dk-btn button--ghost" name="dk_saved_cart" value="<?php echo esc_attr( 'save:' . $key ); ?>">
								<?php echo dotkala_icon( 'bookmark' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php esc_html_e( 'Save item', 'dotkala' ); ?>
							</button>
						</li>
					<?php endforeach; ?>
					</ul>
					</div>
				<?php endif; ?>
				<?php if ( $saved ) : ?>
					<h3><?php esc_html_e( 'Saved items', 'dotkala' ); ?></h3>
					<ul>
					<?php foreach ( $saved as $key => $item ) : ?>
						<?php $product = wc_get_product( $item['variation_id'] ?: $item['product_id'] ); ?>
						<li>
							<span>
								<?php echo $product && 'publish' === $product->get_status() ? esc_html( $product->get_name() ) : esc_html__( 'Unavailable product', 'dotkala' ); ?>
								<span class="dk-saved-cart__quantity"><?php echo esc_html( '× ' . number_format_i18n( $item['quantity'] ) ); ?></span>
							</span>
							<div class="dk-saved-cart__actions">
								<?php if ( $product && $product->is_purchasable() && $product->is_in_stock() ) : ?>
									<button type="submit" class="dk-btn button--ghost" name="dk_saved_cart" value="<?php echo esc_attr( 'restore:' . $key ); ?>">
										<?php echo dotkala_icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php esc_html_e( 'Return to cart', 'dotkala' ); ?>
									</button>
								<?php endif; ?>
								<button type="submit" class="dk-btn button--ghost" name="dk_saved_cart" value="<?php echo esc_attr( 'delete:' . $key ); ?>">
									<?php echo dotkala_icon( 'trash' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
									<?php esc_html_e( 'Remove saved item', 'dotkala' ); ?>
								</button>
							</div>
						</li>
					<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</form>
		</section>
		<?php
	}
}
