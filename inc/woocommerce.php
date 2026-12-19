<?php

/**
 * WooCommerce customisations: trade role and pricing, login for pricing.
 *
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Create the 'trade' role, with the same capabilities as a customer.
 *
 * Runs when the theme is activated; roles are stored in the database.
 *
 * @return void
 */
function backflow_add_trade_role()
{
	if (get_role('trade')) {
		return;
	}
	$customer = get_role('customer');
	add_role('trade', 'Trade', $customer ? $customer->capabilities : array('read' => true));
}

add_action('after_switch_theme', 'backflow_add_trade_role');

/**
 * Whether the current visitor gets the trade discount: users with the
 * 'trade', 'customer' or 'administrator' role.
 *
 * Skipped in the dashboard (but not in AJAX) so staff don't get discounted
 * prices when creating or editing orders.
 *
 * @return bool
 */
function backflow_is_trade_user()
{
	if (!is_user_logged_in() || (is_admin() && !wp_doing_ajax())) {
		return false;
	}
	$roles = (array) wp_get_current_user()->roles;
	return (bool) array_intersect(array('trade', 'customer', 'administrator'), $roles);
}

/**
 * 5% off for trade users (see backflow_is_trade_user()).
 *
 * @param string|float $price Product price.
 * @return string|float
 */
function backflow_trade_price($price)
{
	if ('' === $price || !backflow_is_trade_user()) {
		return $price;
	}
	return round((float) $price * 0.95, 2);
}

add_filter('woocommerce_product_get_price', 'backflow_trade_price', 99);
add_filter('woocommerce_product_variation_get_price', 'backflow_trade_price', 99);

// Variable product price ranges come from a cache, so discount those too.
add_filter('woocommerce_variation_prices_price', 'backflow_trade_price', 99);
add_filter('woocommerce_variation_prices_sale_price', 'backflow_trade_price', 99);

/**
 * Keep separate cached variation prices for trade and non-trade users.
 *
 * @param array $hash Data used to build the cache key.
 * @return array
 */
function backflow_trade_price_hash($hash)
{
	$hash[] = backflow_is_trade_user() ? 'trade' : 'retail';
	return $hash;
}

add_filter('woocommerce_get_variation_prices_hash', 'backflow_trade_price_hash', 99);

/**
 * Show "-5.00%" above the line price in the classic cart and mini-cart.
 *
 * @param string $html Line price HTML.
 * @return string
 */
function backflow_trade_cart_label($html)
{
	if (!backflow_is_trade_user()) {
		return $html;
	}
	return '<small class="trade-discount">-5.00%</small><br>' . $html;
}

add_filter('woocommerce_cart_item_price', 'backflow_trade_cart_label', 10);

/*
 * Login for pricing: visitors who aren't logged in see no prices and
 * can't buy; product buttons become "Login for pricing" instead.
 */

/**
 * URL of the login page (WooCommerce My Account).
 *
 * @return string
 */
function backflow_login_url()
{
	return wc_get_page_permalink('myaccount');
}

/**
 * Hide prices from logged-out visitors.
 *
 * @param string $html Price HTML.
 * @return string
 */
function backflow_hide_price($html)
{
	return is_user_logged_in() ? $html : '';
}

add_filter('woocommerce_get_price_html', 'backflow_hide_price', 99);

/**
 * Logged-out visitors can't add anything to the cart.
 *
 * @param bool $purchasable Whether the product can be bought.
 * @return bool
 */
function backflow_guest_purchasable($purchasable)
{
	return is_user_logged_in() ? $purchasable : false;
}

add_filter('woocommerce_is_purchasable', 'backflow_guest_purchasable', 99);
add_filter('woocommerce_variation_is_purchasable', 'backflow_guest_purchasable', 99);

/**
 * Let logged-out visitors see the options of the product they're viewing.
 *
 * The "Add to Cart + Options (Beta)" block hides the options and says "Out of
 * stock" when nothing can be bought, so while the product page is being
 * displayed, the viewed product counts as purchasable.
 *
 * Nothing can be bought this way: add-to-cart requests are handled before this
 * runs (wp_loaded, and template_redirect at 0 for wc-ajax) or don't run it at
 * all (Store API), so they still use backflow_guest_purchasable().
 *
 * @return void
 */
