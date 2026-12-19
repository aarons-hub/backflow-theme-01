<?php

/**
 * Theme styles and scripts.
 *
 * @package Backflow
 */

/**
 * Load the child theme's style.css after Ipsum's stylesheet.
 *
 * @return void
 */
function backflow_enqueue_styles()
{
	wp_enqueue_style(
		'backflow-style',
		get_stylesheet_uri(),
		array('ipsum-style'),
		filemtime(get_stylesheet_directory() . '/style.css')
	);
}

add_action('wp_enqueue_scripts', 'backflow_enqueue_styles');
