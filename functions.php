<?php
/**
 * Theme functions and definitions.
 */

define( 'RETROPEN_VERSION', wp_get_theme()->get( 'Version' ) );

if ( ! isset( $content_width ) ) {
	$content_width = 1280;
}

// Load includes
require get_template_directory() . '/inc/icons.php';
require get_template_directory() . '/inc/template-functions.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/navigation.php';
require get_template_directory() . '/inc/register-widgets.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/gallery.php';
require get_template_directory() . '/inc/video.php';
require get_template_directory() . '/inc/shortcodes.php';
require get_template_directory() . '/inc/meta-boxes.php';
require get_template_directory() . '/inc/comments.php';

// Register action hooks
add_action( 'after_setup_theme',  'retropen_setup' );
add_action( 'widgets_init',       'retropen_widgets_init' );
add_action( 'wp_enqueue_scripts', 'retropen_scripts' );
