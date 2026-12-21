<?php

/**
 * Price on application only (POA) for variations.
 *
 * A "Price on application only" checkbox on each variation, saved as its own meta
 * so the MYOB sync, which only writes prices, never clears it. The variation
 * keeps its real price behind the scenes, ready to sell if POA is turned off.
 *
 * When a POA variation is chosen, shoppers see "Price on application only" in
 * place of the price and an Enquire about this button in place of the quantity
 * and Add to cart, or of the "Login for pricing" button when logged out.
 * POA variations can't be bought and are left out of "From $X" price ranges.
 *
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Meta key for the POA flag ('yes' when set).
 */
const BACKFLOW_POA_KEY = '_backflow_poa';

/**
 * Whether a variation is Price on application only.
 *
 * @param WC_Product $variation Variation.
 * @return bool
 */
function backflow_is_poa($variation)
{
	return $variation instanceof WC_Product && 'yes' === $variation->get_meta(BACKFLOW_POA_KEY);
}

/*
 * Admin: the checkbox, next to Enabled, Downloadable and Virtual.
 */

/**
 * Output the checkbox for a variation.
 *
 * @param int     $loop           Variation index.
 * @param array   $variation_data Unused.
 * @param WP_Post $variation      Variation post.
 * @return void
 */
function backflow_poa_checkbox($loop, $variation_data, $variation)
{
	$is_poa = backflow_is_poa(wc_get_product($variation->ID));
	?>
	<label class="tips" data-tip="<?php esc_attr_e('Show "Price on application only" and an Enquire about this button instead of the price and Add to cart. The price is kept for when this is turned off.', 'backflow'); ?>">
		<?php esc_html_e('Price on application only', 'backflow'); ?>
		<input type="checkbox" class="checkbox" name="backflow_poa[<?php echo esc_attr($loop); ?>]" value="yes" <?php checked($is_poa); ?> />
	</label>
	<?php
}

add_action('woocommerce_variation_options', 'backflow_poa_checkbox', 10, 3);

/**
 * Save a variation's checkbox. WooCommerce has already checked the nonce.
 *
 * @param WC_Product_Variation $variation Variation.
 * @param int                  $loop      Variation index.
 * @return void
 */
function backflow_poa_save($variation, $loop)
{
	// phpcs:ignore WordPress.Security.NonceVerification.Missing
	if (isset($_POST['backflow_poa'][$loop])) {
		$variation->update_meta_data(BACKFLOW_POA_KEY, 'yes');
	} else {
		$variation->delete_meta_data(BACKFLOW_POA_KEY);
	}
}

add_action('woocommerce_admin_process_variation_object', 'backflow_poa_save', 10, 2);

/*
 * Front end.
 */

/**
 * POA variations can't be added to the cart.
 *
 * @param bool                 $purchasable Whether it can be bought.
 * @param WC_Product_Variation $variation   Variation.
 * @return bool
 */
function backflow_poa_purchasable($purchasable, $variation)
{
	return backflow_is_poa($variation) ? false : $purchasable;
}

add_filter('woocommerce_variation_is_purchasable', 'backflow_poa_purchasable', 10, 2);

/**
 * Keep published POA variations visible when they have no price. WooCommerce
 * hides any variation without one, so its options would disappear.
 *
 * @param bool                 $visible      Whether the variation is visible.
 * @param int                  $variation_id Variation ID.
 * @param int                  $product_id   Parent product ID.
 * @param WC_Product_Variation $variation    Variation.
 * @return bool
 */
function backflow_poa_visible($visible, $variation_id, $product_id, $variation)
{
	if (!$visible && 'publish' === get_post_status($variation_id) && backflow_is_poa($variation)) {
		return true;
	}
	return $visible;
}

add_filter('woocommerce_variation_is_visible', 'backflow_poa_visible', 10, 4);

/**
 * Leave POA variations out of the variable product's price range, so shop and
 * category cards never show their price. An empty price is skipped by
 * WooCommerce when it builds the range.
 *
 * @param string               $price     Variation price.
 * @param WC_Product_Variation $variation Variation.
 * @return string
 */
function backflow_poa_range_price($price, $variation)
{
	return backflow_is_poa($variation) ? '' : $price;
}

add_filter('woocommerce_variation_prices_price', 'backflow_poa_range_price', 10, 2);
add_filter('woocommerce_variation_prices_regular_price', 'backflow_poa_range_price', 10, 2);
add_filter('woocommerce_variation_prices_sale_price', 'backflow_poa_range_price', 10, 2);

/**
 * "POA" for a variable product whose variations are all POA (its price range
 * is then empty).
 *
 * @param string              $html    Price HTML (empty).
 * @param WC_Product_Variable $product Variable product.
 * @return string
 */
