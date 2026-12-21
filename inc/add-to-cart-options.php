<?php

/**
 * Support for WooCommerce's "Add to Cart + Options (Beta)" block.
 *
 * That block doesn't use the variation data or events of the original "Add to
 * Cart with Options" block, so the shipping note, product documents and Price
 * on application features are connected to it here. The original block's
 * versions stay in their own files, so either block can be used.
 *
 * Loaded from functions.php after shipping-info.php, product-documents.php
 * and poa.php, only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * The variable product whose own page this is, or null.
 *
 * @param int $product_id Product ID.
 * @return WC_Product_Variable|null
 */
function backflow_viewed_variable_product($product_id)
{
	if (!is_product() || get_queried_object_id() !== (int) $product_id) {
		return null;
	}
	$product = wc_get_product($product_id);
	return $product instanceof WC_Product_Variable ? $product : null;
}

/**
 * Whether the Product Price block updates when an option is chosen. WooCommerce
 * only does that when prices differ (the same test as the block's own).
 *
 * @param WC_Product_Variable $product Variable product.
 * @return bool
 */
function backflow_price_block_updates($product)
{
	return $product->get_variation_sale_price('min') !== $product->get_variation_sale_price('max')
		|| $product->get_variation_regular_price('min') !== $product->get_variation_regular_price('max');
}

/**
 * What js/add-to-cart-options.js needs for each variation: its documents, its
 * link for the Enquire about this button, its enquiry link again if it's POA,
 * and for logged-in shoppers its price, when the Product Price block won't
 * show it.
 *
 * @param WC_Product_Variable $product Variable product.
 * @return array Variation ID => data.
 */
function backflow_options_data($product)
{
	$send_price = is_user_logged_in() && !backflow_price_block_updates($product);
	$data       = array();

	foreach ($product->get_available_variations('objects') as $variation) {
		$item = array(
			'docs' => backflow_docs_html($variation),
			'link' => backflow_poa_enquiry_url($variation),
		);
		if (backflow_is_poa($variation)) {
			$item['enquiry'] = backflow_poa_enquiry_url($variation);
		} elseif ($send_price) {
			$item['price'] = $variation->get_price_html();
		}
		$data[$variation->get_id()] = $item;
	}
	return $data;
}

/**
 * Wrap the block on variable products' own pages, adding the POA text and
 * enquiry button (hidden until a POA variation is chosen) and the data.
 *
 * Priority 1, so the shipping note (5) and documents (10) come after it.
 *
 * @param string   $block_content Block HTML.
 * @param array    $parsed_block  Unused.
 * @param WP_Block $instance      Block instance, for the product ID.
 * @return string
 */
function backflow_options_wrapper($block_content, $parsed_block, $instance)
{
	$product_id = !empty($instance->context['postId']) ? $instance->context['postId'] : get_the_ID();
	$product    = backflow_viewed_variable_product($product_id);
	if (!$product) {
		return $block_content;
	}

	// The script watches this. The field's own value isn't emptied when the
	// choice is cleared, but a data attribute is removed.
	$html = new WP_HTML_Tag_Processor($block_content);
	while ($html->next_tag('input')) {
		if ('variation_id' === $html->get_attribute('name')) {
			$html->set_attribute('data-wp-bind--data-variation-id', 'woocommerce/products::state.productVariationInContext.id');
			break;
		}
	}
	$block_content = $html->get_updated_html();

	wp_enqueue_script(
		'backflow-add-to-cart-options',
		get_stylesheet_directory_uri() . '/js/add-to-cart-options.js',
		array(),
		filemtime(get_stylesheet_directory() . '/js/add-to-cart-options.js'),
		true
	);

	return sprintf(
		'<div class="backflow-options">%s<div class="backflow-options__poa" aria-live="polite" hidden><p>%s</p><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div></div><script type="application/json" class="backflow-options__data">%s</script></div>',
		$block_content,
		esc_html__('Price on application only', 'backflow'),
		esc_url(home_url('/' . BACKFLOW_ENQUIRY_PAGE_PATH . '/')),
		esc_html__('Enquire about this', 'backflow'),
		wp_json_encode((object) backflow_options_data($product), JSON_HEX_TAG | JSON_HEX_AMP)
	);
}

/**
 * An "Enquire about this" button after Add to cart (or Login for pricing), on
 * every product page, for shoppers who aren't ready to buy. On variable
 * products the script points it at the chosen variation, and hides it while
 * a POA variation shows its own.
 *
 * Priority 2, after the wrapper (1) and before the shipping note (5).
 *
 * @param string   $block_content Block HTML.
 * @param array    $parsed_block  Unused.
 * @param WP_Block $instance      Block instance, for the product ID.
 * @return string
 */
