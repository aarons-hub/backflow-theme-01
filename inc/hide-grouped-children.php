<?php

/**
 * Hide grouped-product children from shop and category listings.
 * They stay visible (so they're linked in the grouped table) and
 * still appear in site search.
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

// Build (and cache) a list of every product that belongs to a grouped product.
function bc_get_grouped_child_ids() {
	$ids = get_transient( 'bc_grouped_child_ids' );
	if ( false !== $ids ) {
		return $ids;
	}

	$ids     = [];
	$parents = wc_get_products( [
		'type'   => 'grouped',
		'status' => 'publish',
		'limit'  => -1,
	] );

	foreach ( $parents as $parent ) {
		$ids = array_merge( $ids, $parent->get_children() );
	}

	$ids = array_values( array_unique( array_map( 'absint', $ids ) ) );
	set_transient( 'bc_grouped_child_ids', $ids, DAY_IN_SECONDS );

	return $ids;
}

// Exclude those products from the shop, category, tag and brand archives.
add_action( 'woocommerce_product_query', function ( $query ) {
	if ( is_admin() || is_search() ) {
		return;
	}

	$child_ids = bc_get_grouped_child_ids();
	if ( empty( $child_ids ) ) {
		return;
	}

	$exclude = array_merge( (array) $query->get( 'post__not_in' ), $child_ids );
	$query->set( 'post__not_in', $exclude );
} );

// Refresh the cached list whenever a product is saved, trashed or deleted.
function bc_clear_grouped_child_cache( $post_id ) {
	if ( 'product' === get_post_type( $post_id ) ) {
		delete_transient( 'bc_grouped_child_ids' );
	}
}
add_action( 'save_post', 'bc_clear_grouped_child_cache' );
add_action( 'trashed_post', 'bc_clear_grouped_child_cache' );
add_action( 'before_delete_post', 'bc_clear_grouped_child_cache' );
