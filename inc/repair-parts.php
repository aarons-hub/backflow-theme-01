<?php

/**
 * Repair parts row on product pages.
 *
 * 1. Parts groups (Products > Parts groups): tick the groups each part is in.
 * 2. Choose a group on a product (Linked Products tab), or on a variation when
 *    a size has its own.
 * 3. The product page shows the group's parts in a row above Related products,
 *    and changes them with the chosen size.
 *
 * A part that is a variable product shows as one card per variation. Parts are
 * in the products' own order (the Order field), then by name.
 *
 * To place the row somewhere else, use [backflow_repair_parts].
 *
 * Loaded from functions.php after woocommerce.php and poa.php, only when
 * WooCommerce is active.
 *
 * @package Backflow
 */

const BACKFLOW_PARTS_GROUP_TAX = 'backflow_parts_group';
const BACKFLOW_PARTS_GROUP_KEY = '_backflow_parts_group';

/** The most products taken from one group. */
const BACKFLOW_PARTS_LIMIT = 40;

/**
 * Register parts groups. They work like categories in the admin and can be
 * used in the Product Filters block, but have no pages of their own and
 * don't appear in menus.
 *
 * WooCommerce's taxonomy filter only offers public taxonomies, so this one is
 * public; publicly_queryable, rewrite and query_var keep it off the front
 * end apart from the filter.
 *
 * @return void
 */
function backflow_register_parts_groups()
{
	register_taxonomy(BACKFLOW_PARTS_GROUP_TAX, 'product', array(
		'labels'             => array(
			'name'              => __('Parts groups', 'backflow'),
			'singular_name'     => __('Parts group', 'backflow'),
			'menu_name'         => __('Parts groups', 'backflow'),
			'all_items'         => __('All parts groups', 'backflow'),
			'edit_item'         => __('Edit parts group', 'backflow'),
			'update_item'       => __('Update parts group', 'backflow'),
			'add_new_item'      => __('Add new parts group', 'backflow'),
			'new_item_name'     => __('New parts group name', 'backflow'),
			'parent_item'       => __('Parent parts group', 'backflow'),
			'parent_item_colon' => __('Parent parts group:', 'backflow'),
			'search_items'      => __('Search parts groups', 'backflow'),
			'not_found'         => __('No parts groups found', 'backflow'),
		),
		'public'             => true,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_nav_menus'  => false,
		'show_tagcloud'      => false,
		'show_admin_column'  => true,
		'show_in_rest'       => true,
		'hierarchical'       => true,
		'rewrite'            => false,
		'query_var'          => false,
		'capabilities'       => array(
			'manage_terms' => 'manage_product_terms',
			'edit_terms'   => 'edit_product_terms',
			'delete_terms' => 'delete_product_terms',
			'assign_terms' => 'assign_product_terms',
		),
	));
}

add_action('init', 'backflow_register_parts_groups', 20);

/*
 * Admin: choosing a group.
 */

/**
 * Groups for a drop-down: term ID => name, with parents ("Ames > 4000SS").
 *
 * @return array
 */
function backflow_parts_group_options()
{
	static $options = null;
	if (null !== $options) {
		return $options;
	}

	$options = array();
	$terms   = get_terms(array('taxonomy' => BACKFLOW_PARTS_GROUP_TAX, 'hide_empty' => false));
	if (is_wp_error($terms)) {
		return $options;
	}

	foreach ($terms as $term) {
		$names = array($term->name);
		foreach (get_ancestors($term->term_id, BACKFLOW_PARTS_GROUP_TAX, 'taxonomy') as $parent_id) {
			array_unshift($names, get_term($parent_id)->name);
		}
		$options[$term->term_id] = html_entity_decode(implode(' > ', $names), ENT_QUOTES);
	}
	natcasesort($options);
	return $options;
}

/**
 * The product's field, in the Linked Products tab.
 *
 * @return void
 */
function backflow_parts_group_product_field()
{
	global $product_object;
	echo '<div class="options_group">';
	woocommerce_wp_select(array(
		'id'          => 'backflow_parts_group',
		'label'       => __('Repair parts group', 'backflow'),
		'value'       => $product_object->get_meta(BACKFLOW_PARTS_GROUP_KEY),
		'options'     => array('' => __('No repair parts', 'backflow')) + backflow_parts_group_options(),
		'desc_tip'    => true,
		'description' => __('The parts shown at the bottom of this product\'s page. On a variable product, a variation can have its own group instead.', 'backflow'),
	));
	echo '</div>';
}

