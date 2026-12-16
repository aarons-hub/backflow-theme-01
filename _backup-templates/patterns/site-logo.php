<?php

/**
 * Title: Site logo
 * Slug: backflow/site-logo
 * Categories: header
 * Inserter: no
 *
 * The SVG logo from the theme, linked to the home page.
 */
?>
<!-- wp:image {"width":"182px","sizeSlug":"full","linkDestination":"custom","className":"backflow-logo"} -->
<figure class="wp-block-image size-full is-resized backflow-logo"><a href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(get_theme_file_uri('images/backflow-logo.svg')); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" style="width:182px"/></a></figure>
<!-- /wp:image -->
