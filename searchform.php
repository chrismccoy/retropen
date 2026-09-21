<?php
/**
 * Custom search form template.
 */

$unique_id = esc_attr( uniqid( 'search-form-' ) );
?>

<form role="search" method="get" class="flex gap-0" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr-only" for="<?php echo $unique_id; ?>">
		<?php esc_html_e( 'Search dispatches', 'retropen' ); ?>
	</label>
	<input
		type="search"
		id="<?php echo $unique_id; ?>"
		name="s"
		class="comment-field flex-1"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php esc_attr_e( 'Search dispatches…', 'retropen' ); ?>"
		autocomplete="off"
	/>
	<button type="submit" class="comment-submit shrink-0">
		<?php retropen_icon( 'magnifying-glass', 'mr-2 text-xs' ); ?><?php esc_html_e( 'Search', 'retropen' ); ?>
	</button>
</form>
