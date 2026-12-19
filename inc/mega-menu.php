<?php

/**
 * Mega menu: block, post types, shortcode and default content.
 *
 * @package Backflow
 */

/**
 * Register the mega menu block from the build folder.
 */
function backflow_register_mega_menu_block()
{
    register_block_type(get_stylesheet_directory() . '/build/mega-menu');
}

add_action('init', 'backflow_register_mega_menu_block');

// Register Mega menu custom post type
function mega_menu_post_type()
{
    register_post_type('mega-menu',
        array(
            'labels' => array(
                'name' => __('Mega menus'),
                'singular_name' => __('Mega menu'),
                'add_new' => __('Add mega menu'),
                'add_new_item' => __('Add new mega menu'),
                'edit_item' => __('Edit mega menu'),
                'new_item' => __('New mega menu'),
                'view_item' => __('View mega menu'),
                'search_items' => __('Search mega menus'),
                'not_found' => __('No mega menus found'),
                'not_found_in_trash' => __('No mega menus found in Trash'),
                'all_items' => __('All mega menus'),
                'menu_name' => __('Mega menus'),
                'name_admin_bar' => __('Mega menu'),
            ),
            'has_archive' => true,
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'mega-menu'),
            'menu_icon' => 'dashicons-menu',
            'capability_type' => 'post',
            'show_in_rest' => true,
            'supports' => array('title', 'editor', 'thumbnail', 'page-attributes'),
        ));
}

add_action('init', 'mega_menu_post_type');

function custom_theme_render_mega_menu_post_content($content)
{
    if (!is_string($content) || $content === '') {
        return '';
    }

    if (has_shortcode($content, 'custom_mega_menu')) {
        $content = preg_replace('/\[custom_mega_menu[^\]]*\]/', '', $content);
    }

    return apply_filters('the_content', $content);
}

function custom_theme_strip_custom_mega_menu_shortcode($content)
{
    if (!is_string($content) || $content === '') {
        return '';
    }

    $content = preg_replace('/<!--\s*wp:shortcode\s*-->\s*\[custom_mega_menu[^\]]*\]\s*<!--\s*\/wp:shortcode\s*-->/', '', $content);
    $content = preg_replace('/\[custom_mega_menu[^\]]*\]/', '', $content);

    return trim($content);
}

