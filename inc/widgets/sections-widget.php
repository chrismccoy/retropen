<?php
/**
 * Sections widget
 */

/**
 * Widget: Sections.
 *
 * Displays all categories as .cat-row items with a folder icon and post count.
 */
class Retropen_Widget_Sections extends WP_Widget {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'retropen_sections',
			esc_html__( 'Retropen: Sections', 'retropen' ),
			[
				'description'                 => esc_html__( 'Category list with folder icon and post count.', 'retropen' ),
				'customize_selective_refresh' => true,
			]
		);
	}

	/**
	 * Outputs the widget front-end HTML.
	 */
	public function widget( $args, $instance ): void {
		$title       = ! empty( $instance['title'] )
			? apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base )
			: esc_html__( 'Sections', 'retropen' );
		$show_empty  = ! empty( $instance['show_empty'] );
		$number      = ! empty( $instance['number'] ) ? (int) $instance['number'] : 50;

		$categories = get_categories( [
			'orderby'    => 'name',
			'order'      => 'ASC',
			'hide_empty' => ! $show_empty,
			'number'     => $number,
		] );

		if ( ! $categories ) {
			return;
		}

		echo $args['before_widget'];
		echo '<div class="sketch-card lean-l"><div class="tape tape-blue tape-r"></div>';
		echo $args['before_title'] . esc_html( $title ) . $args['after_title'];

		echo '<div>';
		foreach ( $categories as $category ) {
			printf(
				'<div class="cat-row">'
				. '<a href="%s">' . retropen_get_icon( 'folder', 'text-tan text-[10px]' ) . '%s</a>'
				. '<span class="count">(%d)</span>'
				. '</div>',
				esc_url( get_category_link( $category->term_id ) ),
				esc_html( $category->name ),
				(int) $category->count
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
		$title      = $instance['title']      ?? esc_html__( 'Sections', 'retropen' );
		$show_empty = $instance['show_empty'] ?? false;
		$number     = $instance['number']     ?? 50;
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
				<?php esc_html_e( 'Max categories to show:', 'retropen' ); ?>
			</label>
			<input
				class="tiny-text"
				id="<?php echo esc_attr( $this->get_field_id( 'number' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'number' ) ); ?>"
				type="number"
				min="1"
				max="200"
				value="<?php echo absint( $number ); ?>"
			/>
		</p>
		<p>
			<input
				type="checkbox"
				id="<?php echo esc_attr( $this->get_field_id( 'show_empty' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'show_empty' ) ); ?>"
				<?php checked( $show_empty ); ?>
			/>
			<label for="<?php echo esc_attr( $this->get_field_id( 'show_empty' ) ); ?>">
				<?php esc_html_e( 'Show empty categories', 'retropen' ); ?>
			</label>
		</p>
		<?php
	}

	/**
	 * Sanitizes and saves widget settings.
	 */
	public function update( $new_instance, $old_instance ): array {
		return [
			'title'      => sanitize_text_field( $new_instance['title'] ?? '' ),
			'show_empty' => ! empty( $new_instance['show_empty'] ),
			'number'     => absint( $new_instance['number'] ?? 50 ),
		];
	}
}

