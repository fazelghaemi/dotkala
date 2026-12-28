<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Site header.
 *
 * @package Dotkala
 */

$dotkala_layout = dotkala_option( 'header_layout' );
?>
<!doctype html>
<html <?php language_attributes(); ?> data-theme="<?php echo esc_attr( ( isset( $_COOKIE['dotkala_theme'] ) && 'dark' === sanitize_text_field( wp_unslash( $_COOKIE['dotkala_theme'] ) ) ) ? 'dark' : 'light' ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#dk-content"><?php esc_html_e( 'Skip to content', 'dotkala' ); ?></a>

<div id="page" class="dk-site">
	<?php get_template_part( 'template-parts/header/topbar' ); ?>

	<header id="masthead" class="dk-header dk-header--<?php echo esc_attr( $dotkala_layout ); ?>">
		<?php if ( 'marketplace' === $dotkala_layout ) : ?>
			<?php get_template_part( 'template-parts/header/marketplace' ); ?>
		<?php elseif ( 'centered' === $dotkala_layout ) : ?>
			<div class="dk-header__row dk-header__row--main">
				<div class="container dk-header__inner">
					<?php get_template_part( 'template-parts/header/mobile-toggle' ); ?>
					<?php get_template_part( 'template-parts/header/logo' ); ?>
					<?php get_template_part( 'template-parts/header/actions' ); ?>
				</div>
			</div>
			<div class="dk-header__row dk-header__row--nav">
				<div class="container dk-header__nav">
					<?php get_template_part( 'template-parts/header/nav' ); ?>
				</div>
			</div>
		<?php else : ?>
			<div class="dk-header__row dk-header__row--main">
				<div class="container dk-header__inner">
					<?php get_template_part( 'template-parts/header/mobile-toggle' ); ?>
					<?php get_template_part( 'template-parts/header/logo' ); ?>
					<div class="dk-header__nav">
						<?php get_template_part( 'template-parts/header/nav' ); ?>
					</div>
					<?php get_template_part( 'template-parts/header/actions' ); ?>
				</div>
			</div>
		<?php endif; ?>
	</header>

	<?php get_template_part( 'template-parts/header/mobile-drawer' ); ?>
	<?php get_template_part( 'template-parts/header/search' ); ?>

	<main id="dk-content" class="dk-main">
