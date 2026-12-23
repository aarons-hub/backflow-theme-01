<?php

// Enqueue theme fonts
function theme_fonts()
{
    wp_enqueue_style(
        'custom-theme-font-inter',
        'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;900&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'custom-theme-font-manrope',
        'https://fonts.googleapis.com/css2?family=Google+Sans+Flex&family=Manrope:wght@200..800&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'custom-theme-font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css',
        array(),
        null
    );
}

add_action('wp_enqueue_scripts', 'theme_fonts');

add_action('enqueue_block_editor_assets', 'theme_fonts');
