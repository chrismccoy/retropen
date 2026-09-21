<?php
/**
 * No results / empty state template part.
 */
?>
<section class="py-8">
	<div class="rule-double mb-8"></div>

	<div class="text-center mb-10">
		<p class="font-hand text-tan mb-3" style="font-size:11px;letter-spacing:0.3em;">
			<?php esc_html_e( 'Nothing to Report', 'retropen' ); ?>
		</p>

		<?php if ( is_search() ) : ?>
			<h2 class="font-hand font-black text-ink leading-tight mb-4" style="font-size: clamp(1.6rem, 4vw, 2.8rem);">
				<?php esc_html_e( 'No Dispatches Found', 'retropen' ); ?>
			</h2>
			<p class="text-[0.95rem] leading-relaxed text-ink/80">
				<?php
				printf(
					esc_html__( 'Your search for %s returned no results. Please try different keywords or browse the archive.', 'retropen' ),
					'<em>' . esc_html( get_search_query() ) . '</em>'
				);
				?>
			</p>
		<?php else : ?>
			<h2 class="font-hand font-black text-ink leading-tight mb-4" style="font-size: clamp(1.6rem, 4vw, 2.8rem);">
				<?php esc_html_e( 'The Archive Is Empty', 'retropen' ); ?>
			</h2>
			<p class="text-[0.95rem] leading-relaxed text-ink/80">
				<?php esc_html_e( 'No dispatches have been filed in this section yet. Try searching the archive or browsing another category.', 'retropen' ); ?>
			</p>
		<?php endif; ?>
	</div>

	<div class="rule-thin mb-8"></div>

	<div class="max-w-xl mx-auto mb-8">
		<div class="section-head mb-4">
			<h3 class="font-hand text-base font-bold text-ink">
				<?php esc_html_e( 'Search the Archive', 'retropen' ); ?>
			</h3>
		</div>
		<?php get_search_form(); ?>
	</div>

	<div class="ornament my-8">❧</div>

	<div class="rule-double"></div>
</section>