// Shortcode to include both mega menu and mega menu link items, ordered by menu_order
function custom_mega_menu_shortcode()
{
    $args = array(
        'post_type' => array('mega-menu', 'mega-menu-link', 'mobile-menu'),
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => array(
            'menu_order' => 'ASC',
            'date' => 'DESC',
        ),
    );
    $query = new WP_Query($args);
    if (!$query->have_posts()) {
        return '';
    }
    $mobile_menu_items = array();
    foreach ($query->posts as $post) {
        if ($post->post_type === 'mobile-menu') {
            $mobile_menu_items[] = $post;
        }
    }
    $output = '<div class="custom-mega-menu-wrapper">';
    // Render mobile menu button (if any mobile-menu items exist)
    if (!empty($mobile_menu_items)) {
        $output .= '<ul class="wp-block-navigation__container wp-block-navigation mobile-menu-items">';
        foreach ($mobile_menu_items as $post) {
            $output .= '<li id="mobile-menu-' . esc_attr($post->ID) . '" class="theme-mobile-menu-item">';
            $output .= '<button id="mobile-menu-btn-' . esc_attr($post->ID) . '" class="mega-menu-button mobile" aria-expanded="false"><span class="mega-menu-icon"><svg width="24" height="14" viewBox="0 0 24 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0 1H24" stroke="#333333" stroke-width="2"/><path d="M0 7H24" stroke="#333333" stroke-width="2"/><path d="M0 13H24" stroke="#333333" stroke-width="2"/></svg></span></button>';
            $output .= '<div class="mega-menu-content"><div>' . custom_theme_render_mega_menu_post_content($post->post_content) . '</div>';
            $output .= '<button class="theme-mega-menu-close-button"><span class="theme-mega-menu-close-label"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0.353516 0.353516L16.3535 16.3535" stroke="#ffffff"/><path d="M16.3535 0.353516L0.353515 16.3535" stroke="#ffffff"/></svg></span></button>';
            $output .= '</div>';
            $output .= '</li>';
        }
        $output .= '</ul>';
    }
    $output .= '<ul class="wp-block-navigation__container wp-block-navigation mega-menu-items">';
    foreach ($query->posts as $post) {
        if ($post->post_type === 'mega-menu') {
            $output .= '<li id="' . esc_attr($post->ID) . '" class="mega-menu-item">';
            $output .= '<button id="' . esc_attr($post->ID) . '" class="mega-menu-button" aria-expanded="false"><span class="wp-block-navigation-item__label">' . esc_html($post->post_title) . '</span><span class="mega-menu-icon"><svg width="11" height="7" viewBox="0 0 11 7" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10.3535 0.353516L5.35352 5.35352L0.353515 0.353515" stroke="#333333"/></svg></span></button>';
            $output .= '<div class="mega-menu-content"><div>' . custom_theme_render_mega_menu_post_content($post->post_content) . '</div>';
            $output .= '<button class="theme-mega-menu-close-button"><span class="theme-mega-menu-close-label"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0.353516 0.353516L16.3535 16.3535" stroke="#ffffff"/>
<path d="M16.3535 0.353516L0.353515 16.3535" stroke="#ffffff"/></svg></span></button>';
            $output .= '</div>';
            $output .= '</li>';
        } elseif ($post->post_type === 'mega-menu-link') {
            $url = trim(get_post_meta($post->ID, '_mega_menu_link_url', true));
            if ($url && strpos($url, '/') === 0 && strpos($url, '://') === false) {
                $url = home_url($url);  // Concatenate site URL for relative paths
            }
            $external = get_post_meta($post->ID, '_mega_menu_link_external', true) === '1';
            $target = $external ? ' target="_blank" rel="noopener noreferrer"' : '';
            $output .= '<li id="' . esc_attr($post->ID) . '" class="mega-menu-item">';
            $output .= '<a href="' . esc_url($url) . '" class="theme-mega-menu-link"' . $target . '><span class="wp-block-navigation-item__label">' . esc_html($post->post_title) . '</span></a>';
            $output .= '</li>';
        }
    }
    $output .= '</ul>';
    $output .= '</div>';
    return $output;
}

add_shortcode('custom_mega_menu', 'custom_mega_menu_shortcode');

// Register Mega menu link post type (title only)
function mega_menu_link_post_type()
{
    register_post_type('mega-menu-link', array(
        'labels' => array(
            'name' => __('Mega menu links'),
            'singular_name' => __('Mega menu link'),
            'add_new' => __('Add mega menu link'),
            'add_new_item' => __('Add new mega menu link'),
            'edit_item' => __('Edit mega menu link'),
            'new_item' => __('new mega menu link'),
            'view_item' => __('View mega menu link'),
            'search_items' => __('Search mega menu links'),
            'not_found' => __('No mega menu links found'),
            'not_found_in_trash' => __('No mega menu links found in Trash'),
            'all_items' => __('All mega menu links'),
            'menu_name' => __('Mega menu links'),
            'name_admin_bar' => __('Mega menu link'),
        ),
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-admin-links',
        'supports' => array('title'),
        'capability_type' => 'post',
    ));
}

add_action('init', 'mega_menu_link_post_type');

// Move Mega menu link under Mega menus as a submenu
add_action('admin_menu', function () {
    // Remove top-level menu for mega-menu-link
    remove_menu_page('edit.php?post_type=mega-menu-link');
    // Add as submenu under Mega menus
    add_submenu_page(
        'edit.php?post_type=mega-menu',  // Parent slug (Mega menus menu)
        'All mega menu links',  // Page title
        'All mega menu links',  // Menu title
        'edit_pages',  // Capability
        'edit.php?post_type=mega-menu-link'  // Menu slug (links to the list table)
    );
}, 20);

