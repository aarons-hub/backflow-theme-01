<?php

/**
 * Variable products: show the chosen variation's SKU after the product meta.
 *
 * WooCommerce's SKU block shows the product's own SKU and doesn't change when
 * a size is picked, so it can stay blank. This adds a hidden line after the
 * product meta block, which the script fills in when a full combination is
 * picked and hides again when the selection is cleared.
 *
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Add the hidden SKU line after the product meta block on variable products.
 *
 * @param string $block_content Block HTML.
 * @return string
 */
function backflow_variation_sku_placeholder($block_content)
{
	if (!is_product()) {
		return $block_content;
	}
	$product = wc_get_product(get_the_ID());
	if (!$product || !$product->is_type('variable')) {
		return $block_content;
	}
	return $block_content . sprintf(
		'<p class="variation-sku" hidden>%s <span class="sku"></span></p>',
		esc_html__('SKU:', 'backflow')
	);
}

add_filter('render_block_woocommerce/product-meta', 'backflow_variation_sku_placeholder');

/**
 * The script, on product pages.
 *
 * @return void
 */
function backflow_variation_sku_script()
{
	if (!is_product()) {
		return;
	}
	$file = '/js/variation-sku.js';
	wp_enqueue_script(
		'backflow-variation-sku',
		get_stylesheet_directory_uri() . $file,
		array('jquery'),
		filemtime(get_stylesheet_directory() . $file),
		true
	);
}

add_action('wp_enqueue_scripts', 'backflow_variation_sku_script');
