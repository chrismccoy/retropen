<?php
/**
 * Custom walker for the primary sticky navigation.
 */

/**
 * Fallback for the primary nav when no menu is assigned.
 */
function retropen_primary_nav_fallback( array $args ): void {
	printf(
		'<a href="%s" class="nav-tab active">%s</a>',
		esc_url( home_url( '/' ) ),
		esc_html__( 'All Notes', 'retropen' )
	);
}

/**
 * Walker class for the primary sticky navigation bar — tab style.
 */
class Retropen_Walker_Primary_Nav extends Walker_Nav_Menu {

	/**
	 * Suppresses the opening <ul> element for sub-menus.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ): void {
		// Intentionally empty — no sub-levels in sticky nav.
	}

	/**
	 * Suppresses the closing </ul> element.
	 */
	public function end_lvl( &$output, $depth = 0, $args = null ): void {
		// Intentionally empty.
	}

	/**
	 * Outputs a single tab-style <a> element.
	 */
	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ): void {
		$is_current = (bool) array_intersect(
			[ 'current-menu-item', 'current-page-ancestor', 'current-menu-ancestor', 'current-menu-parent', 'current-post-ancestor' ],
			(array) $item->classes
		);

		$classes = 'nav-tab' . ( $is_current ? ' current-menu-item' : '' );

		$output .= sprintf(
			'<a href="%s" class="%s"%s>%s</a>',
			esc_url( $item->url ),
			esc_attr( $classes ),
			( $item->target ? ' target="' . esc_attr( $item->target ) . '"' : '' ),
			esc_html( $item->title )
		);
	}

	/**
	 * Suppresses the closing </li> element.
	 */
	public function end_el( &$output, $item, $depth = 0, $args = null ): void {
		// Intentionally empty.
	}
}
