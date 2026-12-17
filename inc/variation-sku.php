<?php

/**
 * Variable products: show the chosen variation's SKU between its description
 * and its price, above Add to cart.
 *
 * WooCommerce's SKU block shows the product's own SKU and doesn't change when
 * a size is picked. Each variation's description is sent with its data and
 * shown when a full combination is picked, so the SKU is added to the end of
 * it and appears and disappears with the rest of the variation's details.
 *
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Add the SKU after the variation's description.
 *
 * @param array                $data      Variation data.
 * @param WC_Product           $product   Parent product.
 * @param WC_Product_Variation $variation Variation.
 * @return array
 */
function backflow_variation_sku($data, $product, $variation)
{
	$sku = $variation->get_sku(); // Falls back to the product's SKU.
	if ('' === $sku) {
		return $data;
	}
	$data['variation_description'] .= sprintf(
		'<p class="variation-sku">%s <span class="sku">%s</span></p>',
		esc_html__('SKU:', 'backflow'),
		esc_html($sku)
	);
	return $data;
}

add_filter('woocommerce_available_variation', 'backflow_variation_sku', 10, 3);
