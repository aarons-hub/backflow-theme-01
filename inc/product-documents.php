<?php

/**
 * Product documents, parts and repair video, per product and per variation (size).
 *
 * A variation uses its own value when it has one, otherwise the product's.
 * Shown on product pages after the add-to-cart block, or wherever the
 * [backflow_product_documents] shortcode is placed.
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Meta key for the parts list (an array of product IDs).
 */
const BACKFLOW_PARTS_KEY = '_backflow_parts';

/**
 * The link fields: meta key => label and kind (pdf or video).
 *
 * @return array
 */
function backflow_doc_fields()
{
	return array(
		'_backflow_spec_sheet'        => array('label' => __('Spec sheet', 'backflow'), 'kind' => 'pdf'),
		'_backflow_parts_breakdown'   => array('label' => __('Parts breakdown', 'backflow'), 'kind' => 'pdf'),
		'_backflow_repair_procedures' => array('label' => __('Repair procedures', 'backflow'), 'kind' => 'pdf'),
		'_backflow_repair_video'      => array('label' => __('Repair video', 'backflow'), 'kind' => 'video'),
	);
}

/*
 * Admin: fields on the product (Documents tab) and on each variation.
 */

/**
 * Output the fields for a product, or for a variation when $loop is given.
 *
 * @param WC_Product $product Product or variation.
 * @param int|null   $loop    Variation index, or null for the product.
 * @return void
 */
function backflow_doc_admin_fields($product, $loop = null)
{
	$is_variation = null !== $loop;
	$name_suffix  = $is_variation ? '[' . $loop . ']' : '';
	$id_suffix    = $is_variation ? '_' . $loop : '';
	$wrapper      = $is_variation ? 'form-row form-row-full' : '';
	$part_ids     = array_filter((array) $product->get_meta(BACKFLOW_PARTS_KEY));
	?>
	<p class="form-field <?php echo esc_attr($wrapper); ?>">
		<label for="backflow_parts<?php echo esc_attr($id_suffix); ?>">
			<?php echo $is_variation ? esc_html__('Parts for this size', 'backflow') : esc_html__('Parts (all sizes)', 'backflow'); ?>
		</label>
		<select
			class="wc-product-search"
			multiple="multiple"
			style="width: 100%;"
			id="backflow_parts<?php echo esc_attr($id_suffix); ?>"
			name="backflow_parts<?php echo esc_attr($name_suffix); ?>[]"
			data-placeholder="<?php esc_attr_e('Search by part name or number…', 'backflow'); ?>"
			data-action="woocommerce_json_search_products_and_variations"
			data-exclude="<?php echo esc_attr($product->get_id()); ?>">
			<?php
			foreach ($part_ids as $part_id) {
				$part = wc_get_product($part_id);
				if ($part) {
					printf('<option value="%d" selected="selected">%s</option>', (int) $part_id, esc_html(wp_strip_all_tags($part->get_formatted_name())));
				}
			}
			?>
		</select>
	</p>
	<?php
	foreach (backflow_doc_fields() as $key => $field) {
		woocommerce_wp_text_input(array(
			'id'                => $key . $id_suffix,
			'name'              => 'backflow_docs' . $name_suffix . '[' . $key . ']',
			'label'             => $field['label'],
			'value'             => $product->get_meta($key),
			'type'              => 'url',
			'placeholder'       => 'video' === $field['kind'] ? 'https://www.youtube.com/watch?v=…' : 'https://…/file.pdf',
			'wrapper_class'     => $wrapper,
			// PDF fields get a "Choose file" button (js/product-documents-admin.js).
			'custom_attributes' => 'pdf' === $field['kind'] ? array('data-backflow-file' => 'application/pdf') : array(),
		));
	}
}

/**
 * Add a Documents tab to the product data box.
 *
 * @param array $tabs Product data tabs.
 * @return array
 */
function backflow_doc_tab($tabs)
{
	$tabs['backflow_docs'] = array(
		'label'    => __('Documents', 'backflow'),
		'target'   => 'backflow_docs_panel',
		'class'    => array(),
		'priority' => 75,
	);
	return $tabs;
}

add_filter('woocommerce_product_data_tabs', 'backflow_doc_tab');

/**
 * The Documents tab panel.
 *
 * @return void
 */
function backflow_doc_panel()
{
	global $product_object;
	echo '<div id="backflow_docs_panel" class="panel woocommerce_options_panel hidden"><div class="options_group">';
	echo '<p>' . esc_html__('Defaults for all sizes. A size with its own value (under Variations) uses that instead.', 'backflow') . '</p>';
	backflow_doc_admin_fields($product_object);
	echo '</div></div>';
}

add_action('woocommerce_product_data_panels', 'backflow_doc_panel');

/**
 * The same fields inside each variation.
 *
 * @param int     $loop           Variation index.
 * @param array   $variation_data Unused.
 * @param WP_Post $variation      Variation post.
 * @return void
 */
