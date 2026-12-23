<?php
/**
 * Fields in Settings > General that describe the person behind the site.
 *
 * @package PortfolioSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * The fields: option name, label, help text and whether it takes several lines.
 *
 * @return array[]
 */
function genaro_seo_fields() {
	return array(
		'genaro_seo_profiles' => array( __( 'Profiles', 'portfolio-seo' ), __( 'Your pages on other sites, one address per line.', 'portfolio-seo' ), true ),
		'genaro_seo_topics'   => array( __( 'Topics you know', 'portfolio-seo' ), __( 'One per line.', 'portfolio-seo' ), true ),
		'genaro_seo_city'     => array( __( 'City', 'portfolio-seo' ), '', false ),
		'genaro_seo_country'  => array( __( 'Country', 'portfolio-seo' ), __( 'Two letters, like DO.', 'portfolio-seo' ), false ),
	);
}

/**
 * Registers the fields. WordPress saves them with the rest of the page.
 */
function genaro_seo_register_settings() {
	add_settings_section(
		'genaro_seo',
		__( 'Profile for search engines', 'portfolio-seo' ),
		static function () {
			echo '<p>' . esc_html__( 'Visitors do not see this. It helps Google connect this site with you. The name and the job come from the site title and the tagline.', 'portfolio-seo' ) . '</p>';
		},
		'general'
	);

	foreach ( genaro_seo_fields() as $name => list( $label, $help, $multiline ) ) {
		register_setting(
			'general',
			$name,
			array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => $multiline ? 'sanitize_textarea_field' : 'sanitize_text_field',
			)
		);
		add_settings_field(
			$name,
			$label,
			'genaro_seo_render_field',
			'general',
			'genaro_seo',
			array(
				'label_for' => $name,
				'help'      => $help,
				'multiline' => $multiline,
			)
		);
	}
}
add_action( 'admin_init', 'genaro_seo_register_settings' );

/**
 * Prints one field.
 *
 * @param array $args Data passed by genaro_seo_register_settings().
 */
function genaro_seo_render_field( $args ) {
	$name  = $args['label_for'];
	$value = (string) get_option( $name );

	if ( $args['multiline'] ) {
		printf( '<textarea id="%1$s" name="%1$s" rows="5" class="regular-text">%2$s</textarea>', esc_attr( $name ), esc_textarea( $value ) );
	} else {
		printf( '<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text">', esc_attr( $name ), esc_attr( $value ) );
	}
	if ( $args['help'] ) {
		printf( '<p class="description">%s</p>', esc_html( $args['help'] ) );
	}
}

/**
 * An option with one value per line, as a list.
 *
 * @param string $name Option name.
 * @return string[]
 */
function genaro_seo_lines( $name ) {
	return array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_option( $name ) ) ) ) );
}
