<?php
/**
 * Site footer template.
 */
?>

<footer class="bg-ink text-paper mt-16 relative z-10">

	<div class="footer-tape"></div>

	<div class="border-b border-paper/10 py-8">
		<div class="max-w-7xl mx-auto px-4">

			<div class="text-center mb-6 pb-6" style="border-bottom:1px dashed rgba(253,250,244,0.15);">
				<p class="font-hand text-paper/30 mb-1" style="font-size:12px;letter-spacing:0.18em;">
					<?php echo esc_html( retropen_get_setting( 'retropen_footer_eyebrow' ) ); ?>
				</p>
				<h2 class="font-hand font-black text-paper leading-none text-3xl" style="transform:rotate(-0.35deg);display:inline-block;">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-gold transition-colors">
						<?php bloginfo( 'name' ); ?>
					</a>
				</h2>
				<p class="font-hand text-paper/40 mt-1" style="font-size:13px;letter-spacing:0.08em;">
					<?php echo wp_kses_post( retropen_get_setting( 'retropen_footer_tagline' ) ); ?>
				</p>
			</div>

			<div class="grid grid-cols-1 md:grid-cols-3 gap-8">

				<div>
					<h4 class="font-hand font-bold text-gold mb-3" style="font-size:19px;">
						<?php echo esc_html( retropen_get_setting( 'retropen_footer_about_title' ) ); ?>
					</h4>
					<p class="text-xs text-paper/50 leading-relaxed">
						<?php echo esc_html( retropen_get_setting( 'retropen_footer_about' ) ); ?>
					</p>
				</div>

				<div>
					<h4 class="font-hand font-bold text-gold mb-3" style="font-size:19px;">
						<?php echo esc_html( retropen_get_setting( 'retropen_footer_sections_title' ) ); ?>
					</h4>
					<?php
					wp_nav_menu( [
						'theme_location'  => 'footer',
						'container'       => false,
						'menu_class'      => 'footer-nav space-y-1.5',
						'depth'           => 1,
						'link_before'     => '',
						'link_after'      => '',
						'fallback_cb'     => false,
					] );
					?>
				</div>

				<?php if ( get_theme_mod( 'retropen_show_printed_on', true ) ) : ?>
				<div>
					<h4 class="font-hand font-bold text-gold mb-3" style="font-size:19px;">
						<?php echo esc_html( retropen_get_setting( 'retropen_printed_on_title' ) ); ?>
					</h4>
					<div class="flex flex-wrap gap-2">
						<?php
						foreach ( [ 'retropen_printed_on_1', 'retropen_printed_on_2', 'retropen_printed_on_3' ] as $setting ) :
							$item = retropen_get_setting( $setting );
							if ( $item ) :
						?>
						<span class="tag-chip" style="background:transparent;border-color:rgba(253,250,244,0.22);color:rgba(253,250,244,0.4);font-size:13px;"><?php echo esc_html( $item ); ?></span>
						<?php
							endif;
						endforeach;
						?>
					</div>
				</div>
				<?php endif; ?>

			</div>
		</div>
	</div>

	<div class="max-w-7xl mx-auto px-4 py-4 flex flex-col sm:flex-row justify-between items-center gap-2">
		<p class="font-hand text-paper/25" style="font-size:13px;">
			<?php echo wp_kses_post( retropen_get_setting( 'retropen_colophon_left' ) ); ?>
		</p>
		<p class="font-hand text-paper/25" style="font-size:13px;">
			<?php echo wp_kses_post( retropen_get_setting( 'retropen_colophon_right' ) ); ?>
		</p>
	</div>

</footer>

<?php wp_footer(); ?>
</body>
</html>
