<?php

/**
 * Backflow functions.
 *
 * @package Backflow
 */

// Theme styles and scripts.
require_once get_stylesheet_directory() . '/inc/enqueue.php';

// WooCommerce customisations.
if (class_exists('WooCommerce')) {
	require_once get_stylesheet_directory() . '/inc/woocommerce.php';
	require_once get_stylesheet_directory() . '/inc/product-documents.php';
	require_once get_stylesheet_directory() . '/inc/hide-grouped-children.php';
}
