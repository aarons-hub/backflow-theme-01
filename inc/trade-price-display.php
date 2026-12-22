<?php

/**
 * Show the trade saving on product pages: the full price crossed out, the
 * trade price, and a "Member price" badge.
 *
 * Display only. The discount itself is backflow_trade_price() in
 * inc/woocommerce.php.
 *
 * Loaded from functions.php after woocommerce.php and poa.php, only when
 * WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Add the full price and saving to the price of the product being viewed, or
 * its chosen variation. Price ranges and other products on the page (related,
 * up-sells) are unchanged.
 *
 * Only uses tags and attributes that WooCommerce's Product Price block keeps
 * when it updates the price (span, del, ins, small; class, aria-hidden).
 *
 * @param string     $html    Price HTML.
 * @param WC_Product $product Product or variation.
 * @return string
 */
function backflow_trade_saving_html($html, $product)
{
	if (!is_product() || !backflow_is_trade_user() || backflow_is_poa($product)) {
		return $html;
	}

	$viewed = get_queried_object_id();
	if ($product->get_id() !== $viewed && $product->get_parent_id() !== $viewed) {
		return $html;
	}

	// These have a price range, not a single price.
	if ($product->is_type(array('variable', 'grouped'))) {
		return $html;
	}

	$regular = $product->get_regular_price();
	$price   = $product->get_price();
	if ('' === $regular || '' === $price || (float) $price >= (float) $regular) {
		return $html;
	}

	$was = (float) wc_get_price_to_display($product, array('price' => $regular));
	$now = (float) wc_get_price_to_display($product, array('price' => $price));

	return sprintf(
		'<span class="backflow-price">%s</span>%s <span class="backflow-member-price">%s</span>',
		wc_format_sale_price($was, $now),
		$product->get_price_suffix(),
		esc_html__('Member price', 'backflow')
	);
}

// Before POA prices (20) and guests' prices (99) are hidden.
add_filter('woocommerce_get_price_html', 'backflow_trade_saving_html', 15, 2);

/**
 * Style the crossed-out price and the badge.
 *
 * @return void
 */
function backflow_trade_saving_style()
{
	if (!is_product()) {
		return;
	}
	wp_add_inline_style(
		'backflow-style',
		'.backflow-price del{opacity:.7;font-weight:400}'
			. '.backflow-price ins{text-decoration:none}'
			. '.backflow-member-price{display:inline-block;margin-left:.75rem;padding:.15em .5em;background:#e6e6e6;border-radius:2px;font-size:.875rem;line-height:1.5;vertical-align:middle;white-space:nowrap}'
	);
}

add_action('wp_enqueue_scripts', 'backflow_trade_saving_style', 20);
