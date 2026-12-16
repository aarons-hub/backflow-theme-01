<?php

/**
 * TESTING: on a grouped product's child, add the grouped product to the
 * breadcrumb, before the product's own title.
 *
 * Loaded from functions.php only when WooCommerce is active, after
 * hide-grouped-children.php, whose cached map it uses.
 *
 * @package Backflow
 */

add_filter( 'woocommerce_get_breadcrumb', function ( $crumbs ) {
	if ( ! is_product() ) {
		return $crumbs;
	}
	// The grouped product that lists this product as a child, from the cached
	// map in hide-grouped-children.php.
	$parent_id = bc_get_grouped_parent_id( get_queried_object_id() );
	if ( ! $parent_id ) {
		return $crumbs;
	}

	$current = array_pop( $crumbs ); // the product title
	$crumbs[] = [ get_the_title( $parent_id ), get_permalink( $parent_id ) ];
	$crumbs[] = $current;

	return $crumbs;
} );
