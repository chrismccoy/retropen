<?php
/**
 * Video output filters for the Retropen theme.
 */

/**
 * Wraps the [video] shortcode output in the .video-wrap responsive container.
 */
function retropen_video_shortcode( string $output, array $atts, $video, int $post_id, string $library ): string {
	return '<div class="video-wrap">' . $output . '</div>';
}
add_filter( 'wp_video_shortcode', 'retropen_video_shortcode', 10, 5 );

/**
 * Wraps YouTube and Vimeo oEmbed iframe output in .video-wrap.
 */
function retropen_oembed_html( string $cached_html, string $url, array $attr, ?int $post_id ): string {
	$video_hosts = [
		'youtube.com',
		'youtu.be',
		'youtube-nocookie.com',
		'vimeo.com',
	];

	$is_video = false;
	foreach ( $video_hosts as $host ) {
		if ( str_contains( $url, $host ) ) {
			$is_video = true;
			break;
		}
	}

	if ( ! $is_video ) {
		return $cached_html;
	}

	return '<div class="video-wrap">' . $cached_html . '</div>';
}

add_filter( 'embed_oembed_html', 'retropen_oembed_html', 10, 4 );
