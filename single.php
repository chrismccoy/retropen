<?php
/**
 * Single post template.
 */

get_header();
?>

<div class="max-w-7xl mx-auto px-4 py-8 relative z-10">
	<div class="flex flex-col lg:flex-row gap-0 items-start">

		<main id="primary" class="flex-1 lg:pl-7 min-w-0">

			<?php
			while ( have_posts() ) :
				the_post();
				?>

				<?php retropen_breadcrumb(); ?>

				<?php get_template_part( 'template-parts/content', 'single' ); ?>

				<?php retropen_post_navigation(); ?>

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>

			<?php endwhile; ?>

		</main>

		<aside class="w-full lg:w-64 xl:w-72 shrink-0 lg:order-first sidebar-border lg:pr-6 pt-8 lg:pt-0 border-t lg:border-t-0 border-cream mt-8 lg:mt-0"
			aria-label="<?php esc_attr_e( 'Sidebar', 'retropen' ); ?>">
			<?php get_sidebar(); ?>
		</aside>
	</div>
</div>

<?php get_footer(); ?>
