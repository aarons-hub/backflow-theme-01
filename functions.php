<?php

/**
 * Backflow functions.
 *
 * @package Backflow
 */

// Theme styles and scripts.
require_once get_stylesheet_directory() . '/inc/enqueue.php';

// Block patterns: only the theme's own.
// require_once get_stylesheet_directory() . '/inc/disable-patterns.php';

// WooCommerce customisations.
if (class_exists('WooCommerce')) {
	require_once get_stylesheet_directory() . '/inc/woocommerce.php';
	require_once get_stylesheet_directory() . '/inc/shipping-info.php';
	require_once get_stylesheet_directory() . '/inc/product-documents.php';
	require_once get_stylesheet_directory() . '/inc/variation-sku.php';
	require_once get_stylesheet_directory() . '/inc/poa.php';
	require_once get_stylesheet_directory() . '/inc/hide-grouped-children.php';
	// require_once get_stylesheet_directory() . '/inc/grouped-breadcrumb.php'; // Testing.
}
