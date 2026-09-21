<?php
/**
 * Topics widget
 */

/**
 * Widget: Topics.
 *
 * Displays post tags as .tag-chip links in a flex-wrap cloud.
 */
class Retropen_Widget_Topics extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'retropen_topics',
			esc_html__( 'Retropen: Topics', 'retropen' ),
			[
				'description'                 => esc_html__( 'Post tags displayed as chip links.', 'retropen' ),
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
			: esc_html__( 'Topics', 'retropen' );
		$number = ! empty( $instance['number'] ) ? (int) $instance['number'] : 30;

		$tags = get_tags( [
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => $number,
			'hide_empty' => true,
		] );

		if ( ! $tags || is_wp_error( $tags ) ) {
			return;
		}

		echo $args['before_widget'];
		echo '<div class="sketch-card lean-r"><div class="tape tape-pink"></div>';
		echo $args['before_title'] . esc_html( $title ) . $args['after_title'];

		echo '<div class="flex flex-wrap gap-1.5">';
		foreach ( $tags as $tag ) {
			printf(
				'<a href="%s" class="tag-chip">%s</a>',
				esc_url( get_tag_link( $tag->term_id ) ),
				esc_html( $tag->name )
			);
		}
		echo '</div>';
		echo '</div>'; // .sketch-card

		echo $args['after_widget'];
	}

	/**
	 * Outputs the widget settings form.
	 */
	public function form( $instance ): void {
		$title  = $instance['title']  ?? esc_html__( 'Topics', 'retropen' );
		$number = $instance['number'] ?? 30;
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
				<?php esc_html_e( 'Max tags to show:', 'retropen' ); ?>
			</label>
			<input
				class="tiny-text"
				id="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>"
				type="number"
				min="1"
				max="100"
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
			'number' => absint( $new_instance['number'] ?? 30 ),
		];
	}
}

