<?php
/**
 * Static page content template part.
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

	<header class="mb-6 pb-2 border-b-2 border-ink">
		<h1 class="font-hand font-black text-ink leading-tight" style="font-size: clamp(1.8rem, 4vw, 3rem);">
			<?php the_title(); ?>
		</h1>
	</header>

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
	<?php endif; ?>

	<div class="prose-body">
		<?php
		the_content();
		wp_link_pages( [
			'before'      => '<div class="flex items-center gap-2 mt-6 pt-4 border-t border-cream"><p class="font-hand text-tan" style="font-size:11px;">' . esc_html__( 'Pages:', 'retropen' ) . '</p>',
			'after'       => '</div>',
			'link_before' => '<span class="pg">',
			'link_after'  => '</span>',
		] );
		?>
	</div>

</article>