function backflow_guest_show_options()
{
	if (is_user_logged_in() || !is_product()) {
		return;
	}
	add_filter('woocommerce_is_purchasable', 'backflow_guest_viewed_purchasable', 100, 2);
	add_filter('woocommerce_variation_is_purchasable', 'backflow_guest_viewed_purchasable', 100, 2);
}

// Before WooCommerce loads the page's product data (template_redirect at 10).
add_action('template_redirect', 'backflow_guest_show_options', 5);

/**
 * Count the viewed product and its variations as purchasable. Other products
 * on the page (up-sells, related) are unchanged.
 *
 * @param bool       $purchasable Whether the product can be bought.
 * @param WC_Product $product     Product or variation.
 * @return bool
 */
function backflow_guest_viewed_purchasable($purchasable, $product)
{
	$viewed = get_queried_object_id();
	return $product->get_id() === $viewed || $product->get_parent_id() === $viewed ? true : $purchasable;
}

/**
 * Product list buttons say "Login for pricing" for logged-out visitors.
 *
 * @param string $text Button text.
 * @return string
 */
function backflow_guest_button_text($text)
{
	return is_user_logged_in() ? $text : __('Login for pricing', 'backflow');
}

add_filter('woocommerce_product_add_to_cart_text', 'backflow_guest_button_text', 99);

/**
 * Product list buttons link to the login page for logged-out visitors.
 *
 * @param string $url Button URL.
 * @return string
 */
function backflow_guest_button_url($url)
{
	return is_user_logged_in() ? $url : backflow_login_url();
}

add_filter('woocommerce_product_add_to_cart_url', 'backflow_guest_button_url', 99);

/**
 * The "Login for pricing" button.
 *
 * @return string
 */
function backflow_login_button()
{
	return sprintf(
		'<div class="wp-block-button backflow-login"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>',
		esc_url(backflow_login_url()),
		esc_html__('Login for pricing', 'backflow')
	);
}

/**
 * On the product page, swap the add-to-cart form for a login button.
 *
 * Variable products keep their form so a size can still be chosen (and its
 * documents shown); see backflow_guest_variation_button().
 *
 * Covers both the "Add to Cart with Options" block and the newer "Add to Cart
 * + Options (Beta)" block; for the latter's button on variable products, see
 * backflow_guest_options_button().
 *
 * @param string $content Block HTML.
 * @param array  $block   Block data.
 * @return string
 */
function backflow_guest_add_to_cart_form($content, $block)
{
	$forms = array('woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options');
	if (is_user_logged_in() || !in_array($block['blockName'], $forms, true)) {
		return $content;
	}
	$product = wc_get_product(get_the_ID());
	if ($product && $product->is_type('variable')) {
		return $content;
	}
	return backflow_login_button();
}

add_filter('render_block', 'backflow_guest_add_to_cart_form', 10, 2);

/**
 * "Add to Cart + Options (Beta)" block: logged-out visitors get the login
 * button in place of its Add to cart button.
 *
 * @param string   $content  Block HTML.
 * @param array    $block    Unused.
 * @param WP_Block $instance Block instance.
 * @return string
 */
function backflow_guest_options_button($content, $block, $instance)
{
	if (is_user_logged_in() || '' === trim($content) || empty($instance->context['woocommerce/isDescendantOfAddToCartWithOptions'])) {
		return $content;
	}
	return backflow_login_button();
}

add_filter('render_block_woocommerce/product-button', 'backflow_guest_options_button', 10, 3);

/**
 * "Add to Cart + Options (Beta)" block: no quantity for logged-out visitors.
 *
 * @param string $content Block HTML.
 * @return string
 */
function backflow_guest_options_quantity($content)
{
	return is_user_logged_in() ? $content : '';
}

add_filter('render_block_woocommerce/add-to-cart-with-options-quantity-selector', 'backflow_guest_options_quantity');

/**
 * Variable products: logged-out visitors get the login button in place of
 * the quantity and Add to cart button.
 *
 * @return void
 */