function backflow_options_enquire_button($block_content, $parsed_block, $instance)
{
	$product_id = !empty($instance->context['postId']) ? $instance->context['postId'] : get_the_ID();
	if (!is_product() || get_queried_object_id() !== (int) $product_id) {
		return $block_content;
	}
	$product = wc_get_product($product_id);
	if (!$product) {
		return $block_content;
	}
	return $block_content . sprintf(
		'<div class="wp-block-button backflow-enquire"><a class="wp-block-button__link wp-element-button" href="%s" data-backflow-enquire>%s</a></div>',
		esc_url(backflow_poa_enquiry_url($product)),
		esc_html__('Enquire about this', 'backflow')
	);
}

add_filter('render_block_woocommerce/add-to-cart-with-options', 'backflow_options_wrapper', 1, 3);
add_filter('render_block_woocommerce/add-to-cart-with-options', 'backflow_options_enquire_button', 2, 3);
add_filter('render_block_woocommerce/add-to-cart-with-options', 'backflow_shipping_info_after_add_to_cart', 5);
add_filter('render_block_woocommerce/add-to-cart-with-options', 'backflow_docs_after_add_to_cart', 10, 3);

/**
 * Mark the viewed product's price block when WooCommerce won't update it, so
 * the script can show the chosen variation's price there.
 *
 * @param string   $block_content Block HTML.
 * @param array    $parsed_block  Unused.
 * @param WP_Block $instance      Block instance.
 * @return string
 */
function backflow_options_price_block($block_content, $parsed_block, $instance)
{
	if (!is_user_logged_in() || isset($instance->context['query']['isProductCollectionBlock'])) {
		return $block_content;
	}
	$product = backflow_viewed_variable_product($instance->context['postId'] ?? 0);
	if (!$product || backflow_price_block_updates($product)) {
		return $block_content;
	}
	$html = new WP_HTML_Tag_Processor($block_content);
	if ($html->next_tag(array('class_name' => 'wc-block-components-product-price'))) {
		$html->set_attribute('data-backflow-price', true);
	}
	return $html->get_updated_html();
}

add_filter('render_block_woocommerce/product-price', 'backflow_options_price_block', 10, 3);

/**
 * A "Clear selection" button after the options, shown once one is chosen.
 * js/add-to-cart-options.js clears them.
 *
 * @param string $block_content Block HTML.
 * @return string
 */
function backflow_options_clear_button($block_content)
{
	return $block_content . '<button type="button" class="backflow-clear-variations">' . esc_html__('Clear selection', 'backflow') . '</button>';
}

add_filter('render_block_woocommerce/add-to-cart-with-options-variation-selector', 'backflow_options_clear_button');

/**
 * POA variations have no price to show: the block would otherwise print it.
 *
 * @param string     $html    Price HTML.
 * @param WC_Product $product Product or variation.
 * @return string
 */
function backflow_poa_hide_price($html, $product)
{
	return !is_admin() && backflow_is_poa($product) ? '' : $html;
}

add_filter('woocommerce_get_price_html', 'backflow_poa_hide_price', 20, 2);

/**
 * The block hides the options and says "Out of stock" when no variation can be
 * bought, so a product whose variations are all POA would lose its options.
 * While its own page is displayed, count its POA variations as purchasable;
 * the script hides their Add to cart.
 *
 * Nothing can be bought this way: see backflow_guest_show_options().
 *
 * @return void
 */
function backflow_poa_show_options()
{
	if (is_user_logged_in() && is_product()) {
		add_filter('woocommerce_variation_is_purchasable', 'backflow_poa_viewed_purchasable', 100, 2);
	}
}

// Before WooCommerce loads the page's product data (template_redirect at 10).
add_action('template_redirect', 'backflow_poa_show_options', 5);

/**
 * Count the viewed product's POA variations as purchasable.
 *
 * @param bool                 $purchasable Whether it can be bought.
 * @param WC_Product_Variation $variation   Variation.
 * @return bool
 */
function backflow_poa_viewed_purchasable($purchasable, $variation)
{
	return $purchasable || (backflow_is_poa($variation) && $variation->get_parent_id() === get_queried_object_id());
}

/**
 * Hide the quantity and Add to cart (or login button) while a POA variation is chosen.
 *
 * @return void
 */
function backflow_options_style()
{
	if (!is_product()) {
		return;
	}
	wp_add_inline_style(
		'backflow-style',
		'.backflow-options.is-poa .wc-block-components-product-button,'
			. '.backflow-options.is-poa .backflow-login,'
			. '.backflow-options.is-poa .wc-block-add-to-cart-with-options__quantity-selector,'
			. '.backflow-options__poa[hidden],'
			. '.backflow-options.is-poa + .backflow-enquire{display:none!important}'
			. '.backflow-clear-variations{display:none;background:none;border:0;padding:0;text-decoration:underline;cursor:pointer}'
			. '.wp-block-add-to-cart-with-options:has([role="radio"][aria-checked="true"]) .backflow-clear-variations{display:inline-block}'
	);
}

add_action('wp_enqueue_scripts', 'backflow_options_style', 20);