// Register Mobile menu custom post type
function mobile_menu_post_type()
{
    register_post_type('mobile-menu', array(
        'labels' => array(
            'name' => __('Mobile menu'),
            'singular_name' => __('Mobile menu'),
            'add_new' => __('Add mobile menu'),
            'add_new_item' => __('Add new mobile menu'),
            'edit_item' => __('Edit mobile menu'),
            'new_item' => __('New mobile menu'),
            'view_item' => __('View mobile menu'),
            'search_items' => __('Search mobile menu'),
            'not_found' => __('No mobile menu found'),
            'not_found_in_trash' => __('No mobile menu found in Trash'),
            'all_items' => __('All mobile menu'),
            'menu_name' => __('Mobile menu'),
            'name_admin_bar' => __('Mobile menu'),
        ),
        'public' => true,
        'publicly_queryable' => true,
        'show_ui' => true,
        'show_in_menu' => false,  // We'll add it as a submenu manually
        'menu_icon' => 'Menu',
        'supports' => array('title', 'editor', 'thumbnail', 'page-attributes'),
        'has_archive' => true,
        'show_in_rest' => true,  // Enable block editor (Gutenberg)
        'rewrite' => array('slug' => 'mobile-menu'),
        'capability_type' => 'post',
    ));
}

add_action('init', 'mobile_menu_post_type');

// Add Mobile menu as a submenu under Mega menus
add_action('admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=mega-menu',  // Parent slug (Mega menus menu)
        'Mobile menu',  // Page title
        'Mobile menu',  // Menu title
        'edit_pages',  // Capability
        'edit.php?post_type=mobile-menu'  // Menu slug (links to the list table)
    );
}, 21);

// Add submenu to display all Mega Menus and Mega Menu Links together (at the bottom)
add_action('admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=mega-menu',
        'All mega menus and links',
        'All menus and links',
        'edit_posts',
        'all-mega-menus-links',
        'theme_all_mega_menus_links_page'
    );
}, 99);

