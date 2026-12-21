<?php

/**
 * Shipping note on product pages, after the add-to-cart block and before
 * the product documents.
 *
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * The shipping note.
 *
 * @return string
 */
function backflow_shipping_info_html()
{
	return sprintf(
		'<p class="backflow-shipping-info has-small-font-size"><span>%s <a href="%s">%s</a></span></p>',
		esc_html__('Flat rate $35 Australia-wide. Rural orders may take longer.', 'backflow'),
		esc_url(home_url('/delivery-policy/')),
		esc_html__('Please see shipping details for more.', 'backflow')
	);
}

/**
 * Add the note after the add-to-cart block on product pages. Priority 5 puts
 * it before the documents box, which is added at 10.
 *
 * @param string $block_content Block HTML.
 * @return string
 */
function backflow_shipping_info_after_add_to_cart($block_content)
{
	if (!is_product()) {
		return $block_content;
	}
	return $block_content . backflow_shipping_info_html();
}

add_filter('render_block_woocommerce/add-to-cart-form', 'backflow_shipping_info_after_add_to_cart', 5);