add_action('woocommerce_product_options_related', 'backflow_parts_group_product_field');

/**
 * The same field on a variation.
 *
 * @param int     $loop           Variation index.
 * @param array   $variation_data Unused.
 * @param WP_Post $variation      Variation post.
 * @return void
 */
function backflow_parts_group_variation_field($loop, $variation_data, $variation)
{
	$product = wc_get_product($variation->ID);
	if (!$product) {
		return;
	}
	woocommerce_wp_select(array(
		'id'            => 'backflow_variation_parts_group_' . $loop,
		'name'          => 'backflow_variation_parts_group[' . $loop . ']',
		'label'         => __('Repair parts group for this size', 'backflow'),
		'value'         => $product->get_meta(BACKFLOW_PARTS_GROUP_KEY),
		'options'       => array(
			''     => __('Same as product', 'backflow'),
			'none' => __('No repair parts', 'backflow'),
		) + backflow_parts_group_options(),
		'wrapper_class' => 'form-row form-row-full',
	));
}

// Before the documents fields (10).
add_action('woocommerce_product_after_variable_attributes', 'backflow_parts_group_variation_field', 9, 3);

/**
 * Save a chosen group.
 *
 * @param WC_Product $product Product or variation.
 * @param mixed      $value   Posted value: '', 'none' or a term ID.
 * @return void
 */
function backflow_save_parts_group($product, $value)
{
	$value = 'none' === $value ? 'none' : absint($value);
	if ($value) {
		$product->update_meta_data(BACKFLOW_PARTS_GROUP_KEY, $value);
	} else {
		$product->delete_meta_data(BACKFLOW_PARTS_GROUP_KEY);
	}
}

/**
 * Save the product's group. WooCommerce has already checked the nonce.
 *
 * @param WC_Product $product Product.
 * @return void
 */
function backflow_save_product_parts_group($product)
{
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if (isset($_POST['backflow_parts_group'])) {
		backflow_save_parts_group($product, sanitize_text_field(wp_unslash($_POST['backflow_parts_group'])));
	}
	// phpcs:enable
}

add_action('woocommerce_admin_process_product_object', 'backflow_save_product_parts_group');

/**
 * Save a variation's group. WooCommerce has already checked the nonce.
 *
 * @param WC_Product_Variation $variation Variation.
 * @param int                  $loop      Variation index.
 * @return void
 */
function backflow_save_variation_parts_group($variation, $loop)
{
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if (isset($_POST['backflow_variation_parts_group'][$loop])) {
		backflow_save_parts_group($variation, sanitize_text_field(wp_unslash($_POST['backflow_variation_parts_group'][$loop])));
	}
	// phpcs:enable
}

add_action('woocommerce_admin_process_variation_object', 'backflow_save_variation_parts_group', 10, 2);

/**
 * Give the Parts groups column in the products list a width, like
 * WooCommerce's own Tags column, so its heading doesn't break mid-word.
 *
 * @return void
 */
function backflow_parts_group_column_style()
{
	$screen = get_current_screen();
	if (!$screen || 'edit-product' !== $screen->id) {
		return;
	}
	wp_add_inline_style('common', '.wp-list-table .column-taxonomy-' . BACKFLOW_PARTS_GROUP_TAX . ' { width: 11%; }');
}

add_action('admin_enqueue_scripts', 'backflow_parts_group_column_style');

/*
 * Front end.
 */

/**
 * The group a product or variation uses. A variation without its own uses its
 * product's.
 *
 * @param WC_Product $product Product or variation.
 * @return int Term ID, or 0 for none.
 */
function backflow_get_parts_group($product)
{
	$group = $product->get_meta(BACKFLOW_PARTS_GROUP_KEY);
	if ('' === $group && $product->get_parent_id()) {
		$parent = wc_get_product($product->get_parent_id());
		$group  = $parent ? $parent->get_meta(BACKFLOW_PARTS_GROUP_KEY) : '';
	}
	// A deleted group counts as none.
	$group = absint($group);
	return $group && get_term($group, BACKFLOW_PARTS_GROUP_TAX) instanceof WP_Term ? $group : 0;
}

