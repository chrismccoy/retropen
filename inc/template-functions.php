<?php
/**
 * Theme setup, asset enqueuing, and utility helpers.
 */

/**
 * Sets up theme supports, registers nav menus, and adds custom image sizes.
 */
function retropen_setup(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', [
		'height'      => 80,
		'width'       => 300,
		'flex-height' => true,
		'flex-width'  => true,
	] );
	add_theme_support( 'html5', [
		'search-form',
		'comment-form',
		'comment-list',
		'gallery',
		'caption',
		'style',
		'script',
	] );

	register_nav_menus( [
		'primary' => esc_html__( 'Primary Navigation', 'retropen' ),
		'footer'  => esc_html__( 'Footer Sections', 'retropen' ),
	] );

	add_image_size( 'retropen-lead', 1280, 560, true );

	add_image_size( 'retropen-thumb', 352, 256, true );

	add_image_size( 'retropen-sidebar', 120, 120, true );
}

/**
 * Enqueues all theme stylesheets and scripts.
 */
function retropen_scripts(): void {
	wp_enqueue_style(
		'retropen-fonts',
		'https://fonts.googleapis.com/css2?family=Caveat:wght@400..700&family=Lato:ital,wght@0,400;0,700;1,400&family=IBM+Plex+Mono:ital,wght@0,400;0,500;1,400&display=swap',
		[],
		null
	);

	wp_enqueue_style(
		'retropen-style',
		get_template_directory_uri() . '/assets/css/theme.css',
		[ 'retropen-fonts' ],
		RETROPEN_VERSION
	);

	wp_register_script(
		'retropen-prism',
		'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js',
		[],
		'1.29.0',
		[ 'in_footer' => true, 'strategy' => 'defer' ]
	);

	wp_enqueue_script(
		'retropen-navigation',
		get_template_directory_uri() . '/assets/js/navigation.js',
		[],
		RETROPEN_VERSION,
		[ 'in_footer' => true, 'strategy' => 'defer' ]
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}

/**
 * Adds preconnect hints for the Google Fonts hosts.
 */
function retropen_resource_hints( array $urls, string $relation ): array {
	if ( 'preconnect' !== $relation ) {
		return $urls;
	}
	$urls[] = [ 'href' => 'https://fonts.googleapis.com', 'crossorigin' => 'anonymous' ];
	$urls[] = [ 'href' => 'https://fonts.gstatic.com',    'crossorigin' => 'anonymous' ];
	return $urls;
}
add_filter( 'wp_resource_hints', 'retropen_resource_hints', 10, 2 );

/**
 * Returns true if the current request should not count toward view stats.
 */
function retropen_views_should_skip( int $post_id ): bool {
	if ( is_feed() || is_preview() || is_robots() || is_embed() ) {
		return true;
	}
	if ( is_user_logged_in() && current_user_can( 'edit_post', $post_id ) ) {
		return true;
	}
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] )
		? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] )
		: '';
	if ( '' === $ua ) {
		return true;
	}
	return (bool) preg_match( '/bot|crawl|spider|slurp|facebookexternalhit|pingdom|lighthouse|headless/i', $ua );
}

/**
 * Increments the view counter for the current single post.
 */
function retropen_increment_views(): void {
	if ( ! is_singular( 'post' ) ) {
		return;
	}
	$post_id = get_the_ID();
	if ( ! $post_id ) {
		return;
	}
	if ( retropen_views_should_skip( $post_id ) ) {
		return;
	}

	if ( ! wp_using_ext_object_cache() ) {
		retropen_queue_views_flush( $post_id, 1 );
		return;
	}

	$cache_key = 'retropen_views_' . $post_id;
	wp_cache_add( $cache_key, 0, 'retropen_views', HOUR_IN_SECONDS );
	$buffered = wp_cache_incr( $cache_key, 1, 'retropen_views' );

	if ( $buffered >= 10 ) {
		retropen_queue_views_flush( $post_id, $buffered );
		wp_cache_set( $cache_key, 0, 'retropen_views', HOUR_IN_SECONDS );
	}
}

