<?php
/**
 * Admin meta boxes and user profile fields.
 */

/**
 * Registers the View Counter meta box on the post editing screen.
 */
function retropen_register_view_meta_box(): void {
	add_meta_box(
		'retropen_view_count',
		esc_html__( 'View Count', 'retropen' ),
		'retropen_view_meta_box_html',
		'post',
		'side',
		'low'
	);
}

add_action( 'add_meta_boxes', 'retropen_register_view_meta_box' );

/**
 * Renders the View Counter meta box content.
 */
function retropen_view_meta_box_html( WP_Post $post ): void {
	$views = retropen_get_view_count( $post->ID );

	printf(
		'<p><strong>%s</strong> %s</p>',
		esc_html( number_format_i18n( $views ) ),
		esc_html(
			_n( 'total view recorded by the theme.', 'total views recorded by the theme.', $views, 'retropen' )
		)
	);
	echo '<p class="description">'
		. esc_html__( 'Counter increments once per page load on the single post front end. Reset by clearing the _retropen_views post meta.', 'retropen' )
		. '</p>';
}

/**
 * Adds the Job Title field to the user profile and user-edit screens.
 */
function retropen_user_profile_fields( WP_User $user ): void {
	$job_title = get_user_meta( $user->ID, 'retropen_job_title', true );
	?>
	<h3><?php esc_html_e( 'Retropen Theme', 'retropen' ); ?></h3>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">
				<label for="retropen_job_title">
					<?php esc_html_e( 'Job Title / Byline', 'retropen' ); ?>
				</label>
			</th>
			<td>
				<input
					type="text"
					id="retropen_job_title"
					name="retropen_job_title"
					class="regular-text"
					value="<?php echo esc_attr( $job_title ); ?>"
				/>
				<p class="description">
					<?php esc_html_e( 'Displayed beneath the author name in the post author bio block. Example: Senior Correspondent · WordPress & Development', 'retropen' ); ?>
				</p>
			</td>
		</tr>
	</table>
	<?php
}

add_action( 'show_user_profile', 'retropen_user_profile_fields' );
add_action( 'edit_user_profile', 'retropen_user_profile_fields' );

/**
 * Saves the Job Title field when the user profile form is submitted.
 */
function retropen_save_user_profile_fields( int $user_id ): void {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}

	if ( ! isset( $_POST['retropen_job_title'] ) ) {
		return;
	}

	update_user_meta(
		$user_id,
		'retropen_job_title',
		sanitize_text_field( wp_unslash( $_POST['retropen_job_title'] ) )
	);
}

add_action( 'personal_options_update', 'retropen_save_user_profile_fields' );
add_action( 'edit_user_profile_update', 'retropen_save_user_profile_fields' );
