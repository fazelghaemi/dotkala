<?php
/**
 * Customizer options.
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkbox sanitizer.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function dotkala_sanitize_checkbox( $value ) {
	return (bool) $value;
}

/**
 * Select sanitizer.
 *
 * @param string               $value   Raw value.
 * @param WP_Customize_Setting $setting Setting object.
 * @return string
 */
function dotkala_sanitize_select( $value, $setting ) {
	$control = $setting->manager->get_control( $setting->id );
	$choices = $control ? $control->choices : array();

	if ( ! is_scalar( $value ) ) {
		return $setting->default;
	}

	$value = (string) $value;

	return array_key_exists( $value, $choices ) ? $value : $setting->default;
}

/**
 * Number sanitizer with bounds.
 *
 * @param int                  $value   Raw value.
 * @param WP_Customize_Setting $setting Setting object.
 * @return int
 */
function dotkala_sanitize_number( $value, $setting ) {
	if ( ! is_scalar( $value ) || ! is_numeric( $value ) ) {
		$value = (int) $setting->default;
	} else {
		$value = (int) $value;
	}

	$control     = $setting->manager->get_control( $setting->id );
	$input_attrs = $control ? $control->input_attrs : array();

	if ( isset( $input_attrs['min'] ) && is_numeric( $input_attrs['min'] ) ) {
		$value = max( (int) $input_attrs['min'], $value );
	}
	if ( isset( $input_attrs['max'] ) && is_numeric( $input_attrs['max'] ) ) {
		$value = min( (int) $input_attrs['max'], $value );
	}

	return $value;
}