/**
 * Stores or returns the pending view-flush queue.
 */
function retropen_views_pending( ?array $set = null ): array {
	static $queue = [];
	if ( null !== $set ) {
		$queue = $set;
	}
	return $queue;
}

/**
 * Defers a view-count flush until after the response is sent.
 */
function retropen_queue_views_flush( int $post_id, int $delta ): void {
	$queue = retropen_views_pending();
	if ( empty( $queue ) ) {
		add_action( 'shutdown', 'retropen_run_views_flush', 100 );
	}
	$queue[ $post_id ] = ( $queue[ $post_id ] ?? 0 ) + $delta;
	retropen_views_pending( $queue );
}

/**
 * Flushes queued view-count increments to post meta after the response is sent.
 */
function retropen_run_views_flush(): void {
	$queue = retropen_views_pending();
	if ( empty( $queue ) ) {
		return;
	}
	retropen_views_pending( [] );

	if ( function_exists( 'fastcgi_finish_request' ) ) {
		@fastcgi_finish_request();
	}

	$throttled = ! wp_using_ext_object_cache();

	foreach ( $queue as $post_id => $delta ) {
		$post_id = (int) $post_id;
		$delta   = (int) $delta;

		if ( $delta <= 0 ) {
			continue;
		}

		if ( $throttled ) {
			$throttle_key = 'retropen_views_throttle_' . $post_id;
			if ( false !== get_transient( $throttle_key ) ) {
				continue;
			}
			set_transient( $throttle_key, 1, MINUTE_IN_SECONDS );
		}

		retropen_add_views( $post_id, $delta );
	}
}

/**
 * Atomically adds a delta to a post's stored view count.
 */
function retropen_add_views( int $post_id, int $delta ): void {
	global $wpdb;

	$sql = "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + %d WHERE post_id = %d AND meta_key = '_retropen_views'";

	$updated = $wpdb->query( $wpdb->prepare( $sql, $delta, $post_id ) );

	if ( ! $updated ) {
		if ( ! add_post_meta( $post_id, '_retropen_views', $delta, true ) ) {
			$wpdb->query( $wpdb->prepare( $sql, $delta, $post_id ) );
		}
	}

	wp_cache_delete( $post_id, 'post_meta' );
}

/**
 * Returns the stored view count for a post (stored + buffered).
 */
function retropen_get_view_count( ?int $post_id = null ): int {
	$post_id = $post_id ?? get_the_ID();
	if ( ! $post_id ) {
		return 0;
	}
	$stored = (int) get_post_meta( $post_id, '_retropen_views', true );
	$buffer = (int) wp_cache_get( 'retropen_views_' . $post_id, 'retropen_views' );
	return $stored + $buffer;
}

/**
 * Computes the estimated reading time for a post, in minutes.
 */
function retropen_compute_reading_time( WP_Post $post ): int {
	$content = wp_strip_all_tags( $post->post_content );
	return max( 1, (int) ceil( str_word_count( $content ) / 200 ) );
}

/**
 * Returns the estimated reading time for a post, in minutes.
 */
function retropen_reading_time( ?int $post_id = null ): int {
	$post = $post_id ? get_post( $post_id ) : get_post();
	if ( ! $post ) {
		return 1;
	}

	$cached = get_post_meta( $post->ID, '_retropen_reading_time', true );
	if ( '' !== $cached ) {
		return max( 1, (int) $cached );
	}

	$cache_key = 'retropen_reading_time_' . $post->ID;
	$computed  = wp_cache_get( $cache_key, 'retropen_reading_time' );

	if ( ! is_numeric( $computed ) ) {
		$computed = retropen_compute_reading_time( $post );
		wp_cache_set( $cache_key, $computed, 'retropen_reading_time', DAY_IN_SECONDS );
	}

	return max( 1, (int) $computed );
}

/**
 * Primes the cached reading time when a post is saved.
 */
