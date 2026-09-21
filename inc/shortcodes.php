<?php
/**
 * Theme shortcodes.
 */

/**
 * Renders the [retropen_code] shortcode.
 */
function retropen_code_shortcode( array $atts, ?string $content = null ): string {
	if ( wp_script_is( 'retropen-prism', 'registered' ) ) {
		wp_enqueue_script( 'retropen-prism' );
	}

	$atts = shortcode_atts(
		[
			'lang'    => 'php',
			'caption' => '',
			'label'   => '',
		],
		$atts,
		'retropen_code'
	);

	$lang    = sanitize_key( $atts['lang'] );
	$caption = sanitize_text_field( $atts['caption'] );
	$label   = sanitize_text_field( $atts['label'] );

	if ( '' === $label ) {
		$label = strtoupper( $lang );
	}

	$code = trim( (string) $content );

	$code = preg_replace( '/<br\s*\/?>\n?/i', "\n", $code );
	$code = preg_replace( '#</p>\s*<p[^>]*>#i', "\n\n", $code );
	$code = preg_replace( '#</?p[^>]*>#i', '', $code );
	$code = trim( $code );

	$code = html_entity_decode( $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$code = htmlspecialchars( $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	$html  = '<figure class="code-listing">';
	$html .= '<div class="code-listing-caption">';

	if ( $caption ) {
		$html .= '<span>' . esc_html( $caption ) . '</span>';
	} else {
		$html .= '<span></span>';
	}

	$html .= '<span class="text-paper/40">' . esc_html( $label ) . '</span>';
	$html .= '</div>';

	$html .= '<pre class="language-' . esc_attr( $lang ) . '">'
		. '<code class="language-' . esc_attr( $lang ) . '">'
		. $code
		. '</code>'
		. '</pre>';

	$html .= '</figure>';

	return $html;
}

add_shortcode( 'retropen_code', 'retropen_code_shortcode' );

function retropen_no_texturize_shortcodes( array $shortcodes ): array {
	$shortcodes[] = 'retropen_code';
	return $shortcodes;
}
add_filter( 'no_texturize_shortcodes', 'retropen_no_texturize_shortcodes' );
