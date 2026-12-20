<?php

/**
 * Variable products: show the chosen variation's SKU in the SKU block.
 *
 * WooCommerce's SKU block changes with the chosen variation, but it prints
 * nothing when the product itself has no SKU, so there is nothing to change.
 * This prints the same markup for those products, hidden until a variation
 * with a SKU is chosen. WooCommerce's own script fills it in.
 *
 * Works with the "Add to Cart + Options (Beta)" block. Loaded from
 * functions.php after add-to-cart-options.php, only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Print the SKU block on a variable product's own page when it has no SKU.
 *
 * @param string   $block_content Block HTML, empty when the product has no SKU.
 * @param array    $parsed_block  Parsed block, for its prefix and suffix.
 * @param WP_Block $instance      Block instance, for the product ID.
 * @return string
 */
function backflow_variation_sku_block($block_content, $parsed_block, $instance)
{
	if ('' !== trim($block_content) || isset($instance->context['query']['isProductCollectionBlock'])) {
		return $block_content;
	}

	$product = backflow_viewed_variable_product($instance->context['postId'] ?? 0);
	if (!$product || $product->get_sku()) {
		return $block_content;
	}

	wp_enqueue_script_module('woocommerce/product-elements');

	return sprintf(
		'<div class="wc-block-components-product-sku wc-block-grid__product-sku wp-block-woocommerce-product-sku product_meta wp-block-post-terms" data-wp-interactive="woocommerce/products" data-wp-bind--hidden="!state.productInContext.sku" hidden><span class="wp-block-post-terms__prefix">%s</span> <span class="sku" data-wp-text="state.productInContext.sku"></span> %s</div>',
		wp_kses_post($parsed_block['attrs']['prefix'] ?? __('SKU: ', 'backflow')),
		wp_kses_post($parsed_block['attrs']['suffix'] ?? '')
	);
}

add_filter('render_block_woocommerce/product-sku', 'backflow_variation_sku_block', 10, 3);
