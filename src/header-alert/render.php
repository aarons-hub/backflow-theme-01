<?php

/**
 * Header alert block: the alerts set to Show, with a close button.
 *
 * Renders nothing when no alert is set to Show. Closing hides the alerts for
 * the rest of the browser session, until an alert is added or changed.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block content.
 * @var WP_Block $block      Block instance.
 */

// Show once per page, and tell the automatic insertion the block is placed.
if (!empty($GLOBALS['backflow_header_alert_rendered']) && !wp_is_serving_rest_request()) {
	return;
}
$GLOBALS['backflow_header_alert_rendered'] = true;

$alerts = backflow_get_header_alerts();

if (!$alerts) {
	return;
}

$key = backflow_header_alert_key($alerts);
$id  = wp_unique_id('header-alert-');
?>
<div <?php echo get_block_wrapper_attributes(array(
	'id'             => $id,
	'class'          => 'header-alerts',
	'role'           => 'region',
	'aria-label'     => esc_attr__('Site messages', 'backflow'),
	'data-alert-key' => $key,
)); ?>>
	<script>
		try {
			if (sessionStorage.getItem('backflowHeaderAlertClosed') === <?php echo wp_json_encode($key); ?>) {
				document.getElementById(<?php echo wp_json_encode($id); ?>).hidden = true;
			}
		} catch (e) {}
	</script>
	<div class="header-alerts-container">
		<?php foreach ($alerts as $alert) : ?>
			<div class="header-alert-item">
				<div class="header-alert-content">
					<?php echo apply_filters('the_content', $alert->post_content); ?>
				</div>
			</div>
		<?php endforeach; ?>
		<button type="button" class="header-alerts-close" aria-label="<?php esc_attr_e('Close message', 'backflow'); ?>">
			<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
				<path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none" />
			</svg>
		</button>
	</div>
</div>
