<?php

define('WP_USE_THEMES', false);

$wp_load = dirname(__DIR__, 4) . '/wp-load.php';
if (!file_exists($wp_load)) {
    fwrite(STDERR, "Unable to locate wp-load.php at: {$wp_load}\n");
    exit(1);
}

require_once $wp_load;

$plugin_file = dirname(__DIR__) . '/blue-bird-media-member-market.php';
if (!class_exists('Blue_Bird_Media_Member_Market', false)) {
    require_once $plugin_file;
}

if (!did_action('init')) {
    do_action('init');
}

require_once ABSPATH . 'wp-admin/includes/user.php';
