<?php

/**
 * Header messages.
 *
 * A "Header messages" admin section where each message can be set to Show or Hide.
 * The theme-blocks/header-alert block shows the messages set to Show, and is
 * added before the site header automatically.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Register the header alert block.
 */
function backflow_register_header_alert_block()
{
	register_block_type(get_stylesheet_directory() . '/build/header-alert');
}

add_action('init', 'backflow_register_header_alert_block');

/**
 * Register the header alert post type.
 */
function backflow_register_header_alert_post_type()
{
	register_post_type('header-alert', array(
		'labels' => array(
			'name'          => __('Header messages', 'backflow'),
			'singular_name' => __('Header message', 'backflow'),
			'menu_name'     => __('Header messages', 'backflow'),
			'all_items'     => __('All Header messages', 'backflow'),
			'edit_item'     => __('Edit Header message', 'backflow'),
			'view_item'     => __('View Header message', 'backflow'),
			'add_new_item'  => __('Add Header message', 'backflow'),
			'add_new'       => __('Add New', 'backflow'),
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_rest'        => true,
		'exclude_from_search' => true,
		'menu_icon'           => 'dashicons-megaphone',
		'supports'            => array('title', 'editor'),
	));
}

add_action('init', 'backflow_register_header_alert_post_type');

/**
 * Add the Show/Hide box to the header alert edit screen.
 */
function backflow_header_alert_meta_box()
{
	add_meta_box(
		'backflow_header_alert_settings',
		__('Header message settings', 'backflow'),
		'backflow_header_alert_meta_box_html',
		'header-alert',
		'side'
	);
}

add_action('add_meta_boxes', 'backflow_header_alert_meta_box');

/**
 * Show/Hide box markup. New alerts default to Hide.
 *
 * @param WP_Post $post The alert being edited.
 */
function backflow_header_alert_meta_box_html($post)
{
	$value = get_post_meta($post->ID, '_show_in_header', true);

	wp_nonce_field('backflow_header_alert_save', 'backflow_header_alert_nonce');
	?>
	<label>
		<input type="radio" name="backflow_show_in_header" value="Show" <?php checked($value, 'Show'); ?>>
		<?php esc_html_e('Show', 'backflow'); ?>
	</label><br>
	<label>
		<input type="radio" name="backflow_show_in_header" value="Hide" <?php checked($value !== 'Show'); ?>>
		<?php esc_html_e('Hide', 'backflow'); ?>
	</label>
	<?php
}

/**
 * Save the Show/Hide choice.
 *
 * @param int $post_id The alert being saved.
 */
function backflow_header_alert_save($post_id)
{
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}

	if (!isset($_POST['backflow_header_alert_nonce'])
		|| !wp_verify_nonce(sanitize_key($_POST['backflow_header_alert_nonce']), 'backflow_header_alert_save')) {
		return;
	}

	if (!current_user_can('edit_post', $post_id)) {
		return;
	}

	$value = isset($_POST['backflow_show_in_header']) && $_POST['backflow_show_in_header'] === 'Show' ? 'Show' : 'Hide';

	update_post_meta($post_id, '_show_in_header', $value);
}

add_action('save_post_header-alert', 'backflow_header_alert_save');

/**
 * Add an In header column to the header alerts list.
 *
 * @param array $columns List table columns.
 * @return array
 */
function backflow_header_alert_columns($columns)
{
	$columns['backflow_show_in_header'] = __('In header', 'backflow');

	return $columns;
}

add_filter('manage_header-alert_posts_columns', 'backflow_header_alert_columns');

/**
 * Fill the In header column.
 *
 * @param string $column  Column name.
 * @param int    $post_id Alert ID.
 */
function backflow_header_alert_column($column, $post_id)
{
	if ($column !== 'backflow_show_in_header') {
		return;
	}

	echo get_post_meta($post_id, '_show_in_header', true) === 'Show'
		? esc_html__('Show', 'backflow')
		: esc_html__('Hide', 'backflow');
}

add_action('manage_header-alert_posts_custom_column', 'backflow_header_alert_column', 10, 2);

/**
 * The published alerts set to Show, newest first.
 *
 * @return WP_Post[]
 */
function backflow_get_header_alerts()
{
	return get_posts(array(
		'post_type'      => 'header-alert',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_key'       => '_show_in_header',
		'meta_value'     => 'Show',
	));
}

/**
 * A key that changes whenever an alert is added, removed or edited, so a
 * closed alert bar shows again when its content changes.
 *
 * @param WP_Post[] $alerts The alerts being shown.
 * @return string
 */
function backflow_header_alert_key($alerts)
{
	$parts = array();

	foreach ($alerts as $alert) {
		$parts[] = $alert->ID . ':' . $alert->post_modified_gmt;
	}

	return substr(md5(implode('|', $parts)), 0, 12);
}

/**
 * Add the header alert block before the site header, unless it has been
 * placed in the header or the page template with the block inserter.
 *
 * The header template part is edited in the Site Editor, so the block is
 * added here rather than in a template file.
 *
 * @param string $block_content The template part's HTML.
 * @param array  $block         The parsed block.
 * @return string
 */
function backflow_header_alert_before_header($block_content, $block)
{
	global $_wp_current_template_content;

	// Already shown: placed inside the header (rendered before this runs) or added here.
	if (!empty($GLOBALS['backflow_header_alert_rendered']) || is_admin()) {
		return $block_content;
	}

	$attrs = isset($block['attrs']) ? $block['attrs'] : array();
	$slug  = isset($attrs['slug']) ? $attrs['slug'] : '';
	$area  = isset($attrs['area']) ? $attrs['area'] : '';

	if ($slug !== 'header' && $area !== 'header') {
		return $block_content;
	}

	// Placed further down the page template: let that one show instead.
	if (is_string($_wp_current_template_content)
		&& has_block('theme-blocks/header-alert', $_wp_current_template_content)) {
		return $block_content;
	}

	return render_block(array(
		'blockName'    => 'theme-blocks/header-alert',
		'attrs'        => array(),
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	)) . $block_content;
}

add_filter('render_block_core/template-part', 'backflow_header_alert_before_header', 10, 2);
