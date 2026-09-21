<?php
/**
 * WordPress Customizer settings for the Retropen theme.
 */

/**
 * Registers Customizer panels, sections, settings, and controls.
 */
function retropen_customizer( WP_Customize_Manager $wp_customize ): void {

	$defaults = retropen_defaults();

	$wp_customize->add_panel( 'retropen_panel', [
		'title'    => esc_html__( 'Retropen Theme', 'retropen' ),
		'priority' => 130,
	] );

	$wp_customize->add_section( 'retropen_section_strip', [
		'title'    => esc_html__( 'Masthead — Top Strip', 'retropen' ),
		'panel'    => 'retropen_panel',
		'priority' => 10,
	] );

	// Strip left — Vol/Issue.
	$wp_customize->add_setting( 'retropen_strip_left', [
		'default'           => $defaults['retropen_strip_left'],
		'sanitize_callback' => 'retropen_sanitize_text',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_strip_left', [
		'label'       => esc_html__( 'Left Text (Vol / Issue / Date)', 'retropen' ),
		'description' => esc_html__( 'Displayed in small-caps at the left of the top strip. HTML entities like &nbsp; are supported.', 'retropen' ),
		'section'     => 'retropen_section_strip',
		'type'        => 'text',
	] );

	// Strip center — Establishment note.
	$wp_customize->add_setting( 'retropen_strip_center', [
		'default'           => $defaults['retropen_strip_center'],
		'sanitize_callback' => 'retropen_sanitize_text',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_strip_center', [
		'label'       => esc_html__( 'Center Text (hidden on mobile)', 'retropen' ),
		'description' => esc_html__( 'Displayed in the center of the top strip on medium+ screens.', 'retropen' ),
		'section'     => 'retropen_section_strip',
		'type'        => 'text',
	] );

	// Strip right — Issue label.
	$wp_customize->add_setting( 'retropen_strip_right', [
		'default'           => $defaults['retropen_strip_right'],
		'sanitize_callback' => 'retropen_sanitize_text',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_strip_right', [
		'label'   => esc_html__( 'Right Text (issue label)', 'retropen' ),
		'section' => 'retropen_section_strip',
		'type'    => 'text',
	] );

	$wp_customize->add_section( 'retropen_section_masthead', [
		'title'    => esc_html__( 'Masthead — Body', 'retropen' ),
		'panel'    => 'retropen_panel',
		'priority' => 20,
	] );

	// Eyebrow — small-caps line above the site title.
	$wp_customize->add_setting( 'retropen_eyebrow', [
		'default'           => $defaults['retropen_eyebrow'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_eyebrow', [
		'label'       => esc_html__( 'Eyebrow Text', 'retropen' ),
		'description' => esc_html__( 'Small-caps line displayed above the site title in the masthead.', 'retropen' ),
		'section'     => 'retropen_section_masthead',
		'type'        => 'text',
	] );

	// Tagline strip — below site title, between the rule lines.
	$wp_customize->add_setting( 'retropen_tagline_strip', [
		'default'           => $defaults['retropen_tagline_strip'],
		'sanitize_callback' => 'retropen_sanitize_text',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_tagline_strip', [
		'label'       => esc_html__( 'Tagline Strip', 'retropen' ),
		'description' => esc_html__( 'Centred tagline displayed below the site title. HTML entities are supported.', 'retropen' ),
		'section'     => 'retropen_section_masthead',
		'type'        => 'text',
	] );

	$wp_customize->add_section( 'retropen_section_footer', [
		'title'    => esc_html__( 'Footer', 'retropen' ),
		'panel'    => 'retropen_panel',
		'priority' => 30,
	] );

	// Footer eyebrow — above site title in footer masthead block.
	$wp_customize->add_setting( 'retropen_footer_eyebrow', [
		'default'           => $defaults['retropen_footer_eyebrow'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_footer_eyebrow', [
		'label'   => esc_html__( 'Footer Eyebrow', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// Footer tagline — below site title in footer masthead block.
	$wp_customize->add_setting( 'retropen_footer_tagline', [
		'default'           => $defaults['retropen_footer_tagline'],
		'sanitize_callback' => 'retropen_sanitize_text',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_footer_tagline', [
		'label'   => esc_html__( 'Footer Tagline', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// About column heading.
	$wp_customize->add_setting( 'retropen_footer_about_title', [
		'default'           => $defaults['retropen_footer_about_title'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_footer_about_title', [
		'label'   => esc_html__( 'About Column Title', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// Footer about text — About column paragraph.
	$wp_customize->add_setting( 'retropen_footer_about', [
		'default'           => $defaults['retropen_footer_about'],
		'sanitize_callback' => 'sanitize_textarea_field',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_footer_about', [
		'label'   => esc_html__( 'About the Gazette Text', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'textarea',
	] );

	// Show featured image on single posts.
	$wp_customize->add_setting( 'retropen_single_featured_image', [
		'default'           => true,
		'sanitize_callback' => 'rest_sanitize_boolean',
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( 'retropen_single_featured_image', [
		'label'       => esc_html__( 'Show featured image on single posts', 'retropen' ),
		'section'     => 'retropen_section_masthead',
		'type'        => 'checkbox',
	] );

	// Show placeholder images — show/hide when no featured image is set.
	$wp_customize->add_setting( 'retropen_show_placeholder', [
		'default'           => true,
		'sanitize_callback' => 'rest_sanitize_boolean',
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( 'retropen_show_placeholder', [
		'label'       => esc_html__( 'Show placeholder image when no featured image is set', 'retropen' ),
		'section'     => 'retropen_section_masthead',
		'type'        => 'checkbox',
	] );

	// Sections column heading.
	$wp_customize->add_setting( 'retropen_footer_sections_title', [
		'default'           => $defaults['retropen_footer_sections_title'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_footer_sections_title', [
		'label'   => esc_html__( 'Sections Column Title', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// Printed On column — show/hide toggle.
	$wp_customize->add_setting( 'retropen_show_printed_on', [
		'default'           => true,
		'sanitize_callback' => 'rest_sanitize_boolean',
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( 'retropen_show_printed_on', [
		'label'   => esc_html__( 'Show "Printed On" column in footer', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'checkbox',
	] );

	// Printed On column heading.
	$wp_customize->add_setting( 'retropen_printed_on_title', [
		'default'           => $defaults['retropen_printed_on_title'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_printed_on_title', [
		'label'   => esc_html__( 'Printed On Column Title', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// Printed On item 1.
	$wp_customize->add_setting( 'retropen_printed_on_1', [
		'default'           => $defaults['retropen_printed_on_1'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( 'retropen_printed_on_1', [
		'label'   => esc_html__( 'Printed On — Item 1', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// Printed On item 2.
	$wp_customize->add_setting( 'retropen_printed_on_2', [
		'default'           => $defaults['retropen_printed_on_2'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( 'retropen_printed_on_2', [
		'label'   => esc_html__( 'Printed On — Item 2', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// Printed On item 3.
	$wp_customize->add_setting( 'retropen_printed_on_3', [
		'default'           => $defaults['retropen_printed_on_3'],
		'sanitize_callback' => 'sanitize_text_field',
		'transport'         => 'refresh',
	] );
	$wp_customize->add_control( 'retropen_printed_on_3', [
		'label'   => esc_html__( 'Printed On — Item 3', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );

	// Colophon left — bottom bar, left side.
	$wp_customize->add_setting( 'retropen_colophon_left', [
		'default'           => $defaults['retropen_colophon_left'],
		'sanitize_callback' => 'retropen_sanitize_text',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_colophon_left', [
		'label'       => esc_html__( 'Colophon — Left Text', 'retropen' ),
		'description' => esc_html__( 'Bottom bar, left side. HTML entities supported.', 'retropen' ),
		'section'     => 'retropen_section_footer',
		'type'        => 'text',
	] );

	// Colophon right — bottom bar, right side.
	$wp_customize->add_setting( 'retropen_colophon_right', [
		'default'           => $defaults['retropen_colophon_right'],
		'sanitize_callback' => 'retropen_sanitize_text',
		'transport'         => 'postMessage',
	] );
	$wp_customize->add_control( 'retropen_colophon_right', [
		'label'   => esc_html__( 'Colophon — Right Text', 'retropen' ),
		'section' => 'retropen_section_footer',
		'type'    => 'text',
	] );
}

add_action( 'customize_register', 'retropen_customizer' );

/**
 * Sanitizes a text field while allowing safe HTML entities.
 */
function retropen_sanitize_text( string $value ): string {
	return wp_strip_all_tags( $value );
}

/**
 * Returns a Customizer setting value with a fallback default.
 */
function retropen_get_setting( string $setting, string $default = '' ): string {
	if ( '' === $default ) {
		$default = retropen_defaults()[ $setting ] ?? '';
	}
	$value = get_theme_mod( $setting, $default );
	return $value ?: $default;
}

function retropen_defaults(): array {
	return [
		'retropen_strip_left'            => __( 'Vol. I &nbsp;&middot;&nbsp; No. 1', 'retropen' ),
		'retropen_strip_center'          => __( 'Written with care &nbsp;&middot;&nbsp; Since 2024', 'retropen' ),
		'retropen_strip_right'           => __( 'Complimentary Issue', 'retropen' ),
		'retropen_eyebrow'               => __( 'An Independent Publication', 'retropen' ),
		'retropen_tagline_strip'         => __( 'Notes &#x270E; Letters &#x270E; Penmanship &#x270E; Reviews', 'retropen' ),
		'retropen_footer_eyebrow'        => __( 'An Independent Publication', 'retropen' ),
		'retropen_footer_tagline'        => __( 'Notes &#x270E; Letters &#x270E; Penmanship', 'retropen' ),
		'retropen_footer_about_title'    => __( 'About the Journal', 'retropen' ),
		'retropen_footer_about'          => __( 'An independent publication celebrating the written word in all its forms. Written with ink and intention.', 'retropen' ),
		'retropen_footer_sections_title' => __( 'Sections', 'retropen' ),
		'retropen_printed_on_title'      => __( 'Written With', 'retropen' ),
		'retropen_printed_on_1'          => '',
		'retropen_printed_on_2'          => '',
		'retropen_printed_on_3'          => '',
		'retropen_colophon_left'         => '&#x270E; Retropen &nbsp;&middot;&nbsp; ' . wp_date( 'Y' ),
		'retropen_colophon_right'        => __( 'Written on warm sketch paper &nbsp;&middot;&nbsp; All rights reserved', 'retropen' ),
	];
}
