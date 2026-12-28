<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Comments template.
 *
 * @package Dotkala
 */

if ( post_password_required() ) {
	return;
}
?>
<?php dotkala_feedback_open(); ?>
<section id="comments" class="dk-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="dk-comments__title">
			<?php
			$dotkala_count = get_comments_number();
			printf(
				/* translators: %s: comment count. */
				esc_html( _n( '%s comment', '%s comments', $dotkala_count, 'dotkala' ) ),
				esc_html( number_format_i18n( $dotkala_count ) )
			);
			?>
		</h2>

		<ol class="dk-comments__list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 56,
					'callback' => 'dotkala_feedback_comment',
					'reverse_top_level' => false,
				)
			);
			?>
		</ol>

		<?php
		the_comments_pagination(
			array(
				'prev_text' => dotkala_icon( 'chevron-left' ) . '<span class="screen-reader-text">' . esc_html__( 'Previous comments', 'dotkala' ) . '</span>',
				'next_text' => dotkala_icon( 'chevron-right' ) . '<span class="screen-reader-text">' . esc_html__( 'Next comments', 'dotkala' ) . '</span>',
			)
		);
		?>

		<?php if ( ! comments_open() ) : ?>
			<p class="dk-comments__closed"><?php esc_html_e( 'Comments are closed.', 'dotkala' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'        => __( 'Leave a comment', 'dotkala' ),
			'class_submit'       => 'button',
			'comment_notes_before' => '',
		)
	);
	?>
</section>
<?php dotkala_feedback_close(); ?>
