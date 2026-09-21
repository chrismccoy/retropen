<?php

/**
 * Renders a single comment list item.
 */
function retropen_comment_list_item( WP_Comment $comment, array $args, int $depth ): void {
	$is_moderator = retropen_user_is_moderator( (int) $comment->user_id );

	$li_classes = 'comment-block';
	if ( $depth > 0 ) {
		$li_classes = 'comment-block depth-' . $depth;
	}
	?>
	<li id="comment-<?php comment_ID(); ?>" <?php comment_class( $li_classes, $comment ); ?>>
		<div class="flex gap-3 items-start">

			<?php retropen_comment_avatar( $comment, 42 ); ?>

			<div class="flex-1 min-w-0">
				<div class="flex flex-wrap items-baseline gap-x-3 mb-2">
					<span class="font-hand font-bold text-ink text-sm">
						<?php echo esc_html( $comment->comment_author ); ?>
					</span>

					<?php if ( $is_moderator ) : ?>
						<span class="badge-admin ml-1.5"><?php esc_html_e( 'Staff', 'retropen' ); ?></span>
					<?php endif; ?>

					<time class="font-hand text-tan" style="font-size:11px;" datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
						<?php
						printf(
							esc_html_x( '%1$s at %2$s', 'comment date and time', 'retropen' ),
							esc_html( get_comment_date( '', $comment ) ),
							esc_html( get_comment_time( '', false, false, $comment ) )
						);
						?>
					</time>

					<?php
					comment_reply_link(
						array_merge(
							$args,
							[
								'reply_text' => esc_html__( 'Reply &rsaquo;', 'retropen' ),
								'depth'      => $depth,
								'max_depth'  => $args['max_depth'] ?? get_option( 'thread_comments_depth' ),
								'before'     => '<span class="ml-auto">',
								'after'      => '</span>',
								'class'      => 'reply-link',
							]
						),
						$comment->comment_ID,
						get_the_ID()
					);
					?>
				</div>

				<?php if ( '0' === $comment->comment_approved ) : ?>
					<p class="font-hand text-tan italic mb-2" style="font-size:11px;">
						<?php esc_html_e( 'Your comment is awaiting moderation.', 'retropen' ); ?>
					</p>
				<?php endif; ?>

				<div class="text-sm leading-relaxed text-ink/85">
					<?php comment_text( $comment ); ?>
				</div>
			</div>

		</div>
	<?php
}

/**
 * Closes the nested comment list wrapper for child comments.
 */
function retropen_comment_list_item_end( WP_Comment $comment, array $args, int $depth ): void {
	echo '</li>';
}

/**
 * Primes the user cache for every registered commenter on the post.
 */
function retropen_prime_comment_user_caches( array $comments ): array {
	$user_ids = [];

	foreach ( $comments as $comment ) {
		$user_id = (int) $comment->user_id;
		if ( $user_id > 0 ) {
			$user_ids[ $user_id ] = true;
		}
	}

	if ( $user_ids ) {
		cache_users( array_keys( $user_ids ) );
	}

	return $comments;
}
add_filter( 'comments_array', 'retropen_prime_comment_user_caches' );

/**
 * Returns whether the given user has comment-moderation rights, cached per
 * request so threads with many comments do not re-evaluate caps each call.
 */
function retropen_user_is_moderator( int $user_id ): bool {
	static $cache = [];

	if ( $user_id <= 0 ) {
		return false;
	}
	if ( isset( $cache[ $user_id ] ) ) {
		return $cache[ $user_id ];
	}
	return $cache[ $user_id ] = user_can( $user_id, 'moderate_comments' );
}