/**
 * The parts in a group: products, with variable products replaced by their
 * variations.
 *
 * @param int $group      Term ID.
 * @param int $exclude_id Product to leave out (the one being viewed).
 * @return WC_Product[]
 */
function backflow_get_group_parts($group, $exclude_id = 0)
{
	$ids = get_posts(array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => BACKFLOW_PARTS_LIMIT,
		'fields'         => 'ids',
		'orderby'        => array('menu_order' => 'ASC', 'title' => 'ASC'),
		'tax_query'      => array(
			array('taxonomy' => BACKFLOW_PARTS_GROUP_TAX, 'terms' => $group),
		),
	));

	$parts = array();
	foreach ($ids as $id) {
		$part = (int) $id === (int) $exclude_id ? null : wc_get_product($id);
		if (!$part) {
			continue;
		}
		if (!$part->is_type('variable')) {
			$parts[] = $part;
			continue;
		}
		foreach ($part->get_children() as $child_id) {
			$child = wc_get_product($child_id);
			if ($child && $child->variation_is_visible()) {
				$parts[] = $child;
			}
		}
	}
	return $parts;
}

/**
 * A part's name. Variations of a product with a "Part" attribute are named by
 * it ("15mm 2000B Minor Rubber Kit"); others by product and options
 * ("Barrel Unions – 25mm").
 *
 * @param WC_Product $part Product or variation.
 * @return string
 */
function backflow_part_name($part)
{
	if (!$part->is_type('variation')) {
		return $part->get_name();
	}
	$name = $part->get_attribute('part');
	return '' !== $name ? $name : backflow_enquiry_item_label($part);
}

/**
 * A part's button: login for guests, Enquire for POA, otherwise Add to cart,
 * or a link to the part when it can't be added from here.
 *
 * @param WC_Product $part Product or variation.
 * @param string     $name Its name.
 * @return string
 */
function backflow_part_button($part, $name)
{
	$url   = $part->get_permalink();
	$text  = __('View part', 'backflow');
	$class = '';
	$data  = '';

	if (!is_user_logged_in()) {
		$url  = backflow_login_url();
		$text = __('Login for pricing', 'backflow');
	} elseif (backflow_is_poa($part)) {
		$url  = backflow_poa_enquiry_url($part);
		$text = __('Enquire about this', 'backflow');
	} elseif (
		$part->is_type(array('simple', 'variation'))
		&& $part->is_purchasable()
		&& $part->is_in_stock()
		// A variation with an "Any…" option needs choosing on its own page.
		&& (!$part->is_type('variation') || !in_array('', $part->get_variation_attributes(), true))
	) {
		// WooCommerce's add-to-cart script adds it without leaving the page.
		$url   = $part->add_to_cart_url();
		$text  = __('Add to cart', 'backflow');
		$class = ' add_to_cart_button ajax_add_to_cart';
		$data  = sprintf(
			' data-product_id="%d" data-product_sku="%s" data-quantity="1" rel="nofollow"',
			$part->get_id(),
			esc_attr($part->get_sku())
		);
	}

	return sprintf(
		'<div class="wp-block-button backflow-part__button"><a class="wp-block-button__link wp-element-button%s" href="%s"%s aria-label="%s">%s</a></div>',
		$class,
		esc_url($url),
		$data,
		esc_attr($text . ': ' . $name),
		esc_html($text)
	);
}

/**
 * One part's card.
 *
 * @param WC_Product $part Product or variation.
 * @return string
 */
function backflow_part_card($part)
{
	$name  = backflow_part_name($part);
	$sku   = $part->get_sku();
	$price = backflow_is_poa($part) ? esc_html__('Price on application', 'backflow') : $part->get_price_html();

	return '<li class="backflow-part">'
		. sprintf(
			'<a class="backflow-part__link" href="%s">%s<span class="backflow-part__name">%s</span></a>',
			esc_url($part->get_permalink()),
			$part->get_image('woocommerce_thumbnail', array('class' => 'backflow-part__image', 'loading' => 'lazy', 'alt' => '')),
			esc_html($name)
		)
		. ('' !== $sku ? '<span class="backflow-part__sku">' . esc_html($sku) . '</span>' : '')
		// Guests see no prices (nor that a part is POA): their button says to log in.
		. (is_user_logged_in() && '' !== $price ? '<span class="backflow-part__price">' . $price . '</span>' : '')
		. backflow_part_button($part, $name)
		. '</li>';
}