function backflow_poa_empty_range($html, $product)
{
	foreach ($product->get_children() as $child_id) {
		if (backflow_is_poa(wc_get_product($child_id))) {
			return esc_html__('POA', 'backflow');
		}
	}
	return $html;
}

add_filter('woocommerce_variable_empty_price_html', 'backflow_poa_empty_range', 10, 2);

/*
 * Enquiry link: Enquire about this goes to the Enquiry page, and pre-fills the
 * Forminator enquiry form with the product and SKU.
 *
 * Requires: in Forminator form 3240, set the "Product" field to pre-populate
 * from the query parameter `enquiry_item`, and (optionally) a SKU field from
 * `enquiry_sku`. Do NOT use `product` as a parameter name: WordPress treats
 * ?product= as a WooCommerce product lookup and the Enquiry page 404s.
 */

/** Enquiry page path and query parameter names: change here if needed. */
const BACKFLOW_ENQUIRY_PAGE_PATH  = 'enquiry';
const BACKFLOW_ENQUIRY_ITEM_PARAM = 'enquiry_item';
const BACKFLOW_ENQUIRY_SKU_PARAM  = 'enquiry_sku';

/**
 * Human-readable item label, e.g. "Ames 2000SS DCV Valve – 65mm, Table E".
 *
 * Uses the parent product name plus the variation's attribute values, not the
 * MYOB-synced description (which can be long or a discontinued notice).
 *
 * @param WC_Product $product Simple product or variation.
 * @return string
 */
function backflow_enquiry_item_label(WC_Product $product): string
{
	if ($product->is_type('variation')) {
		$parent = wc_get_product($product->get_parent_id());
		$name   = $parent ? $parent->get_name() : $product->get_name();

		// "65mm, Table E": values only, no "Size:" labels, no HTML.
		$attributes = wc_get_formatted_variation($product, true, false, false);

		return $attributes ? sprintf('%s – %s', $name, $attributes) : $name;
	}

	return $product->get_name();
}

/**
 * URL to the Enquiry page with the item and SKU pre-filled, e.g.
 * https://backflowcentral.store/enquiry/?enquiry_item=Ames%202000SS%20DCV%20Valve%20%E2%80%93%2065mm%2C%20Table%20E&enquiry_sku=DCVAmes2000SS-065-TE
 *
 * @param WC_Product|int $product Product/variation object or ID.
 * @return string Unescaped URL: run esc_url() when printing.
 */
function backflow_poa_enquiry_url($product): string
{
	if (!$product instanceof WC_Product) {
		$product = wc_get_product($product);
	}

	$page = get_page_by_path(BACKFLOW_ENQUIRY_PAGE_PATH);
	$base = $page ? get_permalink($page) : home_url('/' . BACKFLOW_ENQUIRY_PAGE_PATH . '/');

	if (!$product) {
		return $base;
	}

	$args = array(
		BACKFLOW_ENQUIRY_ITEM_PARAM => backflow_enquiry_item_label($product),
	);

	$sku = $product->get_sku();
	if ($sku) {
		$args[BACKFLOW_ENQUIRY_SKU_PARAM] = $sku;
	}

	// add_query_arg() doesn't encode values; rawurlencode gives %20 for
	// spaces, which Forminator reads cleanly.
	return add_query_arg(array_map('rawurlencode', $args), $base);
}

/**
 * A POA variation shows "Price on application only" and an
 * Enquire about this button in place of its price. The quantity and Add to cart are hidden by
 * the style in backflow_poa_style().
 *
 * @param array                $data      Variation data.
 * @param WC_Product           $product   Parent product.
 * @param WC_Product_Variation $variation Variation.
 * @return array
 */
function backflow_poa_variation_data($data, $product, $variation)
{
	if (!backflow_is_poa($variation)) {
		return $data;
	}
	$data['price_html'] = sprintf(
		'<span class="price backflow-poa">%s</span><div class="wp-block-button backflow-poa__enquire"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>',
		esc_html__('Price on application only', 'backflow'),
		esc_url(backflow_poa_enquiry_url($variation)),
		esc_html__('Enquire about this', 'backflow')
	);
	return $data;
}

add_filter('woocommerce_available_variation', 'backflow_poa_variation_data', 10, 3);

/**
 * Hide the quantity and Add to cart (or login button) while a POA variation is chosen.
 *
 * @return void
 */
function backflow_poa_style()
{
	if (!is_product()) {
		return;
	}
	wp_add_inline_style(
		'backflow-style',
		'.single_variation_wrap:has(.backflow-poa) :is(.woocommerce-variation-add-to-cart,.backflow-login){display:none}'
			. '.backflow-poa__enquire{margin-top:1rem}'
	);
}

add_action('wp_enqueue_scripts', 'backflow_poa_style', 20);
