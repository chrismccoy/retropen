<?php
/**
 * About widget
 */

/**
 * Widget: About.
 *
 * Editorial about box with ornament-style heading, text body, and optional link.
 */
class Retropen_Widget_About extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'retropen_about',
			esc_html__( 'Retropen: About', 'retropen' ),
			[
				'description'                 => esc_html__( 'Editorial about box with ornament heading and optional link.', 'retropen' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Outputs the widget front-end HTML.
	 */
	public function widget( $args, $instance ): void {
		$ornament_title = ! empty( $instance['ornament_title'] )
			? $instance['ornament_title']
			: esc_html__( 'About This Gazette', 'retropen' );
		$text      = $instance['text']      ?? '';
		$link_text = $instance['link_text'] ?? '';
		$link_url  = $instance['link_url']  ?? '';

		echo $args['before_widget'];
		echo '<div class="sketch-card lined lean-l"><div class="tape tape-c"></div>';

		echo '<div class="ornament mb-3">';
		printf(
			'<span class="font-hand text-sm font-bold text-ink">%s</span>',
			esc_html( $ornament_title )
		);
		echo '</div>';

		if ( $text ) {
			printf(
				'<p class="text-sm text-ink/80 leading-relaxed" style="text-align:justify;">%s</p>',
				esc_html( $text )
			);
		}

		if ( $link_url && $link_text ) {
			echo '<div class="mt-3 pt-3 border-t border-cream">';
			printf(
				'<a href="%s" class="read-more">%s &rsaquo;</a>',
				esc_url( $link_url ),
				esc_html( $link_text )
			);
			echo '</div>';
		}

		echo '</div>';
		echo $args['after_widget'];
	}

	/**
	 * Outputs the widget settings form.
	 */
	public function form( $instance ): void {
		$ornament_title = $instance['ornament_title'] ?? esc_html__( 'About This Gazette', 'retropen' );
		$text           = $instance['text']           ?? '';
		$link_text      = $instance['link_text']      ?? '';
		$link_url       = $instance['link_url']       ?? '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'ornament_title' ) ); ?>">
				<?php esc_html_e( 'Ornament Title:', 'retropen' ); ?>
			</label>
			<input
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'ornament_title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'ornament_title' ) ); ?>"
				type="text"
				value="<?php echo esc_attr( $ornament_title ); ?>"
			/>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>">
				<?php esc_html_e( 'Body Text:', 'retropen' ); ?>
			</label>
			<textarea
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'text' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'text' ) ); ?>"
				rows="4"
			><?php echo esc_textarea( $text ); ?></textarea>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'link_text' ) ); ?>">
				<?php esc_html_e( 'Link Text (optional):', 'retropen' ); ?>
			</label>
			<input
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'link_text' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'link_text' ) ); ?>"
				type="text"
				value="<?php echo esc_attr( $link_text ); ?>"
			/>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'link_url' ) ); ?>">
				<?php esc_html_e( 'Link URL (optional):', 'retropen' ); ?>
			</label>
			<input
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'link_url' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'link_url' ) ); ?>"
				type="url"
				value="<?php echo esc_url( $link_url ); ?>"
			/>
		</p>
		<?php
	}

	/**
	 * Sanitizes and saves widget settings.
	 */
	public function update( $new_instance, $old_instance ): array {
		return [
			'ornament_title' => sanitize_text_field( $new_instance['ornament_title'] ?? '' ),
			'text'           => sanitize_textarea_field( $new_instance['text'] ?? '' ),
			'link_text'      => sanitize_text_field( $new_instance['link_text'] ?? '' ),
			'link_url'       => esc_url_raw( $new_instance['link_url'] ?? '' ),
		];
	}
}
