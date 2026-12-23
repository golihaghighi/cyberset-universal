<?php
defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', static function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'automatic-feed-links' );
    add_editor_style( 'style.css' );
} );

add_action( 'wp_enqueue_scripts', static function () {
    wp_enqueue_style(
        'cyberset-universal',
        get_template_directory_uri() . '/style.css',
        array(),
        wp_get_theme( get_template() )->get( 'Version' )
    );
} );

require_once get_template_directory() . '/inc/search.php';
