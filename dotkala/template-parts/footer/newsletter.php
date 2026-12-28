<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Newsletter signup form.
 *
 * @package Dotkala
 */
?>
<form class="dk-newsletter" data-dk-newsletter novalidate>
	<label class="screen-reader-text" for="dk-newsletter-email"><?php esc_html_e( 'Email address', 'dotkala' ); ?></label>
	<div class="dk-newsletter__field">
		<input type="email" id="dk-newsletter-email" name="email" placeholder="<?php esc_attr_e( 'Your email address', 'dotkala' ); ?>" autocomplete="email" required>
		<?php if ( ! empty( $args['icon_only'] ) ) : ?>
			<button type="submit" class="button dk-newsletter__icon-button">
				<?php echo dotkala_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Subscribe', 'dotkala' ); ?></span>
			</button>
		<?php else : ?>
			<button type="submit" class="button"><?php esc_html_e( 'Subscribe', 'dotkala' ); ?></button>
		<?php endif; ?>
	</div>
	<p class="dk-newsletter__status" data-dk-newsletter-status role="status" aria-live="polite"></p>
</form>
