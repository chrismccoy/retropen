<?php
/**
 * Single post content template part.
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

	<header class="mb-6">

		<div class="mb-2">
			<?php retropen_category_link(); ?>
		</div>

		<h1 class="font-hand font-black text-ink leading-tight mb-4" style="font-size: clamp(1.8rem, 4vw, 3rem);">
			<?php the_title(); ?>
		</h1>

		<?php retropen_post_meta( true ); ?>

		<?php if ( has_excerpt() ) : ?>
		<div class="border-t border-b border-ink/20 py-2 mb-5">
			<p class="font-hand italic text-base text-ink/70">
				<em><?php echo esc_html( get_the_excerpt() ); ?></em>
			</p>
		</div>
		<?php endif; ?>

	</header>

	<?php if ( get_theme_mod( 'retropen_single_featured_image', true ) ) : ?>
		<?php if ( has_post_thumbnail() ) : ?>
		<figure class="mb-6">
			<?php the_post_thumbnail( 'retropen-lead', [
				'class'         => 'w-full object-cover',
				'fetchpriority' => 'high',
				'alt'           => '',
				'style'         => 'height:340px;',
			] ); ?>
			<?php
			$caption = get_the_post_thumbnail_caption();
			if ( $caption ) :
			?>
			<figcaption class="text-xs italic text-tan mt-2 px-0.5 leading-snug border-b border-cream pb-2">
				<?php echo esc_html( $caption ); ?>
			</figcaption>
			<?php endif; ?>
		</figure>
		<?php elseif ( get_theme_mod( 'retropen_show_placeholder', true ) ) : ?>
		<figure class="mb-6">
			<div class="photo-ph w-full" style="height:340px;">
				<?php retropen_icon( 'image', 'text-5xl' ); ?>
			</div>
		</figure>
		<?php endif; ?>
	<?php endif; ?>

	<div class="prose-body">
		<?php the_content(); ?>
	</div>

	<footer class="border-t-2 border-ink mt-8 pt-5">

		<div class="flex flex-wrap items-start justify-between gap-4">

			<?php
			$tags = get_the_tags();
			if ( $tags ) :
			?>
			<div>
				<p class="font-hand text-tan mb-2" style="font-size:11px;"><?php esc_html_e( 'Filed Under', 'retropen' ); ?></p>
				<div class="flex flex-wrap gap-1.5">
					<?php foreach ( $tags as $tag ) {
						printf(
							'<a href="%s" class="tag-chip">%s</a>',
							esc_url( get_tag_link( $tag->term_id ) ),
							esc_html( $tag->name )
						);
					} ?>
				</div>
			</div>
			<?php endif; ?>

			<div class="ml-auto">
				<?php retropen_share_links(); ?>
			</div>

		</div>

		<?php retropen_author_bio(); ?>

	</footer>

</article>
