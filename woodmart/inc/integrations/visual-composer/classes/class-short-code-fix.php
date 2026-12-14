<?php
if ( ! class_exists( 'WD_WPBakeryShortCodeFix' ) ) {
	/**
	 * Class fix for compatibility with WPB addons plugins.
	 */
	class WD_WPBakeryShortCodeFix {
		/**
		 * Shortcode tag.
		 *
		 * @var string
		 */
		protected $shortcode = '';

		/**
		 * Constructor.
		 *
		 * @param string $shortcode Shortcode tag.
		 */
		public function __construct( $shortcode = '' ) {
			$this->shortcode = (string) $shortcode;
		}

		/**
		 * Settings.
		 *
		 * @return null
		 */
		public function settings() {
			return null;
		}

		/**
		 * Get shortcode tag. Used by WPBakery filters (e.g. responsive hide since WPB 9.1).
		 *
		 * @return string
		 */
		public function getShortcode() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
			return $this->shortcode;
		}
	}
}