function theme_all_mega_menus_links_page()
{
    echo '<div class="wrap"><h1>All mega menus and mega menu links</h1>';
    echo '<table class="wp-list-table widefat fixed striped posts">';
    echo '<thead><tr><th>Title</th><th>Type</th><th>Order</th><th>Edit</th></tr></thead><tbody>';
    $args = array(
        'post_type' => array('mega-menu', 'mega-menu-link'),
        'posts_per_page' => -1,
        'orderby' => 'menu_order',
        'order' => 'ASC',
        'post_status' => 'any',
    );
    $query = new WP_Query($args);
    if ($query->have_posts()) {
        foreach ($query->posts as $post) {
            $order = get_post_field('menu_order', $post->ID);
            $type = ($post->post_type === 'mega-menu') ? 'Mega Menu' : 'Mega Menu Link';
            $edit_link = get_edit_post_link($post->ID);
            echo '<tr>';
            echo '<td>' . esc_html($post->post_title) . '</td>';
            echo '<td>' . esc_html($type) . '</td>';
            echo '<td>' . esc_html($order) . '</td>';
            echo '<td><a href="' . esc_url($edit_link) . '">Edit</a></td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="4">No Mega Menus or Links found.</td></tr>';
    }
    echo '</tbody></table></div>';
}

// Remove 'Add new mega menu' submenu from Mega menus
add_action('admin_menu', function () {
    global $submenu;
    if (isset($submenu['edit.php?post_type=mega-menu'])) {
        foreach ($submenu['edit.php?post_type=mega-menu'] as $k => $item) {
            if (isset($item[0]) && (stripos($item[0], 'Add new') !== false || stripos($item[0], 'Add Mega Menu') !== false)) {
                unset($submenu['edit.php?post_type=mega-menu'][$k]);
            }
        }
    }
}, 999);

// Add URL and external checkbox meta box
function mega_menu_link_add_meta_box()
{
    add_meta_box(
        'mega_menu_link_url',
        'Link URL',
        'mega_menu_link_url_callback',
        'mega-menu-link',
        'normal',
        'default'
    );
}

add_action('add_meta_boxes', 'mega_menu_link_add_meta_box');

function mega_menu_link_url_callback($post)
{
    $value = get_post_meta($post->ID, '_mega_menu_link_url', true);
    $external = get_post_meta($post->ID, '_mega_menu_link_external', true);
    echo '<label for="mega_menu_link_url">URL: </label>';
    echo '<input type="text" id="mega_menu_link_url" name="mega_menu_link_url" value="' . esc_attr($value) . '" style="width:100%">';
    echo '<p class="description">Enter a full URL (https://...) or a relative path (e.g. /about).</p>';
    echo '<label><input type="checkbox" name="mega_menu_link_external" value="1"' . checked($external, '1', false) . '> Open in new tab (external link)</label>';
}

function mega_menu_link_save_url($post_id)
{
    if (array_key_exists('mega_menu_link_url', $_POST)) {
        update_post_meta(
            $post_id,
            '_mega_menu_link_url',
            esc_url_raw($_POST['mega_menu_link_url'])
        );
    }
    // Save external checkbox
    if (isset($_POST['mega_menu_link_external'])) {
        update_post_meta($post_id, '_mega_menu_link_external', '1');
    } else {
        update_post_meta($post_id, '_mega_menu_link_external', '0');
    }
}

add_action('save_post_mega-menu-link', 'mega_menu_link_save_url');

// Enable 'menu_order' support and quick edit for Mega menu links
add_action('init', function () {
    // Add 'page-attributes' support for menu_order
    add_post_type_support('mega-menu-link', 'page-attributes');
});

// Seed default Mega menu content once on theme activation.
function custom_theme_find_seeded_mega_menu_post_id($post_type, $seed_key, $title)
{
    $seed_meta_key = '_custom_theme_mega_menu_seed_key';
    $existing_posts = get_posts(array(
        'post_type' => $post_type,
        'post_status' => 'any',
        'posts_per_page' => -1,
    ));

    foreach ($existing_posts as $existing_post) {
        $existing_seed_key = (string) get_post_meta((int) $existing_post->ID, $seed_meta_key, true);
        if ($existing_seed_key === $seed_key) {
            return (int) $existing_post->ID;
        }
    }

    foreach ($existing_posts as $existing_post) {
        if (strcasecmp(trim($existing_post->post_title), $title) === 0) {
            update_post_meta((int) $existing_post->ID, $seed_meta_key, $seed_key);

            return (int) $existing_post->ID;
        }
    }

    return 0;
}

function custom_theme_seed_mega_menu_post($post_type, $seed_key, $title, $content, $menu_order, $meta = array())
{
    $seed_meta_key = '_custom_theme_mega_menu_seed_key';
    $post_id = custom_theme_find_seeded_mega_menu_post_id($post_type, $seed_key, $title);

    if ($post_id <= 0) {
        $post_id = wp_insert_post(array(
            'post_type' => $post_type,
            'post_status' => 'publish',
            'post_title' => $title,
            'post_content' => $content,
            'menu_order' => $menu_order,
        ));
    }

    if (is_wp_error($post_id) || !$post_id) {
        return 0;
    }

    update_post_meta((int) $post_id, $seed_meta_key, $seed_key);

    foreach ($meta as $meta_key => $meta_value) {
        $existing_value = get_post_meta((int) $post_id, $meta_key, true);
        if ($existing_value === '' || $existing_value === null) {
            update_post_meta((int) $post_id, $meta_key, $meta_value);
        }
    }

    return (int) $post_id;
}

function custom_theme_seed_default_mega_menus()
{
    if (!is_admin()) {
        return;
    }

    if (get_option('_custom_theme_mega_menus_seeded')) {
        return;
    }

    // Ensure post types are registered in this request.
    if (!post_type_exists('mega-menu')) {
        mega_menu_post_type();
    }
    if (!post_type_exists('mega-menu-link')) {
        mega_menu_link_post_type();
    }
    if (!post_type_exists('mobile-menu')) {
        mobile_menu_post_type();
    }

    $group_content = '<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>Edit this Mega Menu content.</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
    $legacy_contact_content = '<!-- wp:paragraph --><p>Edit this Mega Menu content.</p><!-- /wp:paragraph -->';

    custom_theme_seed_mega_menu_post('mega-menu-link', 'mega-menu-link-home', 'Home', '', 1, array(
        '_mega_menu_link_url' => '/',
        '_mega_menu_link_external' => '0',
    ));

    custom_theme_seed_mega_menu_post('mega-menu-link', 'mega-menu-link-about', 'About', '', 2, array(
        '_mega_menu_link_url' => '/about',
        '_mega_menu_link_external' => '0',
    ));

    custom_theme_seed_mega_menu_post('mega-menu', 'mega-menu-services', 'Services', $group_content, 10);
    $contact_id = custom_theme_seed_mega_menu_post('mega-menu', 'mega-menu-contact', 'Contact', $group_content, 20);
    custom_theme_seed_mega_menu_post('mobile-menu', 'mobile-menu-default', 'Mobile Menu', '<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>Edit this Mobile Menu content.</p><!-- /wp:paragraph --></div><!-- /wp:group -->', 0);

    if ($contact_id > 0) {
        $contact_post = get_post($contact_id);
        if ($contact_post instanceof WP_Post) {
            $current_content = (string) $contact_post->post_content;
            if ($current_content === '' || trim($current_content) === $legacy_contact_content) {
                wp_update_post(array(
                    'ID' => $contact_id,
                    'post_content' => $group_content,
                ));
            }
        }
    }

    update_option('_custom_theme_mega_menus_seeded', '1');
}

add_action('after_switch_theme', 'custom_theme_seed_default_mega_menus');
add_action('admin_init', 'custom_theme_seed_default_mega_menus');

function custom_theme_cleanup_mobile_menu_shortcode_content()
{
    if (!is_admin()) {
        return;
    }

    $cleanup_done = get_option('custom_theme_mobile_menu_shortcode_cleanup_done', false);
    if ($cleanup_done) {
        return;
    }

    $mobile_menu_posts = get_posts(array(
        'post_type' => 'mobile-menu',
        'post_status' => 'any',
        'posts_per_page' => -1,
    ));

    foreach ($mobile_menu_posts as $mobile_menu_post) {
        $clean_content = custom_theme_strip_custom_mega_menu_shortcode($mobile_menu_post->post_content);

        if ($clean_content === trim($mobile_menu_post->post_content)) {
            continue;
        }

        if ($clean_content === '') {
            $clean_content = '<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>Edit this Mobile Menu content.</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
        }

        wp_update_post(array(
            'ID' => $mobile_menu_post->ID,
            'post_content' => $clean_content,
        ));
    }

    update_option('custom_theme_mobile_menu_shortcode_cleanup_done', 1);
}

add_action('admin_init', 'custom_theme_cleanup_mobile_menu_shortcode_content');

function custom_theme_update_mobile_menu_default_content_to_group()
{
    if (!is_admin()) {
        return;
    }

    $update_done = get_option('custom_theme_mobile_menu_group_content_updated', false);
    if ($update_done) {
        return;
    }

    $old_content = '<!-- wp:paragraph --><p>Edit this Mobile Menu content.</p><!-- /wp:paragraph -->';
    $new_content = '<!-- wp:group --><div class="wp-block-group"><!-- wp:paragraph --><p>Edit this Mobile Menu content.</p><!-- /wp:paragraph --></div><!-- /wp:group -->';

    $mobile_menu_posts = get_posts(array(
        'post_type' => 'mobile-menu',
        'post_status' => 'any',
        'posts_per_page' => -1,
    ));

    foreach ($mobile_menu_posts as $mobile_menu_post) {
        if (trim($mobile_menu_post->post_content) !== $old_content) {
            continue;
        }

        wp_update_post(array(
            'ID' => $mobile_menu_post->ID,
            'post_content' => $new_content,
        ));
    }

    update_option('custom_theme_mobile_menu_group_content_updated', 1);
}

add_action('admin_init', 'custom_theme_update_mobile_menu_default_content_to_group');
