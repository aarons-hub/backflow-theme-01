<?php

/**
 * Hide WordPress's built-in block patterns and those from the
 * wordpress.org pattern directory, so only the theme's own show.
 *
 * @package Backflow
 */

// No WordPress core patterns.
add_action('after_setup_theme', function () {
	remove_theme_support('core-block-patterns');
});

// No patterns from the wordpress.org directory.
add_filter('should_load_remote_block_patterns', '__return_false');
