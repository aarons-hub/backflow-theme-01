<?php

/**
 * Price on application only (POA) for variations.
 *
 * A "Price on application only" checkbox on each variation, saved as its own meta
 * so the MYOB sync, which only writes prices, never clears it. The variation
 * keeps its real price behind the scenes, ready to sell if POA is turned off.
 *
 * When a POA variation is chosen, logged-in shoppers see "Price on application only"
 * in place of the price and an Enquire about this button in place of the quantity and
 * Add to cart.
 * POA variations can't be bought and are left out of "From $X" price ranges.
 * Logged-out visitors are unchanged: they get the "Login for pricing" button.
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

/**
 * Where Enquire about this goes: an email to the site's admin address, with the
 * variation's name and SKU as the subject, e.g.
 * "Enquiry: Ames 2000SS - 65mm, Table E (DCVAmes2000SS-065-TE)".
 *
 * Change the address or the link with the backflow_poa_enquiry_url filter.
 *
 * @param WC_Product_Variation $variation Variation.
 * @return string
 */
function backflow_poa_enquiry_url($variation)
{
	$subject = sprintf(
		/* translators: %s: product name, with its SKU in brackets when it has one */
		__('Enquiry: %s', 'backflow'),
		$variation->get_sku() ? $variation->get_name() . ' (' . $variation->get_sku() . ')' : $variation->get_name()
	);
	$url = 'mailto:' . get_option('admin_email') . '?subject=' . rawurlencode($subject);

	return apply_filters('backflow_poa_enquiry_url', $url, $variation, $subject);
}

/**
 * For logged-in shoppers, a POA variation shows "Price on application only" and an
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
	if (!is_user_logged_in() || !backflow_is_poa($variation)) {
		return $data;
	}
	$data['price_html'] = sprintf(
		'<span class="price backflow-poa">%s</span><div class="wp-block-button backflow-poa__enquire"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>',
		esc_html__('Price on application only', 'backflow'),
		esc_url(backflow_poa_enquiry_url($variation), array('mailto', 'http', 'https')),
		esc_html__('Enquire about this', 'backflow')
	);
	return $data;
}

add_filter('woocommerce_available_variation', 'backflow_poa_variation_data', 10, 3);

/**
 * Hide the quantity and Add to cart while a POA variation is chosen.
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
		'.single_variation_wrap:has(.backflow-poa) .woocommerce-variation-add-to-cart{display:none}'
			. '.backflow-poa__enquire{margin-top:1rem}'
	);
}

add_action('wp_enqueue_scripts', 'backflow_poa_style', 20);
