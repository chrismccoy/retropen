<?php
/**
 * Template tag functions
 */

/**
 * Outputs the post meta row: author, date, category, and views or reading time.
 */
if ( ! function_exists( 'retropen_post_meta' ) ) :
	function retropen_post_meta( bool $is_single = false ): void {
		$categories = get_the_category();

		echo '<div class="meta-row mb-4">';

		printf(
			'<span class="meta-item">' . retropen_get_icon( 'feather-pointed' ) . ' %s</span>',
			esc_html(
				sprintf(
					__( 'By %s', 'retropen' ),
					get_the_author()
				)
			)
		);

		printf(
			'<span class="meta-item">' . retropen_get_icon( 'calendar' ) . ' %s</span>',
			esc_html( get_the_date() )
		);

		if ( $categories ) {
			printf(
				'<span class="meta-item">' . retropen_get_icon( 'folder-open' ) . ' %s</span>',
				esc_html( $categories[0]->name )
			);
		}

		if ( $is_single ) {
			$reading_time = retropen_reading_time();
			printf(
				'<span class="meta-item">' . retropen_get_icon( 'clock' ) . ' %s</span>',
				esc_html(
					sprintf(
						_n( '%d min read', '%d min read', $reading_time, 'retropen' ),
						$reading_time
					)
				)
			);

			$views = retropen_get_view_count();
			printf(
				'<span class="meta-item">' . retropen_get_icon( 'eye' ) . ' %s</span>',
				esc_html(
					sprintf(
						__( '%s Views', 'retropen' ),
						number_format_i18n( $views )
					)
				)
			);

			if ( comments_open() || get_comments_number() ) {
				$count = (int) get_comments_number();
				printf(
					'<span class="meta-item">' . retropen_get_icon( 'comments' ) . ' <a href="#comments" class="hover:text-brick transition-colors">%s</a></span>',
					esc_html(
						sprintf(
							_n( '%d Comment', '%d Comments', $count, 'retropen' ),
							$count
						)
					)
				);
			}
		} else {
			$views = retropen_get_view_count();
			printf(
				'<span class="meta-item">' . retropen_get_icon( 'eye' ) . ' %s</span>',
				esc_html(
					sprintf(
						__( '%s Views', 'retropen' ),
						number_format_i18n( $views )
					)
				)
			);
		}

		echo '</div>';
	}
endif;

/**
 * Outputs the primary category link with alternating accent colour.
 */
if ( ! function_exists( 'retropen_category_link' ) ) :
	function retropen_category_link(): void {
		$categories = get_the_category();
		if ( ! $categories ) {
			return;
		}
		$cat   = $categories[0];
		$class = retropen_category_accent_class( $cat->term_id );

		printf(
			'<a href="%s" class="cat-link %s">%s</a>',
			esc_url( get_category_link( $cat->term_id ) ),
			esc_attr( $class ),
			esc_html( $cat->name )
		);
	}
endif;

/**
 * Outputs the post tag chips row (tag cloud links).
 */
if ( ! function_exists( 'retropen_tag_chips' ) ) :
	function retropen_tag_chips(): void {
		$tags = get_the_tags();
		if ( ! $tags ) {
			return;
		}
		echo retropen_get_icon( 'tags', 'text-tan text-xs' );
		foreach ( $tags as $tag ) {
			printf(
				'<a href="%s" class="tag-chip">%s</a>',
				esc_url( get_tag_link( $tag->term_id ) ),
				esc_html( $tag->name )
			);
		}
	}
endif;

/**
 * Outputs the breadcrumb trail for single posts.
 */
if ( ! function_exists( 'retropen_breadcrumb' ) ) :
	function retropen_breadcrumb(): void {
		$categories = get_the_category();

		printf(
			'<nav class="flex items-center gap-1.5 mb-4 font-hand text-tan" style="font-size:15px;" aria-label="%s">',
			esc_attr__( 'Breadcrumb', 'retropen' )
		);

		printf(
			'<a href="%s" class="hover:text-brick transition-colors">%s</a>',
			esc_url( home_url( '/' ) ),
			esc_html__( 'Home', 'retropen' )
		);

		if ( $categories ) {
			$cat = $categories[0];
			echo '<span>›</span>';
			printf(
				'<a href="%s" class="hover:text-brick transition-colors">%s</a>',
				esc_url( get_category_link( $cat->term_id ) ),
				esc_html( $cat->name )
			);
		}

		echo '<span>›</span>';
		printf(
			'<span class="text-ink/60">%s</span>',
			esc_html( get_the_title() )
		);

		echo '</nav>';
	}
endif;

/**
 * Outputs the author bio block shown at the bottom of single posts.
 */