function backflow_doc_variation_fields($loop, $variation_data, $variation)
{
	$product = wc_get_product($variation->ID);
	if ($product) {
		backflow_doc_admin_fields($product, $loop);
	}
}

add_action('woocommerce_product_after_variable_attributes', 'backflow_doc_variation_fields', 10, 3);

/**
 * Save the fields from the posted form. WooCommerce has already checked the nonce.
 *
 * @param WC_Product $product Product or variation.
 * @param int|null   $loop    Variation index, or null for the product.
 * @return void
 */
function backflow_doc_save($product, $loop = null)
{
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$docs  = isset($_POST['backflow_docs']) ? wp_unslash($_POST['backflow_docs']) : array();
	$parts = isset($_POST['backflow_parts']) ? wp_unslash($_POST['backflow_parts']) : array();
	// phpcs:enable

	if (null !== $loop) {
		$docs  = isset($docs[$loop]) ? $docs[$loop] : array();
		$parts = isset($parts[$loop]) ? $parts[$loop] : array();
	}

	foreach (array_keys(backflow_doc_fields()) as $key) {
		$url = is_array($docs) && isset($docs[$key]) ? esc_url_raw(trim($docs[$key])) : '';
		if ('' === $url) {
			$product->delete_meta_data($key);
		} else {
			$product->update_meta_data($key, $url);
		}
	}

	$part_ids = array_values(array_filter(array_map('absint', (array) $parts)));
	if ($part_ids) {
		$product->update_meta_data(BACKFLOW_PARTS_KEY, $part_ids);
	} else {
		$product->delete_meta_data(BACKFLOW_PARTS_KEY);
	}
}

/**
 * Save the product's fields.
 *
 * @param WC_Product $product Product.
 * @return void
 */
function backflow_doc_save_product($product)
{
	backflow_doc_save($product);
}

add_action('woocommerce_admin_process_product_object', 'backflow_doc_save_product');

/**
 * Save a variation's fields.
 *
 * @param WC_Product_Variation $variation Variation.
 * @param int                  $loop      Variation index.
 * @return void
 */
function backflow_doc_save_variation($variation, $loop)
{
	backflow_doc_save($variation, $loop);
}

add_action('woocommerce_admin_process_variation_object', 'backflow_doc_save_variation', 10, 2);

/**
 * Turn on the parts search in variations, which load after the page, and add
 * the Media Library buttons to the PDF fields.
 *
 * @return void
 */
function backflow_doc_admin_script()
{
	$screen = get_current_screen();
	if (!$screen || 'product' !== $screen->id) {
		return;
	}
	wp_add_inline_script(
		'wc-enhanced-select',
		"jQuery(function ($) { $('#woocommerce-product-data').on('woocommerce_variations_loaded woocommerce_variations_added', function () { $(document.body).trigger('wc-enhanced-select-init'); }); });"
	);

	wp_enqueue_media();
	wp_enqueue_script(
		'backflow-product-documents-admin',
		get_stylesheet_directory_uri() . '/js/product-documents-admin.js',
		array('jquery', 'media-editor'),
		filemtime(get_stylesheet_directory() . '/js/product-documents-admin.js'),
		true
	);
	wp_localize_script('backflow-product-documents-admin', 'backflowDocsAdmin', array(
		'button' => __('Choose file', 'backflow'),
		'title'  => __('Choose a PDF', 'backflow'),
		'select' => __('Use this file', 'backflow'),
	));
	wp_add_inline_style(
		'woocommerce_admin_styles',
		'.backflow-file-field{display:flex;gap:8px;align-items:center}'
			. '.backflow-file-field input{flex:1;float:none!important;width:auto!important;margin:0!important}'
	);
}

add_action('admin_enqueue_scripts', 'backflow_doc_admin_script', 20);

/*
 * Front end.
 */

/**
 * A product's links and parts, with a variation falling back to its product.
 *
 * @param WC_Product $product Product or variation.
 * @return array { links: meta key => URL, parts: product IDs }
 */
function backflow_get_docs($product)
{
	$parent = $product->get_parent_id() ? wc_get_product($product->get_parent_id()) : null;

	$links = array();
	foreach (array_keys(backflow_doc_fields()) as $key) {
		$url = $product->get_meta($key);
		if (!$url && $parent) {
			$url = $parent->get_meta($key);
		}
		if ($url) {
			$links[$key] = $url;
		}
	}

	$parts = array_filter((array) $product->get_meta(BACKFLOW_PARTS_KEY));
	if (!$parts && $parent) {
		$parts = array_filter((array) $parent->get_meta(BACKFLOW_PARTS_KEY));
	}

	return array('links' => $links, 'parts' => $parts);
}

/**
 * The YouTube video ID in a URL, or '' if it isn't a YouTube link.
 *
 * @param string $url URL.
 * @return string
 */
function backflow_youtube_id($url)
{
	$pattern = '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~';
	return preg_match($pattern, $url, $match) ? $match[1] : '';
}

/**
 * The links and parts list for a product or variation.
 *
 * @param WC_Product $product Product or variation.
 * @return string
 */
