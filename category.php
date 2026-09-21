<?php
/**
 * Category archive template.
 */

get_header();
?>

<div class="max-w-7xl mx-auto px-4 py-8 relative z-10">
	<div class="flex flex-col lg:flex-row gap-0 items-start">

		<main id="primary" class="flex-1 lg:pl-7 min-w-0">

			<div class="flex items-baseline justify-between pb-2 mb-6 border-b-2 border-ink">
				<h1 class="font-hand font-bold text-ink" style="font-size:24px;">
					<?php single_cat_title(); ?>
				</h1>
				<?php
				global $wp_query;
				$paged = max( 1, (int) get_query_var( 'paged' ) );
				$total = (int) $wp_query->found_posts;
				printf(
					'<span class="font-hand text-tan" style="font-size:14px;">%s</span>',
					esc_html(
						sprintf(
							_n( 'Page %1$d &nbsp;·&nbsp; %2$d Total Post', 'Page %1$d &nbsp;·&nbsp; %2$d Total Posts', $total, 'retropen' ),
							$paged,
							$total
						)
					)
				);
				?>
			</div>

			<?php
			$cat_description = category_description();
			if ( $cat_description ) :
				?>
				<div class="border-t border-b border-ink/20 py-2 mb-6">
					<div class="font-hand italic text-base text-ink/70">
						<?php echo wp_kses_post( $cat_description ); ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( have_posts() ) : ?>

				<?php
				$has_rendered  = false;
				$separator_idx = 0;

				while ( have_posts() ) :
					the_post();

					if ( is_sticky() ) {
						get_template_part( 'template-parts/content', 'lead' );
					} else {
						if ( $has_rendered ) {
							echo retropen_post_separator( $separator_idx );
							$separator_idx++;
						}
						get_template_part( 'template-parts/content' );
					}

					$has_rendered = true;

				endwhile;
				?>

				<?php retropen_pagination(); ?>

			<?php else : ?>

				<?php get_template_part( 'template-parts/content', 'none' ); ?>

			<?php endif; ?>

		</main>

		<aside class="w-full lg:w-64 xl:w-72 shrink-0 lg:order-first sidebar-border lg:pr-6 pt-8 lg:pt-0 border-t lg:border-t-0 border-cream mt-8 lg:mt-0"
			aria-label="<?php esc_attr_e( 'Sidebar', 'retropen' ); ?>">
			<?php get_sidebar(); ?>
		</aside>
	</div>
</div>

<?php get_footer(); ?>