if ( ! function_exists( 'retropen_author_bio' ) ) :
	function retropen_author_bio(): void {
		$author      = get_the_author();
		$initial     = mb_strtoupper( mb_substr( $author, 0, 1, 'UTF-8' ), 'UTF-8' );
		$description = get_the_author_meta( 'description' );
		$job_title   = get_the_author_meta( 'retropen_job_title' );

		echo '<div class="mt-6 sketch-card lean-l flex gap-4 items-start"><div class="tape"></div>';
		printf(
			'<div class="comment-avatar shrink-0" style="width:56px;height:56px;font-size:24px;">%s</div>',
			esc_html( $initial )
		);
		echo '<div>';
		printf(
			'<p class="font-hand font-bold text-ink mb-0.5" style="font-size:20px;">%s</p>',
			esc_html( $author )
		);
		if ( $job_title ) {
			printf(
				'<p class="font-hand text-tan mb-2" style="font-size:13px;">%s</p>',
				esc_html( $job_title )
			);
		}
		if ( $description ) {
			printf(
				'<p class="text-sm text-ink/80 leading-relaxed">%s</p>',
				esc_html( $description )
			);
		}
		echo '</div>';
		echo '</div>';
	}
endif;

/**
 * Outputs the share links row — X (Twitter), Facebook, and copy-link button.
 */
if ( ! function_exists( 'retropen_share_links' ) ) :
	function retropen_share_links(): void {
		$permalink = get_permalink();
		$x_url     = 'https://x.com/intent/tweet?url=' . rawurlencode( $permalink ) . '&text=' . rawurlencode( get_the_title() );
		$fb_url    = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $permalink );

		echo '<div class="text-right">';
		echo '<p class="font-hand text-tan mb-2" style="font-size:14px;">' . esc_html__( 'Share This Note', 'retropen' ) . '</p>';
		echo '<div class="flex gap-2">';

		printf(
			'<a href="%s" class="tag-chip" style="font-size:14px;" target="_blank" rel="noopener noreferrer">' . retropen_get_icon( 'x-twitter', 'mr-1' ) . 'X</a>',
			esc_url( $x_url )
		);
		printf(
			'<a href="%s" class="tag-chip" style="font-size:14px;" target="_blank" rel="noopener noreferrer">' . retropen_get_icon( 'facebook', 'mr-1' ) . 'Facebook</a>',
			esc_url( $fb_url )
		);
		printf(
			'<button type="button" class="tag-chip cursor-pointer" style="font-size:14px;" data-copy-url="%s">' . retropen_get_icon( 'link', 'mr-1' ) . '%s</button>',
			esc_attr( $permalink ),
			esc_html__( 'Copy', 'retropen' )
		);

		echo '</div>';
		echo '</div>';
	}
endif;

/**
 * Outputs the previous/next post navigation block for single posts.
 */
if ( ! function_exists( 'retropen_post_navigation' ) ) :
	function retropen_post_navigation(): void {
		$post_id   = get_the_ID();
		$cache_key = 'retropen_adjacent_' . retropen_adjacent_cache_version() . '_' . $post_id;
		$adjacent  = wp_cache_get( $cache_key, 'retropen_adjacent' );

		if ( false === $adjacent ) {
			$prev_post = get_previous_post();
			$next_post = get_next_post();
			$adjacent  = [
				'prev' => $prev_post ? (int) $prev_post->ID : 0,
				'next' => $next_post ? (int) $next_post->ID : 0,
			];
			wp_cache_set( $cache_key, $adjacent, 'retropen_adjacent', HOUR_IN_SECONDS );
		}

		$ids = array_values( array_filter( [ $adjacent['prev'], $adjacent['next'] ] ) );
		if ( empty( $ids ) ) {
			return;
		}

		$neighbours = get_posts( [
			'post__in'               => $ids,
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => count( $ids ),
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
		] );

		$by_id = [];
		foreach ( $neighbours as $neighbour ) {
			$by_id[ $neighbour->ID ] = $neighbour;
		}

		$prev = $by_id[ $adjacent['prev'] ] ?? null;
		$next = $by_id[ $adjacent['next'] ] ?? null;

		if ( ! $prev && ! $next ) {
			return;
		}

		printf(
			'<nav class="mt-8 border-t-2 border-ink pt-6" aria-label="%s">',
			esc_attr__( 'Post Navigation', 'retropen' )
		);
		echo '<div class="ornament mb-5"><span class="font-hand">' . esc_html__( 'Continue Reading', 'retropen' ) . '</span></div>';
		echo '<div class="flex flex-col sm:flex-row gap-3">';

		if ( $prev ) {
			$prev_cats = get_the_category( $prev->ID );
			$prev_meta = esc_html( get_the_date( '', $prev ) );
			if ( $prev_cats ) {
				$prev_meta .= ' &nbsp;·&nbsp; ' . esc_html( $prev_cats[0]->name );
			}
			printf(
				'<a href="%s" class="postnav-link">
					<span class="postnav-dir">' . retropen_get_icon( 'arrow-left', 'text-[9px] mr-1' ) . ' %s</span>
					<span class="postnav-title">%s</span>
					<span class="font-hand text-tan mt-1" style="font-size:11px;">%s</span>
				</a>',
				esc_url( get_permalink( $prev ) ),
				esc_html__( 'Previous Note', 'retropen' ),
				esc_html( get_the_title( $prev ) ),
				$prev_meta
			);
		}

		if ( $next ) {
			$next_cats = get_the_category( $next->ID );
			$next_meta = esc_html( get_the_date( '', $next ) );
			if ( $next_cats ) {
				$next_meta .= ' &nbsp;·&nbsp; ' . esc_html( $next_cats[0]->name );
			}
			printf(
				'<a href="%s" class="postnav-link text-right">
					<span class="postnav-dir">%s ' . retropen_get_icon( 'arrow-right', 'text-[9px] ml-1' ) . '</span>
					<span class="postnav-title">%s</span>
					<span class="font-hand text-tan mt-1" style="font-size:11px;">%s</span>
				</a>',
				esc_url( get_permalink( $next ) ),
				esc_html__( 'Next Note', 'retropen' ),
				esc_html( get_the_title( $next ) ),
				$next_meta
			);
		}

		echo '</div>';
		echo '</nav>';
	}
