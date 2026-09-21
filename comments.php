<?php
/**
 * Comments template.
 */

if ( post_password_required() ) {
	return;
}
?>

<section id="comments" class="mt-10 border-t-2 border-ink pt-6">

	<?php if ( have_comments() ) : ?>

		<div class="section-head mb-6">
			<h2 class="font-hand text-xl font-black text-ink">
				<?php
				printf(
					esc_html( _n( '%1$s Comment', '%1$s Comments', get_comments_number(), 'retropen' ) ),
					'<span>' . esc_html( number_format_i18n( get_comments_number() ) ) . '</span>'
				);
				?>
				&nbsp;<span class="font-hand text-sm font-normal text-tan"><?php esc_html_e( 'on this note', 'retropen' ); ?></span>
			</h2>
		</div>

		<ol class="comment-list" style="list-style:none;padding:0;margin:0;">
			<?php
			wp_list_comments( [
				'style'       => 'ol',
				'short_ping'  => true,
				'avatar_size' => 0,
				'callback'    => 'retropen_comment_list_item',
				'end-callback'=> 'retropen_comment_list_item_end',
			] );
			?>
		</ol>

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
			<nav class="mt-6 flex justify-between font-hand text-tan" style="font-size:11px;" aria-label="<?php esc_attr_e( 'Comment navigation', 'retropen' ); ?>">
				<span><?php previous_comments_link( esc_html__( '← Older Comments', 'retropen' ) ); ?></span>
				<span><?php next_comments_link( esc_html__( 'Newer Comments →', 'retropen' ) ); ?></span>
			</nav>
		<?php endif; ?>

	<?php elseif ( ! comments_open() ) : ?>

		<p class="font-hand text-tan" style="font-size:11px;">
			<?php esc_html_e( 'Comments are closed on this note.', 'retropen' ); ?>
		</p>

	<?php endif; ?>

	<?php if ( comments_open() ) : ?>

		<div class="mt-10 border-t-2 border-ink pt-6">
			<?php
			$commenter = wp_get_current_commenter();

			$fields = [
				'author' =>
					'<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4"><div>'
					. '<label class="font-hand text-tan block mb-1" style="font-size:11px;" for="author">'
					. esc_html__( 'Your Name', 'retropen' )
					. ' <span class="text-brick">*</span></label>'
					. '<input id="author" name="author" type="text" required'
					. ' class="comment-field"'
					. ' placeholder="' . esc_attr__( 'Full name or pseudonym', 'retropen' ) . '"'
					. ' value="' . esc_attr( $commenter['comment_author'] ) . '"'
					. ' /></div>',

				'email'  =>
					'<div>'
					. '<label class="font-hand text-tan block mb-1" style="font-size:11px;" for="email">'
					. esc_html__( 'Email Address', 'retropen' )
					. ' <span class="text-brick">*</span></label>'
					. '<input id="email" name="email" type="email" required'
					. ' class="comment-field"'
					. ' placeholder="' . esc_attr__( 'Kept private, never published', 'retropen' ) . '"'
					. ' value="' . esc_attr( $commenter['comment_author_email'] ) . '"'
					. ' /></div></div>',

				'url'    =>
					'<div class="mb-4">'
					. '<label class="font-hand text-tan block mb-1" style="font-size:11px;" for="url">'
					. esc_html__( 'Website', 'retropen' )
					. ' <span class="text-tan/50">' . esc_html__( '(optional)', 'retropen' ) . '</span></label>'
					. '<input id="url" name="url" type="url"'
					. ' class="comment-field"'
					. ' placeholder="https://yoursite.com"'
					. ' value="' . esc_attr( $commenter['comment_author_url'] ) . '"'
					. ' /></div>',
			];

			comment_form( [
				'fields'               => $fields,
				'comment_field'        =>
					'<div class="mb-5">'
					. '<label class="font-hand text-tan block mb-1" style="font-size:11px;" for="comment">'
					. esc_html__( 'Your Comment', 'retropen' )
					. ' <span class="text-brick">*</span></label>'
					. '<textarea id="comment" name="comment" rows="7" required'
					. ' class="comment-field resize-y" style="min-height:120px;"'
					. ' placeholder="' . esc_attr__( 'Share your observations, questions, or corrections regarding this dispatch…', 'retropen' ) . '"'
					. '></textarea></div>',
				'comment_notes_before' => '',
				'comment_notes_after'  => '',
				'title_reply_before'   => '<div class="section-head mb-6"><h3 id="reply-title" class="font-hand text-lg font-black text-ink">',
				'title_reply_after'    => '</h3></div>',
				'title_reply'          => esc_html__( 'Leave a Comment', 'retropen' ),
				'title_reply_to'       => esc_html__( 'Leave a Reply to %s', 'retropen' ),
				'cancel_reply_link'    => esc_html__( 'Cancel reply', 'retropen' ),
				'submit_button'        =>
					'<button name="%1$s" type="submit" id="%2$s" class="comment-submit shrink-0">'
					. retropen_get_icon( 'feather-pointed', 'mr-2 text-xs' ) . '%4$s'
					. '</button>',
				'submit_field'         =>
					'<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">'
					. '<p class="text-xs italic text-tan leading-snug max-w-sm">'
					. esc_html__( 'All comments are reviewed prior to publication. Your email address will not be displayed. Fields marked * are required.', 'retropen' )
					. '</p>%1$s%2$s</div>',
				'label_submit'         => esc_html__( 'Submit Comment', 'retropen' ),
				'class_form'           => '',
				'id_form'              => 'commentform',
			] );
			?>
		</div>

	<?php endif; ?>

</section>