/**
 * The repair parts row for a product page.
 *
 * Every group the product or its variations use is printed once, in a
 * template. js/repair-parts.js shows the one for the chosen size.
 *
 * @param WC_Product $product Product being viewed.
 * @return string Empty when there are no parts.
 */
function backflow_repair_parts_row($product)
{
	$default = backflow_get_parts_group($product);
	$groups  = array($default);
	$sizes   = array();

	if ($product->is_type('variable')) {
		foreach ($product->get_children() as $child_id) {
			$child = wc_get_product($child_id);
			if (!$child) {
				continue;
			}
			$group            = backflow_get_parts_group($child);
			$groups[]         = $group;
			$sizes[$child_id] = array('group' => $group, 'sku' => $child->get_sku());
		}
	}

	$templates = '';
	foreach (array_unique(array_filter($groups)) as $group) {
		$cards = implode('', array_map('backflow_part_card', backflow_get_group_parts($group, $product->get_id())));
		if ('' !== $cards) {
			$templates .= sprintf('<template data-group="%d">%s</template>', $group, $cards);
		}
	}
	if ('' === $templates) {
		return '';
	}

	$data = array(
		'group'   => $default,
		'sku'     => $product->get_sku(),
		'sizes'   => (object) $sizes,
		'heading' => __('Repair parts', 'backflow'),
		/* translators: %s: product SKU. */
		'forSku'  => __('Repair parts for %s', 'backflow'),
	);

	return sprintf(
		'<section class="backflow-parts alignwide" data-backflow-parts hidden>'
			. '<h2 class="wp-block-heading backflow-parts__heading">%1$s</h2>'
			. '<p class="backflow-parts__hint" hidden>%2$s</p>'
			. '<div class="backflow-parts__row">'
			. '<button type="button" class="backflow-parts__arrow is-previous" aria-label="%3$s" hidden>&#8249;</button>'
			. '<ul class="backflow-parts__list" role="list"></ul>'
			. '<button type="button" class="backflow-parts__arrow is-next" aria-label="%4$s" hidden>&#8250;</button>'
			. '</div>%5$s'
			. '<script type="application/json" class="backflow-parts__data">%6$s</script>'
			. '</section>',
		esc_html__('Repair parts', 'backflow'),
		esc_html__('Choose an option above to see its repair parts.', 'backflow'),
		esc_attr__('Previous parts', 'backflow'),
		esc_attr__('Next parts', 'backflow'),
		$templates,
		wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP)
	);
}

/**
 * The row for the product page being viewed, once per page.
 *
 * @return string
 */
function backflow_viewed_repair_parts()
{
	static $shown = false;
	if ($shown || !is_product()) {
		return '';
	}
	$product = wc_get_product(get_queried_object_id());
	$row     = $product ? backflow_repair_parts_row($product) : '';
	$shown   = '' !== $row;
	return $row;
}

add_shortcode('backflow_repair_parts', 'backflow_viewed_repair_parts');

/**
 * Put the row above Related products.
 *
 * @param string $block_content Block HTML.
 * @param array  $parsed_block  Block data.
 * @return string
 */
function backflow_repair_parts_before_related($block_content, $parsed_block)
{
	$collection = $parsed_block['attrs']['collection'] ?? '';
	if ('woocommerce/product-collection/related' !== $collection) {
		return $block_content;
	}
	return backflow_viewed_repair_parts() . $block_content;
}

add_filter('render_block_woocommerce/product-collection', 'backflow_repair_parts_before_related', 10, 2);

/**
 * Styles and scripts on product pages.
 *
 * @return void
 */
function backflow_repair_parts_assets()
{
	if (!is_product()) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style('backflow-repair-parts', $uri . '/css/repair-parts.css', array(), filemtime($dir . '/css/repair-parts.css'));
	wp_enqueue_script('backflow-repair-parts', $uri . '/js/repair-parts.js', array(), filemtime($dir . '/js/repair-parts.js'), true);
	if (is_user_logged_in()) {
		wp_enqueue_script('wc-add-to-cart');
	}
}

add_action('wp_enqueue_scripts', 'backflow_repair_parts_assets', 20);