endif;

/**
 * Outputs the custom pagination block for archive pages.
 */
if ( ! function_exists( 'retropen_pagination' ) ) :
	function retropen_pagination(): void {
		global $wp_query;

		$total   = (int) $wp_query->max_num_pages;
		$current = max( 1, (int) get_query_var( 'paged' ) );

		if ( $total <= 1 ) {
			return;
		}

		$pages = [ 1, $total ];
		for ( $i = max( 1, $current - 2 ); $i <= min( $total, $current + 2 ); $i++ ) {
			$pages[] = $i;
		}
		$pages = array_unique( $pages );
		sort( $pages );

		echo '<div class="border-t-2 border-ink pt-6 mt-8">';
		echo '<div class="ornament mb-5"><span class="font-hand">' . esc_html__( 'Navigation', 'retropen' ) . '</span></div>';
		echo '<div class="flex flex-wrap items-center justify-center gap-1.5">';

		if ( $current > 1 ) {
			printf(
				'<a href="%s" class="pg-nav">' . retropen_get_icon( 'chevron-left', 'text-[9px]' ) . ' %s</a>',
				esc_url( get_pagenum_link( $current - 1 ) ),
				esc_html__( 'Previous', 'retropen' )
			);
		} else {
			echo '<span class="pg-nav opacity-40 select-none">' . retropen_get_icon( 'chevron-left', 'text-[9px]' ) . ' ' . esc_html__( 'Previous', 'retropen' ) . '</span>';
		}

		$prev_page = null;
		foreach ( $pages as $page ) {
			if ( null !== $prev_page && $page - $prev_page > 1 ) {
				echo '<span class="font-hand text-tan px-1 select-none">···</span>';
			}
			if ( $page === $current ) {
				printf( '<span class="pg on">%d</span>', $page );
			} else {
				printf(
					'<a href="%s" class="pg">%d</a>',
					esc_url( get_pagenum_link( $page ) ),
					$page
				);
			}
			$prev_page = $page;
		}

		if ( $current < $total ) {
			printf(
				'<a href="%s" class="pg-nav">%s ' . retropen_get_icon( 'chevron-right', 'text-[9px]' ) . '</a>',
				esc_url( get_pagenum_link( $current + 1 ) ),
				esc_html__( 'Next', 'retropen' )
			);
		} else {
			echo '<span class="pg-nav opacity-40 select-none">' . esc_html__( 'Next', 'retropen' ) . ' ' . retropen_get_icon( 'chevron-right', 'text-[9px]' ) . '</span>';
		}

		echo '</div>';

		printf(
			'<p class="text-center font-hand text-tan mt-3" style="font-size:11px;">%s</p>',
			sprintf(
				esc_html__( 'Page %1$d of %2$d &nbsp;·&nbsp; %3$s Total Dispatches Published', 'retropen' ),
				$current,
				$total,
				esc_html( number_format_i18n( (int) $wp_query->found_posts ) )
			)
		);

		echo '</div>';
	}
endif;

/**
 * Outputs a comment avatar — initial-based square matching .comment-avatar design.
 */
if ( ! function_exists( 'retropen_comment_avatar' ) ) :
	function retropen_comment_avatar( WP_Comment $comment, int $size = 42 ): void {
		$name    = $comment->comment_author ?: 'Anonymous';
		$initial = mb_strtoupper( mb_substr( $name, 0, 1, 'UTF-8' ), 'UTF-8' );

		$is_moderator = function_exists( 'retropen_user_is_moderator' )
			? retropen_user_is_moderator( (int) $comment->user_id )
			: ( (int) $comment->user_id > 0 && user_can( (int) $comment->user_id, 'moderate_comments' ) );

		$inline_style = $is_moderator
			? 'background:#2c2c2c;color:#f5e642;'
			: '';

		printf(
			'<div class="comment-avatar shrink-0" style="width:%1$dpx;height:%1$dpx;%2$s">%3$s</div>',
			$size,
			esc_attr( $inline_style ),
			esc_html( $initial )
		);
	}
endif;
