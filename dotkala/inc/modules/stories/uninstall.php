<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Cleanup for Dotkala story data.
 * Removes plugin options + rolling analytics totals. Story posts are preserved.
 */
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('storypro_stories_pro_options');
delete_option('storypro_daily');
