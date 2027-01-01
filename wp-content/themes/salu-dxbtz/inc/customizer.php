<?php
/**
 * Customizer settings for contact details and WhatsApp.
 *
 * Every public field is empty by default, so nothing is shown until it is filled in.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes a value to digits only (used for the WhatsApp number).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function salu_sanitize_digits( $value ) {
	return preg_replace( '/\D+/', '', (string) $value );
}

/**
 * Registers the SALU contact section in Appearance > Customize.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function salu_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'salu_contact_section',
		array(
			'title'       => __( 'SALU Contact & WhatsApp', 'salu-dxbtz' ),
			'description' => __( 'Leave a field empty and it stays hidden on the website.', 'salu-dxbtz' ),
			'priority'    => 30,
		)
	);

	$fields = array(
		'salu_whatsapp_number'    => array(
			'label'     => __( 'WhatsApp number (country code, digits only, e.g. 2348012345678)', 'salu-dxbtz' ),
			'sanitize'  => 'salu_sanitize_digits',
			'type'      => 'text',
			'default'   => '',
		),
		'salu_phone'              => array(
			'label'    => __( 'Public phone number', 'salu-dxbtz' ),
			'sanitize' => 'sanitize_text_field',
			'type'     => 'text',
			'default'  => '',
		),
		'salu_email'              => array(
			'label'    => __( 'Public email address', 'salu-dxbtz' ),
			'sanitize' => 'sanitize_email',
			'type'     => 'text',
			'default'  => '',
		),
		'salu_address'            => array(
			'label'    => __( 'Public business address', 'salu-dxbtz' ),
			'sanitize' => 'sanitize_textarea_field',
			'type'     => 'textarea',
			'default'  => '',
		),
		'salu_google_verification' => array(
			'label'    => __( 'Google Search Console verification code (the content value of the meta tag only)', 'salu-dxbtz' ),
			'sanitize' => 'sanitize_text_field',
			'type'     => 'text',
			'default'  => '',
		),
		'salu_notification_email' => array(
			'label'    => __( 'Email that receives quotation requests, reviews and ratings', 'salu-dxbtz' ),
			'sanitize' => 'sanitize_email',
			'type'     => 'text',
			'default'  => SALU_SALES_EMAIL,
		),
	);

	foreach ( $fields as $key => $field ) {
		$wp_customize->add_setting(
			$key,
			array(
				'type'              => 'theme_mod',
				'default'           => $field['default'],
				'sanitize_callback' => $field['sanitize'],
				'transport'         => 'refresh',
			)
		);

		$wp_customize->add_control(
			$key,
			array(
				'label'   => $field['label'],
				'section' => 'salu_contact_section',
				'type'    => $field['type'],
			)
		);
	}
}
add_action( 'customize_register', 'salu_customize_register' );
