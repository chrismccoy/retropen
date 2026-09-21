<?php
/**
 * Registers sidebar widget areas
 */

/**
 * Sidebar registration.
 */
function retropen_widgets_init(): void {
	register_sidebar( [
		'name'          => esc_html__( 'Sidebar', 'retropen' ),
		'id'            => 'sidebar-1',
		'before_widget' => '<div id="%1$s" class="mb-8 %2$s">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3 class="font-hand font-bold text-ink mb-4 pb-1 border-b-2 border-ink" style="font-size:22px;">',
		'after_title'   => '</h3>',
	] );

	// Deregister all WordPress default widgets so only custom widgets appear.
	unregister_widget( 'WP_Widget_Pages' );
	unregister_widget( 'WP_Widget_Calendar' );
	unregister_widget( 'WP_Widget_Archives' );
	unregister_widget( 'WP_Widget_Links' );
	unregister_widget( 'WP_Widget_Meta' );
	unregister_widget( 'WP_Widget_Search' );
	unregister_widget( 'WP_Widget_Text' );
	unregister_widget( 'WP_Widget_Categories' );
	unregister_widget( 'WP_Widget_Recent_Posts' );
	unregister_widget( 'WP_Widget_Recent_Comments' );
	unregister_widget( 'WP_Widget_RSS' );
	unregister_widget( 'WP_Widget_Tag_Cloud' );
	unregister_widget( 'WP_Widget_Nav_Menu' );
	unregister_widget( 'WP_Widget_Custom_HTML' );
	unregister_widget( 'WP_Widget_Media_Audio' );
	unregister_widget( 'WP_Widget_Media_Image' );
	unregister_widget( 'WP_Widget_Media_Video' );
	unregister_widget( 'WP_Widget_Media_Gallery' );
	unregister_widget( 'WP_Widget_Block' );

	// Register custom widgets.
	register_widget( 'Retropen_Widget_Recent_Dispatches' );
	register_widget( 'Retropen_Widget_Sections' );
	register_widget( 'Retropen_Widget_Topics' );
	register_widget( 'Retropen_Widget_About' );
}

require get_template_directory() . '/inc/widgets/recent-widget.php';
require get_template_directory() . '/inc/widgets/sections-widget.php';
require get_template_directory() . '/inc/widgets/topic-widget.php';
require get_template_directory() . '/inc/widgets/about-widget.php';