function backflow_guest_variation_button()
{
	if (is_user_logged_in()) {
		return;
	}
	remove_action('woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20);
	add_action('woocommerce_single_variation', 'backflow_echo_login_button', 20);
}

add_action('wp', 'backflow_guest_variation_button');

/**
 * Echo the login button (for use as an action).
 *
 * Only inside the classic form: the "Add to Cart + Options (Beta)" block also
 * runs woocommerce_single_variation, and has its own login button.
 *
 * @return void
 */
function backflow_echo_login_button()
{
	if (!doing_action('woocommerce_variable_add_to_cart')) {
		return;
	}
	echo backflow_login_button(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in backflow_login_button().
}

/**
 * Show the account icon in the header, not the logged-in user's avatar.
 *
 * The Customer Account block uses the avatar when there is one and falls
 * back to its icon otherwise, so return no avatar for that block only.
 *
 * @param string|null $avatar Avatar HTML, or null to build it normally.
 * @param mixed       $id_or_email User.
 * @param array       $args   Avatar arguments.
 * @return string|null
 */
function backflow_account_block_avatar($avatar, $id_or_email, $args)
{
	if (isset($args['class']) && false !== strpos(implode(' ', (array) $args['class']), 'wc-block-customer-account__avatar')) {
		return '';
	}
	return $avatar;
}

add_filter('pre_get_avatar', 'backflow_account_block_avatar', 10, 3);

/**
 * Heading above the up-sells on product pages: "Repair parts for {SKU}",
 * or just "Repair parts" when the product has no SKU.
 *
 * WooCommerce escapes the heading when it prints it.
 *
 * @param string $heading Default heading.
 * @return string
 */
function backflow_upsells_heading($heading)
{
	$current = isset($GLOBALS['product']) && $GLOBALS['product'] instanceof WC_Product
		? $GLOBALS['product']
		: wc_get_product(get_the_ID());
	$sku = $current instanceof WC_Product ? $current->get_sku() : '';

	if ('' === $sku) {
		return __('Repair parts', 'backflow');
	}
	/* translators: %s: product SKU */
	return sprintf(__('Repair parts for %s', 'backflow'), $sku);
}

add_filter('woocommerce_product_upsells_products_heading', 'backflow_upsells_heading');

/**
 * Hide a variable product's price range on its own product page, where the
 * chosen variation's price shows above Add to cart. Shop, category and filter
 * cards keep the range, and so do other products' cards on the product page
 * (up-sells, related products).
 *
 * Also applies to the Product Price block, which uses the same price HTML.
 *
 * @param string     $price   Price HTML.
 * @param WC_Product $product Variable product.
 * @return string
 */
function backflow_hide_variable_price_on_product_page($price, $product)
{
	return is_product() && get_queried_object_id() === $product->get_id() ? '' : $price;
}

add_filter('woocommerce_variable_price_html', 'backflow_hide_variable_price_on_product_page', 10, 2);

/*
 * Always show the chosen variation's price above Add to cart. WooCommerce
 * skips it when every variation has the same price, which would leave the
 * product page with no price now that the range is hidden.
 */
add_filter('woocommerce_show_variation_price', '__return_true');

/**
 * Turn off the hover zoom on product images, keeping the pop-up (lightbox)
 * and the gallery slider.
 *
 * The theme doesn't declare WooCommerce support, so WooCommerce adds zoom,
 * lightbox and slider support on template_redirect (priority 10); this runs
 * after it and takes zoom back out, so the zoom script isn't loaded.
 *
 * @return void
 */
function backflow_remove_gallery_zoom()
{
	remove_theme_support('wc-product-gallery-zoom');
}

add_action('template_redirect', 'backflow_remove_gallery_zoom', 20);

/*
 * The Product Image Gallery block turns zoom on while it renders (priority 10),
 * so turn it back off after it.
 */
add_filter('woocommerce_single_product_zoom_enabled', '__return_false', 99);

/**
 * Add an empty left column inside the Product Details block, as its first
 * child: <div class="wp-block-column custom-left"></div>.
 *
 * @param string $block_content Block HTML.
 * @return string
 */
function backflow_product_details_left_column($block_content)
{
	return preg_replace(
		'/^(\s*<div\b[^>]*>)/',
		'$1<div class="wp-block-column custom-left"></div>',
		$block_content,
		1
	);
}

add_filter('render_block_woocommerce/product-details', 'backflow_product_details_left_column');
