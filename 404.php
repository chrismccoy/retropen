<?php
/**
 * 404 Not Found template.
 */

get_header();
?>

<div class="max-w-7xl mx-auto px-4 py-16 relative z-10">
	<main id="primary" class="max-w-2xl mx-auto">

		<div class="rule-double mb-8"></div>

		<div class="text-center mb-10">
			<p class="font-hand text-tan mb-3" style="font-size:11px;letter-spacing:0.3em;">
				<?php esc_html_e( 'Page Not Found', 'retropen' ); ?>
			</p>
			<h1 class="font-hand font-black text-ink leading-tight mb-4" style="font-size: clamp(2rem, 5vw, 3.5rem);">
				<?php esc_html_e( 'Lost in the Archive', 'retropen' ); ?>
			</h1>
			<p class="text-[0.95rem] leading-relaxed text-ink/80">
				<?php esc_html_e( 'The dispatch you are looking for does not appear to be in our archive. It may have been moved, renamed, or removed entirely. Use the search field below to locate it, or browse the sections listed beneath.', 'retropen' ); ?>
			</p>
		</div>

		<div class="rule-thin mb-8"></div>

		<div class="mb-10">
			<div class="section-head mb-4">
				<h2 class="font-hand text-base font-bold text-ink">
					<?php esc_html_e( 'Search the Archive', 'retropen' ); ?>
				</h2>
			</div>
			<?php get_search_form(); ?>
		</div>

		<div class="ornament my-8">❧</div>

		<?php
		$recent = new WP_Query( [
			'posts_per_page'         => 5,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		] );
		if ( $recent->have_posts() ) :
		?>
		<div class="mb-10">
			<div class="section-head mb-4">
				<h2 class="font-hand text-base font-bold text-ink">
					<?php esc_html_e( 'Recent Dispatches', 'retropen' ); ?>
				</h2>
			</div>
			<div>
				<?php while ( $recent->have_posts() ) : $recent->the_post(); ?>
				<div class="recent-item flex gap-3">
					<?php if ( has_post_thumbnail() ) : ?>
						<a href="<?php the_permalink(); ?>" class="shrink-0" tabindex="-1" aria-hidden="true">
							<?php the_post_thumbnail( 'retropen-sidebar', [
								'class'   => 'w-[60px] h-[60px] object-cover',
								'loading' => 'lazy',
								'alt'     => '',
							] ); ?>
						</a>
					<?php endif; ?>
					<div class="min-w-0">
						<a href="<?php the_permalink(); ?>" class="font-hand text-sm font-bold text-ink hover:text-brick transition-colors leading-snug block mb-0.5">
							<?php the_title(); ?>
						</a>
						<span class="font-hand text-tan" style="font-size:11px;"><?php echo esc_html( get_the_date() ); ?></span>
					</div>
				</div>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
		</div>
		<?php endif; ?>

		<?php
		$categories = get_categories( [ 'orderby' => 'count', 'order' => 'DESC', 'number' => 12, 'hide_empty' => true ] );
		if ( $categories ) :
		?>
		<div class="mb-10">
			<div class="section-head mb-4">
				<h2 class="font-hand text-base font-bold text-ink">
					<?php esc_html_e( 'Browse by Section', 'retropen' ); ?>
				</h2>
			</div>
			<div class="flex flex-wrap gap-1.5">
				<?php foreach ( $categories as $cat ) : ?>
				<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="tag-chip">
					<?php echo esc_html( $cat->name ); ?>
				</a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>

		<div class="rule-double mt-8"></div>

	</main>
</div>

<?php get_footer(); ?>
