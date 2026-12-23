<?php

/**
 * Backflow functions.
 *
 * @package Backflow
 */

// Theme styles and scripts.
require_once get_stylesheet_directory() . '/inc/enqueue-theme-css.php';
require_once get_stylesheet_directory() . '/inc/enqueue-theme-fonts.php';
require_once get_stylesheet_directory() . '/inc/body-class.php';
require_once get_stylesheet_directory() . '/inc/mega-menu.php';
require_once get_stylesheet_directory() . '/inc/header-alert.php';

// WooCommerce customisations.
if (class_exists('WooCommerce')) {
	require_once get_stylesheet_directory() . '/inc/woocommerce.php';
	require_once get_stylesheet_directory() . '/inc/hide-guest-prices.php';
	require_once get_stylesheet_directory() . '/inc/shipping-info.php';
	require_once get_stylesheet_directory() . '/inc/product-documents.php';
	require_once get_stylesheet_directory() . '/inc/poa.php';
	require_once get_stylesheet_directory() . '/inc/add-to-cart-options.php';
	require_once get_stylesheet_directory() . '/inc/hide-grouped-children.php';
	require_once get_stylesheet_directory() . '/inc/admin-product-categories.php';
	require_once get_stylesheet_directory() . '/inc/variation-sku.php';
	require_once get_stylesheet_directory() . '/inc/trade-price-display.php';
	require_once get_stylesheet_directory() . '/inc/repair-parts.php';
	// require_once get_stylesheet_directory() . '/inc/grouped-breadcrumb.php';
}
