<?php

/**
 * Hide grouped-product children from shop and category listings.
 * They stay visible (so they're linked in the grouped table) and
 * still appear in site search.
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

// Build (and cache) a map of every product that belongs to a grouped product:
// child ID => grouped product ID. A child in more than one grouped product
// keeps the first one found.
function bc_get_grouped_child_parents() {
	$map = get_transient( 'bc_grouped_child_parents' );
	if ( false !== $map ) {
		return $map;
	}

	$map     = [];
	$parents = wc_get_products( [
		'type'   => 'grouped',
		'status' => 'publish',
		'limit'  => -1,
	] );

	foreach ( $parents as $parent ) {
		foreach ( array_map( 'absint', $parent->get_children() ) as $child_id ) {
			if ( $child_id && ! isset( $map[ $child_id ] ) ) {
				$map[ $child_id ] = $parent->get_id();
			}
		}
	}

	set_transient( 'bc_grouped_child_parents', $map, DAY_IN_SECONDS );

	return $map;
}

// Every product that belongs to a grouped product.
function bc_get_grouped_child_ids() {
	return array_keys( bc_get_grouped_child_parents() );
}

// The grouped product a product belongs to, or 0 if none.
function bc_get_grouped_parent_id( $child_id ) {
	$map = bc_get_grouped_child_parents();
	return isset( $map[ $child_id ] ) ? $map[ $child_id ] : 0;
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
		delete_transient( 'bc_grouped_child_parents' );
	}
}
add_action( 'save_post', 'bc_clear_grouped_child_cache' );
add_action( 'trashed_post', 'bc_clear_grouped_child_cache' );
add_action( 'before_delete_post', 'bc_clear_grouped_child_cache' );
