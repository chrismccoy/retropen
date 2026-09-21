<?php
/**
 * Header Template
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'min-h-screen' ); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#primary"><?php esc_html_e( 'Skip to content', 'retropen' ); ?></a>

<header class="bg-paper relative z-10">

	<div style="border-bottom:1px dashed #ccc8b4;">
		<div class="max-w-7xl mx-auto px-4 py-1.5 flex justify-between items-center">
			<span class="font-hand text-tan" style="font-size:16px;transform:rotate(-0.4deg);display:inline-block;">
				<?php echo wp_kses_post( retropen_get_setting( 'retropen_strip_left' ) ); ?>
			</span>
			<span class="font-hand text-tan hidden md:block" style="font-size:16px;">
				<?php echo wp_kses_post( retropen_get_setting( 'retropen_strip_center' ) ); ?>
			</span>
			<span class="font-hand text-tan" style="font-size:14px;transform:rotate(0.4deg);display:inline-block;">
				<?php echo esc_html( retropen_get_setting( 'retropen_strip_right' ) ); ?>
			</span>
		</div>
	</div>

	<div class="max-w-7xl mx-auto px-4 pt-5 pb-4 text-center">
		<div class="rule-double mb-4"></div>

		<p class="font-hand text-tan mb-1" style="font-size:15px;letter-spacing:0.15em;">
			<?php echo esc_html( retropen_get_setting( 'retropen_eyebrow' ) ); ?>
		</p>

		<?php if ( has_custom_logo() && is_singular() ) : ?>
			<div class="mb-1">
				<?php the_custom_logo(); ?>
			</div>
		<?php elseif ( has_custom_logo() ) : ?>
			<h1 class="mb-1">
				<?php the_custom_logo(); ?>
			</h1>
		<?php elseif ( is_singular() ) : ?>
			<p class="font-hand font-black text-ink leading-none mb-1 text-masthead" style="transform:rotate(-0.4deg);display:inline-block;">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-brick transition-colors">
					<?php bloginfo( 'name' ); ?>
				</a>
			</p>
		<?php else : ?>
			<h1 class="font-hand font-black text-ink leading-none mb-1 text-masthead" style="transform:rotate(-0.4deg);display:inline-block;">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-brick transition-colors">
					<?php bloginfo( 'name' ); ?>
				</a>
			</h1>
		<?php endif; ?>

		<div class="flex items-center justify-center gap-3 mb-3">
			<span class="flex-1 border-t border-ink/30 max-w-[80px]"></span>
			<p class="font-hand text-tan" style="font-size:16px;letter-spacing:0.08em;">
				<?php echo wp_kses_post( retropen_get_setting( 'retropen_tagline_strip' ) ); ?>
			</p>
			<span class="flex-1 border-t border-ink/30 max-w-[80px]"></span>
		</div>

		<div class="rule-double"></div>
	</div>

</header>

<nav class="sticky-nav bg-paper" style="border-bottom:3px solid #2c2c2c;" aria-label="<?php esc_attr_e( 'Primary', 'retropen' ); ?>">
	<div class="max-w-7xl mx-auto px-4">
		<div style="display:flex;align-items:flex-end;flex-wrap:wrap;gap:2px;padding-top:8px;">
			<?php
			wp_nav_menu( [
				'theme_location' => 'primary',
				'container'      => false,
				'items_wrap'     => '%3$s',
				'walker'         => new Retropen_Walker_Primary_Nav(),
				'fallback_cb'    => 'retropen_primary_nav_fallback',
			] );
			?>
		</div>
	</div>
</nav>
