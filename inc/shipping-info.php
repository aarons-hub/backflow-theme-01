<?php

/**
 * Shipping note on product pages, after the product details block
 * (Additional information).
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
 * Add the note after the product details block on product pages.
 *
 * @param string $block_content Block HTML.
 * @return string
 */
function backflow_shipping_info_after_details($block_content)
{
	if (!is_product()) {
		return $block_content;
	}
	return $block_content . backflow_shipping_info_html();
}

add_filter('render_block_woocommerce/product-details', 'backflow_shipping_info_after_details');
