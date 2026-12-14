<?php
namespace Nias_Course;

// course-widget.php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Nias course widget.
 *
 * render course widget in product page.
 *
 * @since 1.0.0
 */


include_once NIAS_FUNCTIONS;

// Define the function to display spot license





require_once( __DIR__ . '/course-render.php' );
require_once( __DIR__ . '/course-controls.php' );
class Nias_course_widget extends \Elementor\Widget_Base {

	public function __construct($data = [], $args = null) {
        parent::__construct($data, $args);
  
		wp_register_script(
			'nscourse-js',
			dotkala_module_url(__DIR__) . 'assets/course-management.js',
			array('jquery'),
			NIAS_COURSE_VERSION,
			true 
		);
		wp_enqueue_script('nscourse-js');
		
		wp_enqueue_style(
			'nscourse-css',
			dotkala_module_url(__DIR__) . 'assets/course-management.css',
			array(),
			NIAS_COURSE_VERSION
		);

     }

	public function get_name() {
		return 'niaslessons';
	 }
  
	 public function get_title() {
		return esc_html__( 'Dotkala Courses', 'nias-course-widget' );
	 }
  
	 public function get_icon() {
		  return 'nias-course-maker';
	 }
  
	 public function get_categories() {
		return [ 'nias-widget-category' ];
	}
	
	public function get_script_depends() {
		return [ 'nscourse-js' ];
	}

	public function get_style_depends() {
		return [ 'nscourse-css' ];
	}
    // ارث‌بری از کلاس Nias_course_render
    use Nias_course_render;

    // ارث‌بری از کلاس Nias_course_controls
    use Nias_course_controls;

}




  
  