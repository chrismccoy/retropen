<?php
/**
 * Standard archive post card template part.
 */

global $retropen_card_idx;

if ( ! isset( $retropen_card_idx ) ) {
	$retropen_card_idx = 0;
}

$tape_variants = [
	[ 'lean' => 'lean-r', 'tape' => 'tape' ],
	[ 'lean' => 'lean-l', 'tape' => 'tape tape-blue tape-r' ],
	[ 'lean' => 'lean-r', 'tape' => 'tape tape-pink tape-c' ],
	[ 'lean' => 'lean-l', 'tape' => 'tape tape-r' ],
	[ 'lean' => 'lean-r', 'tape' => 'tape tape-blue' ],
	[ 'lean' => 'lean-l', 'tape' => 'tape tape-pink tape-c' ],
];

$tv = $tape_variants[ $retropen_card_idx % 6 ];
$retropen_card_idx++;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'mb-8' ); ?>>
	<div class="sketch-card <?php echo esc_attr( $tv['lean'] ); ?> flex flex-col sm:flex-row gap-5"><div class="<?php echo esc_attr( $tv['tape'] ); ?>"></div>

		<figure class="shrink-0 self-stretch">
			<?php if ( has_post_thumbnail() ) : ?>
				<a href="<?php the_permalink(); ?>" class="block h-full" tabindex="-1" aria-hidden="true">
					<?php the_post_thumbnail( 'retropen-thumb', [
						'class'   => 'thumb-img object-cover',
						'loading' => 'lazy',
						'alt'     => '',
					] ); ?>
				</a>
			<?php elseif ( get_theme_mod( 'retropen_show_placeholder', true ) ) : ?>
				<a href="<?php the_permalink(); ?>" class="photo-ph thumb-img" tabindex="-1" aria-hidden="true">
					<?php retropen_icon( 'image', 'text-2xl' ); ?>
				</a>
			<?php endif; ?>
			<?php
			$caption = get_the_post_thumbnail_caption();
			if ( $caption ) :
			?>
			<figcaption class="text-[10px] italic text-tan mt-1 leading-snug hidden sm:block max-w-[11rem]">
				<?php echo esc_html( $caption ); ?>
			</figcaption>
			<?php endif; ?>
		</figure>

		<div class="flex-1 min-w-0">

			<div class="mb-1.5">
				<?php retropen_category_link(); ?>
			</div>

			<h2 class="post-title font-hand text-2xl font-black leading-tight mb-2">
				<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
			</h2>

			<?php retropen_post_meta( false ); ?>

			<p class="text-sm leading-relaxed text-ink/90 mb-3" style="text-align: justify;">
				<?php echo esc_html( get_the_excerpt() ); ?>
			</p>

			<div class="flex flex-wrap items-center gap-3 pt-3 border-t border-cream">
				<div class="flex items-center gap-1.5 flex-wrap">
					<?php retropen_tag_chips(); ?>
				</div>
				<a href="<?php the_permalink(); ?>" class="read-more ml-auto">
					<?php esc_html_e( 'Continue Reading', 'retropen' ); ?> &rsaquo;
				</a>
			</div>

		</div>
	</div>
</article>
