<?php

/**
 * Products > Categories screen: a narrower add-category form, a wider and
 * tidier category list, and on tall screens the form stays in view while
 * the list scrolls.
 *
 * Loaded from functions.php only when WooCommerce is active.
 *
 * @package Backflow
 */

/**
 * Add the styles on the product categories screen only.
 *
 * @return void
 */
function backflow_admin_product_categories_style()
{
	$screen = get_current_screen();
	if (!$screen || 'edit-product_cat' !== $screen->id) {
		return;
	}

	$css = <<<'CSS'
@media screen and (min-width: 783px) {
	#col-left { width: 30%; }
	#col-right { width: 70%; }

	.wp-list-table.tags { table-layout: auto; }
	.wp-list-table.tags .check-column { width: 36px; }
	.wp-list-table.tags .column-thumb { width: 52px; }
	.wp-list-table.tags .column-name { width: auto; }
	.wp-list-table.tags .column-slug { width: 32%; }
	.wp-list-table.tags .column-posts { width: 80px; }
	.wp-list-table.tags .column-handle { width: 32px; }

	.wp-list-table.tags tbody .column-slug {
		color: #646970;
		font-family: Consolas, Monaco, monospace;
		font-size: 12px;
		overflow-wrap: anywhere;
	}
	.wp-list-table.tags tbody tr:not(.level-0) .row-title { font-weight: 400; }
	.wp-list-table.tags tbody tr.level-0 > * { border-top: 1px solid #c3c4c7; }
	.wp-list-table.tags tbody tr:hover > * { background: #f0f6fc; }
}
@media screen and (min-width: 783px) and (min-height: 800px) {
	#col-left { position: sticky; top: 100px; }
}
CSS;

	wp_add_inline_style('common', $css);
}

add_action('admin_enqueue_scripts', 'backflow_admin_product_categories_style');
