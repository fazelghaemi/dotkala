<?php
/**
 * Navigation walker with mega menu and accessible submenu toggles.
 *
 * @package Dotkala
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end menu walker.
 */
class Dotkala_Nav_Walker extends Walker_Nav_Menu {

	/**
	 * Whether the current top-level item is a mega menu.
	 *
	 * @var bool
	 */
	protected $is_mega = false;

	/**
	 * Start a submenu level.
	 *
	 * @param string   $output Output buffer.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Menu args.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$indent = str_repeat( "\t", $depth );
		$class  = 0 === $depth && $this->is_mega ? 'sub-menu dk-submenu dk-mega' : 'sub-menu dk-submenu';

		$output .= "\n{$indent}<ul class=\"{$class}\">\n";
		if ( 0 === $depth && $this->is_mega && is_active_sidebar( 'mega-menu' ) ) {
			$output .= '<li class="dk-mega__promo" aria-hidden="false">';
			ob_start();
			dynamic_sidebar( 'mega-menu' );
			$output .= ob_get_clean();
			$output .= '</li>';
		}
	}

	/**
	 * Start an element.
	 *
	 * @param string   $output Output buffer.
	 * @param WP_Post  $item   Menu item.
	 * @param int      $depth  Depth.
	 * @param stdClass $args   Menu args.
	 * @param int      $id     Item id.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$classes   = empty( $item->classes ) ? array() : (array) $item->classes;
		$classes[] = 'menu-item-' . $item->ID;

		if ( 0 === $depth ) {
			$this->is_mega = in_array( 'mega-menu', $classes, true ) || in_array( 'dk-mega-menu', $classes, true );
			if ( $this->is_mega ) {
				$classes[] = 'dk-has-mega';
			}
		}

		$has_children = in_array( 'menu-item-has-children', $classes, true );
		$class_names  = implode( ' ', array_filter( array_unique( array_map( 'sanitize_html_class', $classes ) ) ) );

		$output .= '<li class="' . esc_attr( $class_names ) . '">';

		$atts = array(
			'href'  => ! empty( $item->url ) ? $item->url : '',
			'title' => ! empty( $item->attr_title ) ? $item->attr_title : '',
			'class' => 'menu-link',
		);

		if ( in_array( 'current-menu-item', $classes, true ) || in_array( 'current-menu-parent', $classes, true ) ) {
			$atts['aria-current'] = 'page';
		}

		$attributes = '';
		foreach ( $atts as $attr => $value ) {
			if ( '' !== $value ) {
				$attributes .= ' ' . $attr . '="' . esc_attr( $value ) . '"';
			}
		}

		$title = apply_filters( 'the_title', $item->title, $item->ID );
		$title = apply_filters( 'nav_menu_item_title', $title, $item, $args, $depth );

		$output .= '<a' . $attributes . '>' . esc_html( $title ) . '</a>';

		if ( $has_children ) {
			$output .= '<button type="button" class="dk-submenu-toggle" aria-expanded="false" aria-label="' . esc_attr__( 'Open submenu', 'dotkala' ) . '">' . dotkala_icon( 'chevron-down' ) . '</button>';
		}
	}

	/**
	 * Finish an element.
	 *
	 * @param string  $output Output buffer.
	 * @param WP_Post $item   Menu item.
	 * @param int     $depth  Depth.
	 * @param stdClass $args  Menu args.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= "</li>\n";
		if ( 0 === $depth ) {
			$this->is_mega = false;
		}
	}
}
