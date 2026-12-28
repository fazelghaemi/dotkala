<?php
/** Shared review layout around the installed WooCommerce form and pagination. */
defined( 'ABSPATH' ) || exit;
if ( ! comments_open() ) { return; }
dotkala_feedback_open();
require WC()->plugin_path() . '/templates/single-product-reviews.php';
dotkala_feedback_close();