/**
 * Register settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function dotkala_customize_register( $wp_customize ) {
	$defaults = dotkala_defaults();

	$wp_customize->get_setting( 'blogname' )->transport = 'refresh';

	/* ---------------------------------------------------------------
	 * Design
	 * --------------------------------------------------------------- */
	$wp_customize->add_section(
		'dotkala_design',
		array(
			'title'    => __( 'Dotkala: Design', 'dotkala' ),
			'priority' => 30,
		)
	);

	$wp_customize->add_setting(
		'dotkala_accent',
		array(
			'default'           => $defaults['accent'],
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'dotkala_accent',
			array(
				'label'   => __( 'Accent color', 'dotkala' ),
				'section' => 'dotkala_design',
			)
		)
	);

	$wp_customize->add_setting(
		'dotkala_accent_hover',
		array(
			'default'           => $defaults['accent_hover'],
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'dotkala_accent_hover',
			array(
				'label'   => __( 'Accent hover color', 'dotkala' ),
				'section' => 'dotkala_design',
			)
		)
	);

	$wp_customize->add_setting(
		'dotkala_text_color',
		array(
			'default'           => $defaults['text_color'],
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'dotkala_text_color',
			array(
				'label'   => __( 'Body text color', 'dotkala' ),
				'section' => 'dotkala_design',
			)
		)
	);

	$wp_customize->add_setting(
		'dotkala_container_width',
		array(
			'default'           => $defaults['container_width'],
			'sanitize_callback' => 'dotkala_sanitize_number',
		)
	);
	$wp_customize->add_control(
		'dotkala_container_width',
		array(
			'label'       => __( 'Container width (px)', 'dotkala' ),
			'section'     => 'dotkala_design',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 960, 'max' => 1600, 'step' => 10 ),
		)
	);

	$wp_customize->add_setting(
		'dotkala_radius',
		array(
			'default'           => $defaults['radius'],
			'sanitize_callback' => 'dotkala_sanitize_number',
		)
	);
	$wp_customize->add_control(
		'dotkala_radius',
		array(
			'label'       => __( 'Corner radius (px)', 'dotkala' ),
			'section'     => 'dotkala_design',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 0, 'max' => 30, 'step' => 1 ),
		)
	);

	$wp_customize->add_setting(
		'dotkala_dark_mode_toggle',
		array(
			'default'           => $defaults['dark_mode_toggle'],
			'sanitize_callback' => 'dotkala_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'dotkala_dark_mode_toggle',
		array(
			'label'   => __( 'Show dark mode toggle', 'dotkala' ),
			'section' => 'dotkala_design',
			'type'    => 'checkbox',
		)
	);

	/* ---------------------------------------------------------------
	 * Header
	 * --------------------------------------------------------------- */
	$wp_customize->add_section(
		'dotkala_header',
		array(
			'title'    => __( 'Dotkala: Header', 'dotkala' ),
			'priority' => 31,
		)
	);

	$wp_customize->add_setting(
		'dotkala_header_layout',
		array(
			'default'           => $defaults['header_layout'],
			'sanitize_callback' => 'dotkala_sanitize_select',
		)
	);
	$wp_customize->add_control(
		'dotkala_header_layout',
		array(
			'label'   => __( 'Header layout', 'dotkala' ),
			'section' => 'dotkala_header',
			'type'    => 'select',
			'choices' => array(
				'marketplace' => __( 'Marketplace', 'dotkala' ),
				'classic'  => __( 'Classic — logo left, menu center', 'dotkala' ),
				'centered' => __( 'Centered — logo centered, menu below', 'dotkala' ),
				'minimal'  => __( 'Minimal — logo left, menu right', 'dotkala' ),
			),
		)
	);

	$wp_customize->add_setting(
		'dotkala_sticky_header',
		array(
			'default'           => $defaults['sticky_header'],
			'sanitize_callback' => 'dotkala_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'dotkala_sticky_header',
		array(
			'label'   => __( 'Sticky header', 'dotkala' ),
			'section' => 'dotkala_header',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'dotkala_topbar_enabled',
		array(
			'default'           => $defaults['topbar_enabled'],
			'sanitize_callback' => 'dotkala_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'dotkala_topbar_enabled',
		array(
			'label'   => __( 'Show top bar', 'dotkala' ),
			'section' => 'dotkala_header',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'dotkala_topbar_text',
		array(
			'default'           => $defaults['topbar_text'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'dotkala_topbar_text',
		array(
			'label'   => __( 'Top bar message', 'dotkala' ),
			'section' => 'dotkala_header',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'dotkala_header_phone',
		array(
			'default'           => $defaults['header_phone'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'dotkala_header_phone',
		array(
			'label'   => __( 'Phone number', 'dotkala' ),
			'section' => 'dotkala_header',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'dotkala_header_email',
		array(
			'default'           => $defaults['header_email'],
			'sanitize_callback' => 'sanitize_email',
		)
	);
	$wp_customize->add_control(
		'dotkala_header_email',
		array(
			'label'   => __( 'Email address', 'dotkala' ),
			'section' => 'dotkala_header',
			'type'    => 'email',
		)
	);

	/* ---------------------------------------------------------------
	 * Shop
	 * --------------------------------------------------------------- */
	$wp_customize->add_section(
		'dotkala_shop',
		array(
			'title'    => __( 'Dotkala: Shop', 'dotkala' ),
			'priority' => 32,
		)
	);

	$wp_customize->add_setting(
		'dotkala_shop_columns',
		array(
			'default'           => $defaults['shop_columns'],
			'sanitize_callback' => 'dotkala_sanitize_select',
		)
	);
	$wp_customize->add_control(
		'dotkala_shop_columns',
		array(
			'label'   => __( 'Products per row', 'dotkala' ),
			'section' => 'dotkala_shop',
			'type'    => 'select',
			'choices' => array( 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6' ),
		)
	);

	$wp_customize->add_setting(
		'dotkala_shop_per_page',
		array(
			'default'           => $defaults['shop_per_page'],
			'sanitize_callback' => 'dotkala_sanitize_number',
		)
	);
	$wp_customize->add_control(
		'dotkala_shop_per_page',
		array(
			'label'       => __( 'Products per page', 'dotkala' ),
			'section'     => 'dotkala_shop',
			'type'        => 'number',
			'input_attrs' => array( 'min' => 4, 'max' => 48, 'step' => 4 ),
		)
	);

	$wp_customize->add_setting(
		'dotkala_product_hover',
		array(
			'default'           => $defaults['product_hover'],
			'sanitize_callback' => 'dotkala_sanitize_select',
		)
	);
	$wp_customize->add_control(
		'dotkala_product_hover',
		array(
			'label'   => __( 'Product image hover', 'dotkala' ),
			'section' => 'dotkala_shop',
			'type'    => 'select',
			'choices' => array(
				'swap'  => __( 'Swap to gallery image', 'dotkala' ),
				'zoom'  => __( 'Zoom image', 'dotkala' ),
				'fade'  => __( 'Fade overlay', 'dotkala' ),
				'none'  => __( 'None', 'dotkala' ),
			),
		)
	);

	foreach ( array(
		'show_badges'        => __( 'Product badges', 'dotkala' ),
		'quick_view'         => __( 'Quick view', 'dotkala' ),
		'wishlist'           => __( 'Wishlist', 'dotkala' ),
		'compare'            => __( 'Compare', 'dotkala' ),
		'sticky_add_to_cart' => __( 'Sticky add to cart bar', 'dotkala' ),
		'shop_filters'       => __( 'Shop filters sidebar', 'dotkala' ),
	) as $key => $label ) {
		$wp_customize->add_setting(
			'dotkala_' . $key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => 'dotkala_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			'dotkala_' . $key,
			array(
				'label'   => $label,
				'section' => 'dotkala_shop',
				'type'    => 'checkbox',
			)
		);
	}

	/* ---------------------------------------------------------------
	 * Blog
	 * --------------------------------------------------------------- */
	$wp_customize->add_section(
		'dotkala_blog',
		array(
			'title'    => __( 'Dotkala: Blog', 'dotkala' ),
			'priority' => 33,
		)
	);

	$wp_customize->add_setting(
		'dotkala_blog_layout',
		array(
			'default'           => $defaults['blog_layout'],
			'sanitize_callback' => 'dotkala_sanitize_select',
		)
	);
	$wp_customize->add_control(
		'dotkala_blog_layout',
		array(
			'label'   => __( 'Blog layout', 'dotkala' ),
			'section' => 'dotkala_blog',
			'type'    => 'select',
			'choices' => array(
				'grid'  => __( 'Grid', 'dotkala' ),
				'list'  => __( 'List', 'dotkala' ),
			),
		)
	);

	/* ---------------------------------------------------------------
	 * Footer
	 * --------------------------------------------------------------- */
	$wp_customize->add_section(
		'dotkala_footer',
		array(
			'title'    => __( 'Dotkala: Footer', 'dotkala' ),
			'priority' => 34,
		)
	);

	$wp_customize->add_setting(
		'dotkala_footer_columns',
		array(
			'default'           => $defaults['footer_columns'],
			'sanitize_callback' => 'dotkala_sanitize_select',
		)
	);
	$wp_customize->add_control(
		'dotkala_footer_columns',
		array(
			'label'   => __( 'Footer columns', 'dotkala' ),
			'section' => 'dotkala_footer',
			'type'    => 'select',
			'choices' => array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ),
		)
	);

	$wp_customize->add_setting(
		'dotkala_footer_text',
		array(
			'default'           => $defaults['footer_text'],
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'dotkala_footer_text',
		array(
			'label'   => __( 'Footer intro text', 'dotkala' ),
			'section' => 'dotkala_footer',
			'type'    => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'dotkala_footer_copyright',
		array(
			'default'           => $defaults['footer_copyright'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'dotkala_footer_copyright',
		array(
			'label'   => __( 'Copyright text', 'dotkala' ),
			'section' => 'dotkala_footer',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'dotkala_newsletter_enabled',
		array(
			'default'           => $defaults['newsletter_enabled'],
			'sanitize_callback' => 'dotkala_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'dotkala_newsletter_enabled',
		array(
			'label'   => __( 'Footer newsletter form', 'dotkala' ),
			'section' => 'dotkala_footer',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'dotkala_back_to_top',
		array(
			'default'           => $defaults['back_to_top'],
			'sanitize_callback' => 'dotkala_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'dotkala_back_to_top',
		array(
			'label'   => __( 'Back to top button', 'dotkala' ),
			'section' => 'dotkala_footer',
			'type'    => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'dotkala_customize_register' );
