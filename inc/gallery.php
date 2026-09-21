<?php
/**
 * Custom gallery renderer via the post_gallery filter.
 */

/**
 * Renders the gallery shortcode output with the Retropen grid design.
 */
function retropen_gallery( string $output, array $attr, int $instance ): string {
	$post = get_post();
	if ( ! $post ) {
		return $output;
	}

	$max_items = (int) apply_filters( 'retropen_gallery_max_items', 200 );

	$atts = shortcode_atts(
		[
			'order'   => 'ASC',
			'orderby' => 'menu_order ID',
			'id'      => $post->ID,
			'columns' => '',
			'size'    => 'retropen-thumb',
			'include' => '',
			'exclude' => '',
			'link'    => 'file',
		],
		$attr,
		'gallery'
	);

	$query = [
		'post_status'    => 'inherit',
		'post_type'      => 'attachment',
		'post_mime_type' => 'image',
		'order'          => $atts['order'],
		'orderby'        => $atts['orderby'],
		'posts_per_page' => $max_items,
		'fields'         => 'ids',
	];

	if ( ! empty( $atts['include'] ) ) {
		$query['post__in'] = wp_parse_id_list( $atts['include'] );
	} else {
		$query['post_parent'] = (int) $atts['id'];
		if ( ! empty( $atts['exclude'] ) ) {
			$query['post__not_in'] = wp_parse_id_list( $atts['exclude'] );
		}
	}

	$ids = get_posts( $query );

	if ( ! $ids ) {
		return $output;
	}

	// Prime attachment meta in a single query so per-image meta reads are cached.
	update_postmeta_cache( array_map( 'intval', $ids ) );

	$column_classes = [
		1 => 'grid-cols-1',
		2 => 'grid-cols-2',
		3 => 'grid-cols-2 md:grid-cols-3',
		4 => 'grid-cols-2 md:grid-cols-4',
		5 => 'grid-cols-2 md:grid-cols-5',
		6 => 'grid-cols-2 md:grid-cols-6',
		7 => 'grid-cols-2 md:grid-cols-7',
		8 => 'grid-cols-2 md:grid-cols-8',
		9 => 'grid-cols-2 md:grid-cols-9',
	];
	$columns = absint( $atts['columns'] );
	$grid    = $column_classes[ $columns ] ?? 'grid-cols-2 md:grid-cols-4';

	$caption = ! empty( $attr['caption'] ) ? $attr['caption'] : '';

	$html  = '<figure class="mb-4">';
	$html .= '<div class="grid ' . esc_attr( $grid ) . ' gap-2 mb-1">';

	$index = 0;
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$full_url      = wp_get_attachment_url( $attachment_id );

		if ( ! $full_url ) {
			continue;
		}

		$alt_text = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

		$img = wp_get_attachment_image(
			$attachment_id,
			$atts['size'],
			false,
			[
				'class'   => 'w-full h-full object-cover',
				'loading' => 'lazy',
				'alt'     => $alt_text,
			]
		);

		if ( 'none' === $atts['link'] ) {
			$html .= '<span class="gallery-item block overflow-hidden cursor-default">' . $img . '</span>';
			$index++;
			continue;
		}

		$html .= sprintf(
			'<a href="%s" class="gallery-item block overflow-hidden" aria-label="%s">%s</a>',
			esc_url( 'file' === $atts['link'] ? $full_url : get_attachment_link( $attachment_id ) ),
			esc_attr(
				'' !== $alt_text
					? $alt_text
					: sprintf(
						/* translators: %d: gallery image number */
						__( 'Gallery image %d', 'retropen' ),
						$index + 1
					)
			),
			$img
		);

		$index++;
	}

	$html .= '</div>';

	if ( $caption ) {
		$html .= '<figcaption class="text-xs italic text-tan leading-snug">'
			. esc_html( $caption )
			. '</figcaption>';
	}

	$html .= '</figure>';

	return $html;
}

add_filter( 'post_gallery', 'retropen_gallery', 10, 3 );
