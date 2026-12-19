<?php

/**
 * Keep prices out of the data sent to logged-out visitors.
 *
 * inc/woocommerce.php hides prices on screen. WooCommerce also puts them in
 * its public product feed (Store API: /wp-json/wc/store/), the product data
 * printed in the page for its blocks, the variation data on the classic
 * add-to-cart form, and the search engine data (schema.org). This removes them
 * from all four.
 *
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Whether a request is for Store API products, as a logged-out visitor.
 *
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function backflow_is_guest_products_request($request)
{
	return !is_user_logged_in()
		&& 1 === preg_match('#^/wc/store(/v\d+)?/products#i', $request->get_route());
}

/**
 * Blank the prices anywhere in Store API product data.
 *
 * @param mixed $data Response data.
 * @return mixed
 */
function backflow_strip_prices($data)
{
	$amounts = array('price', 'regular_price', 'sale_price');

	if (!is_array($data) && !$data instanceof stdClass) {
		return $data;
	}

	$is_object = is_object($data);
	$data      = (array) $data;

	foreach ($data as $key => $value) {
		if (in_array($key, $amounts, true) || 'price_html' === $key) {
			$data[$key] = '';
		} elseif ('price_range' === $key) {
			$data[$key] = null;
		} else {
			$data[$key] = backflow_strip_prices($value);
		}
	}

	return $is_object ? (object) $data : $data;
}

/**
 * Remove prices from Store API product responses.
 *
 * @param WP_REST_Response|WP_Error|mixed $response Response.
 * @param array                           $handler  Unused.
 * @param WP_REST_Request                 $request  Request.
 * @return WP_REST_Response|WP_Error|mixed
 */
function backflow_strip_api_prices($response, $handler, $request)
{
	if ($response instanceof WP_REST_Response && backflow_is_guest_products_request($request)) {
		$response->set_data(backflow_strip_prices($response->get_data()));
	}
	return $response;
}

// The public feed, and the same data printed in pages for WooCommerce's blocks.
add_filter('rest_request_after_callbacks', 'backflow_strip_api_prices', 99, 3);
add_filter('woocommerce_hydration_request_after_callbacks', 'backflow_strip_api_prices', 99, 3);

/**
 * Ignore price filters and price sorting in the public feed, which would
 * otherwise let prices be worked out from which products come back.
 *
 * @param mixed           $response Unchanged.
 * @param array           $handler  Unused.
 * @param WP_REST_Request $request  Request.
 * @return mixed
 */
function backflow_ignore_api_price_filters($response, $handler, $request)
{
	if (backflow_is_guest_products_request($request)) {
		unset($request['min_price'], $request['max_price']);
		if ('price' === $request['orderby']) {
			$request['orderby'] = 'date';
		}
	}
	return $response;
}

add_filter('rest_request_before_callbacks', 'backflow_ignore_api_price_filters', 99, 3);

/**
 * Remove prices from the variation data on the classic add-to-cart form.
 *
 * @param array $data Variation data.
 * @return array
 */
function backflow_strip_variation_prices($data)
{
	if (is_array($data) && !is_user_logged_in()) {
		$data['display_price']         = '';
		$data['display_regular_price'] = '';
	}
	return $data;
}

add_filter('woocommerce_available_variation', 'backflow_strip_variation_prices', 99);

/**
 * Remove the offer (prices) from the search engine data. Without an offer,
 * review or rating the data isn't valid for search engines, so it's left out.
 *
 * @param array $markup Product data.
 * @return array
 */
function backflow_strip_structured_prices($markup)
{
	if (is_user_logged_in()) {
		return $markup;
	}
	unset($markup['offers']);
	return empty($markup['aggregateRating']) && empty($markup['review']) ? array() : $markup;
}

add_filter('woocommerce_structured_data_product', 'backflow_strip_structured_prices', 99);
