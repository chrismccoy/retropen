<?php
/**
 * Lead story post card template part.
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'mb-8' ); ?>>
<div class="sketch-card lean-r"><div class="tape tape-blue" style="left:36px;"></div>
	<div class="mb-2">
		<?php retropen_category_link(); ?>
	</div>

	<h2 class="post-title font-hand font-black leading-tight mb-3" style="font-size: clamp(1.6rem, 3vw, 2.5rem);">
		<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
	</h2>

	<?php retropen_post_meta( false ); ?>

	<figure class="mb-4">
		<?php if ( has_post_thumbnail() ) : ?>
			<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php the_post_thumbnail( 'retropen-lead', [
					'class'           => 'lead-img object-cover w-full',
					'fetchpriority'   => 'high',
					'alt'             => '',
				] ); ?>
			</a>
		<?php elseif ( get_theme_mod( 'retropen_show_placeholder', true ) ) : ?>
			<a href="<?php the_permalink(); ?>" class="photo-ph lead-img" tabindex="-1" aria-hidden="true">
				<?php retropen_icon( 'image', 'text-4xl' ); ?>
			</a>
		<?php endif; ?>
		<?php
		$caption = get_the_post_thumbnail_caption();
		if ( $caption ) :
		?>
		<figcaption class="text-xs italic text-tan mt-1.5 px-0.5 leading-snug">
			<?php echo esc_html( $caption ); ?>
		</figcaption>
		<?php endif; ?>
	</figure>

	<p class="text-[0.95rem] leading-relaxed text-ink/90 mb-4" style="text-align: justify;">
		<?php echo esc_html( get_the_excerpt() ); ?>
	</p>

	<div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-cream">
		<?php retropen_tag_chips(); ?>
		<a href="<?php the_permalink(); ?>" class="read-more">
			<?php esc_html_e( 'Continue Reading', 'retropen' ); ?> &rsaquo;
		</a>
	</div>

</div>
</article>
