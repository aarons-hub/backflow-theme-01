<?php

/**
 * A fixed class on the <body> tag, for CSS that shouldn't depend on the
 * theme's folder name (as wp-child-theme-… does).
 *
 * @package Backflow
 */

/**
 * Add custom-backflow-theme to the body classes on every page.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function backflow_body_class($classes)
{
	$classes[] = 'custom-backflow-theme';
	return $classes;
}

add_filter('body_class', 'backflow_body_class');
