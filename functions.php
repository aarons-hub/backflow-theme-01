<?php

/**
 * Backflow functions.
 *
 * @package Backflow
 */

// WooCommerce customisations.
if (class_exists('WooCommerce')) {
	require_once get_stylesheet_directory() . '/inc/woocommerce.php';
	require_once get_stylesheet_directory() . '/inc/product-documents.php';
}