function backflow_docs_html($product)
{
	$docs   = backflow_get_docs($product);
	$fields = backflow_doc_fields();
	$html   = '';

	if ($docs['links']) {
		$html .= '<ul class="backflow-docs__links">';
		foreach ($docs['links'] as $key => $url) {
			$video_id = 'video' === $fields[$key]['kind'] ? backflow_youtube_id($url) : '';
			if ($video_id) {
				// Opens in the video pop-up; the link still works without JavaScript.
				$link = sprintf('<a class="backflow-docs__link is-video" href="%s" data-video-id="%s">', esc_url($url), esc_attr($video_id));
			} else {
				$link = sprintf('<a class="backflow-docs__link is-%s" href="%s" target="_blank" rel="noopener">', esc_attr($fields[$key]['kind']), esc_url($url));
			}
			$html .= '<li>' . $link . esc_html($fields[$key]['label']) . '</a></li>';
		}
		$html .= '</ul>';
	}

	$items = '';
	foreach ($docs['parts'] as $part_id) {
		$part = wc_get_product($part_id);
		if (!$part || 'publish' !== $part->get_status()) {
			continue;
		}
		$sku    = $part->get_sku() ? ' <span class="backflow-docs__sku">' . esc_html($part->get_sku()) . '</span>' : '';
		$items .= sprintf('<li><a href="%s">%s</a>%s</li>', esc_url($part->get_permalink()), esc_html($part->get_name()), $sku);
	}
	if ($items) {
		$html .= '<h3 class="backflow-docs__heading">' . esc_html__('Repair parts', 'backflow') . '</h3>';
		$html .= '<ul class="backflow-docs__parts">' . $items . '</ul>';
	}

	return $html;
}

/**
 * The documents box for a product. On variable products the script swaps in
 * the chosen size's documents.
 *
 * Shown once per product: the box after the add-to-cart block and the
 * shortcode share this, so a template that also has the shortcode doesn't
 * show it twice.
 *
 * @param int $product_id Product ID.
 * @return string
 */
function backflow_docs_box($product_id)
{
	static $shown = array();

	$product = wc_get_product($product_id);
	if (!$product || isset($shown[$product->get_id()])) {
		return '';
	}
	$shown[$product->get_id()] = true;

	return '<div class="backflow-docs" data-backflow-docs>' . backflow_docs_html($product) . '</div>';
}

/**
 * [backflow_product_documents]: the current product's documents, for placing
 * the box somewhere else. Not needed on product pages, which get it after
 * the add-to-cart block.
 *
 * @return string
 */
function backflow_docs_shortcode()
{
	return backflow_docs_box(get_the_ID());
}

add_shortcode('backflow_product_documents', 'backflow_docs_shortcode');

/**
 * Add the documents box after the add-to-cart block on product pages, so it
 * shows whatever the template.
 *
 * @param string   $block_content Block HTML.
 * @param array    $parsed_block  Unused.
 * @param WP_Block $instance      Block instance, for the product ID.
 * @return string
 */
function backflow_docs_after_add_to_cart($block_content, $parsed_block, $instance)
{
	if (!is_product()) {
		return $block_content;
	}
	$product_id = !empty($instance->context['postId']) ? $instance->context['postId'] : get_the_ID();
	return $block_content . backflow_docs_box($product_id);
}

add_filter('render_block_woocommerce/add-to-cart-form', 'backflow_docs_after_add_to_cart', 10, 3);

/**
 * Send each size's documents with its variation data.
 *
 * @param array                $data      Variation data.
 * @param WC_Product           $product   Parent product.
 * @param WC_Product_Variation $variation Variation.
 * @return array
 */
function backflow_docs_variation_data($data, $product, $variation)
{
	$data['backflow_docs_html'] = backflow_docs_html($variation);
	return $data;
}

add_filter('woocommerce_available_variation', 'backflow_docs_variation_data', 10, 3);

/**
 * Styles and script on product pages.
 *
 * @return void
 */
function backflow_doc_assets()
{
	if (!is_product()) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style('backflow-product-documents', $uri . '/css/product-documents.css', array(), filemtime($dir . '/css/product-documents.css'));
	wp_enqueue_script('backflow-product-documents', $uri . '/js/product-documents.js', array('jquery'), filemtime($dir . '/js/product-documents.js'), true);
}

add_action('wp_enqueue_scripts', 'backflow_doc_assets');

/**
 * The video pop-up, once per product page.
 *
 * @return void
 */
function backflow_video_modal()
{
	if (!is_product()) {
		return;
	}
	?>
	<dialog class="backflow-video-modal" aria-label="<?php esc_attr_e('Repair video', 'backflow'); ?>">
		<button type="button" class="backflow-video-modal__close" aria-label="<?php esc_attr_e('Close video', 'backflow'); ?>">&times;</button>
		<div class="backflow-video-modal__frame"></div>
	</dialog>
	<?php
}

add_action('wp_footer', 'backflow_video_modal');
