<?php
/**
 * Recent widget
 */

/**
 * Widget: Recent Dispatches.
 *
 * Displays a list of recent posts with a 60×60 thumbnail, title link, and date.
 */
class Retropen_Widget_Recent_Dispatches extends WP_Widget {

	/**
	 * Constructor — sets up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'retropen_recent_dispatches',
			esc_html__( 'Retropen: Recent Dispatches', 'retropen' ),
			[
				'description'                 => esc_html__( 'Recent posts with thumbnail, title, and date.', 'retropen' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Outputs the widget front-end HTML.
	 */
	public function widget( $args, $instance ): void {
		$title  = ! empty( $instance['title'] )
			? apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base )
			: esc_html__( 'Recent Dispatches', 'retropen' );
		$number = ! empty( $instance['number'] ) ? (int) $instance['number'] : 5;

		$query = new WP_Query( [
			'posts_per_page'         => $number,
			'no_found_rows'          => true,
			'post_status'            => 'publish',
			'update_post_term_cache' => false,
			'ignore_sticky_posts'    => true,
		] );

		if ( ! $query->have_posts() ) {
			return;
		}

		echo $args['before_widget'];
		echo '<div class="sketch-card lean-r"><div class="tape"></div>';
		echo $args['before_title'] . esc_html( $title ) . $args['after_title'];

		echo '<div>';
		while ( $query->have_posts() ) {
			$query->the_post();
			echo '<div class="recent-item flex gap-3">';

			echo '<a href="' . esc_url( get_permalink() ) . '" class="shrink-0" tabindex="-1" aria-hidden="true">';
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'retropen-sidebar', [
					'class'   => 'w-[60px] h-[60px] object-cover',
					'loading' => 'lazy',
					'alt'     => '',
				] );
			} elseif ( get_theme_mod( 'retropen_show_placeholder', true ) ) {
				echo '<div class="photo-ph shrink-0 w-[60px] h-[60px]">'
					. retropen_get_icon( 'image', 'text-lg' )
					. '</div>';
			}
			echo '</a>';

			echo '<div class="min-w-0">';
			printf(
				'<a href="%s" class="font-hand font-bold text-ink hover:text-brick transition-colors leading-snug block mb-0.5" style="font-size:16px;">%s</a>',
				esc_url( get_permalink() ),
				esc_html( get_the_title() )
			);
			printf(
				'<span class="font-hand text-tan" style="font-size:13px;">%s</span>',
				esc_html( get_the_date() )
			);
			echo '</div>';

			echo '</div>';
		}
		echo '</div>';
		echo '</div>';

		wp_reset_postdata();
		echo $args['after_widget'];
	}

	/**
	 * Outputs the widget settings form in wp-admin.
	 */
	public function form( $instance ): void {
		$title  = $instance['title']  ?? esc_html__( 'Recent Dispatches', 'retropen' );
		$number = $instance['number'] ?? 5;
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
				<?php esc_html_e( 'Title:', 'retropen' ); ?>
			</label>
			<input
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				type="text"
				value="<?php echo esc_attr( $title ); ?>"
			/>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>">
				<?php esc_html_e( 'Number of posts:', 'retropen' ); ?>
			</label>
			<input
				class="tiny-text"
				id="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>"
				type="number"
				min="1"
				max="20"
				value="<?php echo absint( $number ); ?>"
			/>
		</p>
		<?php
	}

	/**
	 * Sanitizes and saves widget settings.
	 */
	public function update( $new_instance, $old_instance ): array {
		return [
			'title'  => sanitize_text_field( $new_instance['title'] ?? '' ),
			'number' => absint( $new_instance['number'] ?? 5 ),
		];
	}
}