function retropen_prime_reading_time( int $post_id, WP_Post $post ): void {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_retropen_reading_time', retropen_compute_reading_time( $post ) );
}
add_action( 'save_post_post', 'retropen_prime_reading_time', 10, 2 );

/**
 * Returns the current version stamp for the adjacent-post cache group.
 */
function retropen_adjacent_cache_version(): int {
	$version = wp_cache_get( 'retropen_adjacent_version', 'retropen_adjacent' );

	if ( ! is_numeric( $version ) ) {
		$version = time();
		wp_cache_set( 'retropen_adjacent_version', $version, 'retropen_adjacent', 0 );
	}

	return (int) $version;
}

/**
 * Flushes the adjacent-post navigation cache whenever a post changes status.
 */
function retropen_flush_adjacent_cache( $new_status = null, $old_status = null, $post = null ): void {
	if ( $post instanceof WP_Post ) {
		if ( 'post' !== $post->post_type ) {
			return;
		}
		if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) ) {
			return;
		}
		$published = [ 'publish' => true ];
		$was_pub   = isset( $published[ $old_status ] );
		$is_pub    = isset( $published[ $new_status ] );
		if ( $was_pub === $is_pub ) {
			return;
		}
	}
	if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
		wp_cache_flush_group( 'retropen_adjacent' );
		return;
	}

	$next = max( time(), retropen_adjacent_cache_version() + 1 );
	wp_cache_set( 'retropen_adjacent_version', $next, 'retropen_adjacent', 0 );
}
add_action( 'transition_post_status', 'retropen_flush_adjacent_cache', 10, 3 );
add_action( 'deleted_post',           'retropen_flush_adjacent_cache' );

/**
 * Returns a clean archive title without the "Category:", "Tag:", etc. prefix.
 */
function retropen_archive_title(): string {
	if ( is_category() ) {
		return single_cat_title( '', false );
	}
	if ( is_tag() ) {
		return single_tag_title( '', false );
	}
	if ( is_author() ) {
		return esc_html( get_the_author() );
	}
	if ( is_year() ) {
		return get_the_date( 'Y' );
	}
	if ( is_month() ) {
		return get_the_date( 'F Y' );
	}
	if ( is_day() ) {
		return get_the_date( get_option( 'date_format' ) );
	}
	if ( is_search() ) {
		return sprintf( esc_html__( 'Search Results for: %s', 'retropen' ), esc_html( get_search_query() ) );
	}
	return esc_html__( 'All Dispatches', 'retropen' );
}

/**
 * Returns a Tailwind text-colour class for a category link.
 */
function retropen_category_accent_class( int $term_id ): string {
	return ( 1 === $term_id % 2 ) ? 'text-brick' : 'text-forest';
}

/**
 * Returns the post separator divider, cycling through 5 distinct styles.
 */
function retropen_post_separator( int $idx ): string {
	$separators = [
		'<div style="text-align:center;margin:20px 0;"><span class="font-hand" style="font-size:24px;color:#888880;transform:rotate(-0.8deg);display:inline-block;">· · · ✎ · · ·</span></div>',
		'<div style="text-align:center;margin:20px 0;"><span class="font-hand" style="font-size:22px;color:#cc3322;transform:rotate(0.6deg);display:inline-block;">— ✿ —</span></div>',
		'<div style="margin:20px 0;border-top:2px solid #2c2c2c;border-radius:0 50% 50% 0;opacity:0.35;"></div>',
		'<div style="text-align:center;margin:20px 0;"><span class="font-hand" style="font-size:22px;color:#888880;transform:rotate(-0.4deg);display:inline-block;">~ ~ ~ ~ ~</span></div>',
		'<div style="margin:20px 0;border-top:2px solid #2c2c2c;border-radius:50% 0 0 50%;opacity:0.35;"></div>',
	];
	return $separators[ $idx % 5 ];
}

add_action( 'template_redirect', 'retropen_increment_views' );
