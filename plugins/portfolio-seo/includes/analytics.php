<?php
/**
 * Google Analytics 4, with the ID written in Settings > General, and its cookie notice.
 *
 * @package PortfolioSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the field. Without an ID, nothing is loaded.
 */
function genaro_seo_register_analytics() {
	register_setting(
		'general',
		'genaro_seo_analytics',
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'genaro_seo_sanitize_analytics',
		)
	);
	add_settings_field(
		'genaro_seo_analytics',
		__( 'Google Analytics ID', 'portfolio-seo' ),
		'genaro_seo_render_field',
		'general',
		'genaro_seo',
		array(
			'label_for' => 'genaro_seo_analytics',
			'help'      => __( 'It starts with G-. Leave it empty to turn statistics off. Your own visits are not counted while you are logged in.', 'portfolio-seo' ),
			'multiline' => false,
		)
	);
}
add_action( 'admin_init', 'genaro_seo_register_analytics', 11 ); // After the section exists.

/**
 * Accepts only a GA4 ID. The old ones, UA-, stopped working in 2024.
 *
 * @param mixed $value What was written.
 * @return string
 */
function genaro_seo_sanitize_analytics( $value ) {
	$value = strtoupper( trim( (string) $value ) );
	if ( '' === $value || preg_match( '/^G-[A-Z0-9]{6,14}$/', $value ) ) {
		return $value;
	}
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( 'genaro_seo_analytics', 'genaro_seo_analytics', __( 'The Google Analytics ID must start with G-. The previous value was kept.', 'portfolio-seo' ) );
	}
	return (string) get_option( 'genaro_seo_analytics' );
}

/**
 * Whether this visit can be measured: on the published site and not by who edits it.
 *
 * @return bool
 */
function genaro_seo_analytics_on() {
	return get_option( 'genaro_seo_analytics' ) && ! is_user_logged_in() && 'production' === wp_get_environment_type();
}

/**
 * Original texts of the cookie notice, by language.
 *
 * @return array[]
 */
function genaro_seo_cookie_texts() {
	return array(
		'en' => array(
			'text'     => 'I use Google Analytics cookies to know how many people visit this site and what they look at. They are not used for ads. Do you accept them?',
			'accept'   => 'Accept',
			'decline'  => 'Decline',
			'settings' => 'Cookie settings',
		),
		'es' => array(
			'text'     => 'Uso cookies de Google Analytics para saber cuántas personas visitan esta web y qué miran. No se usan para publicidad. ¿Las aceptas?',
			'accept'   => 'Aceptar',
			'decline'  => 'Rechazar',
			'settings' => 'Configurar cookies',
		),
	);
}

/**
 * Lists the texts in Languages > Translations, where they can be changed.
 */
function genaro_seo_register_cookie_texts() {
	if ( function_exists( 'pll_register_string' ) ) {
		foreach ( genaro_seo_cookie_texts()['en'] as $name => $text ) {
			pll_register_string( "cookies_$name", $text, 'Cookies', 'text' === $name );
		}
	}
}
add_action( 'admin_init', 'genaro_seo_register_cookie_texts' );

/**
 * One text of the notice in the language of the page: the one written in the admin, if any.
 *
 * @param string $name Which text.
 * @return string
 */
function genaro_seo_cookie_text( $name ) {
	$texts    = genaro_seo_cookie_texts();
	$original = $texts['en'][ $name ];
	$written  = function_exists( 'pll__' ) ? pll__( $original ) : $original;
	$language = substr( get_locale(), 0, 2 );

	return $written === $original ? $texts[ $language ][ $name ] ?? $original : $written;
}

/**
 * Loads the script and the styles.
 */
function genaro_seo_analytics() {
	if ( ! genaro_seo_analytics_on() ) {
		return;
	}

	$folder = plugin_dir_path( __DIR__ ) . 'assets/';
	wp_enqueue_style( 'genaro-cookies', plugins_url( 'assets/cookies.css', __DIR__ ), array(), (string) filemtime( $folder . 'cookies.css' ) );
	wp_enqueue_script(
		'genaro-analytics',
		plugins_url( 'assets/analytics.js', __DIR__ ),
		array(),
		(string) filemtime( $folder . 'analytics.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	wp_add_inline_script( 'genaro-analytics', 'window.genaroAnalyticsId = ' . wp_json_encode( get_option( 'genaro_seo_analytics' ) ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'genaro_seo_analytics' );

/**
 * Link to the privacy page chosen in Settings > Privacy, in the language of the page.
 *
 * @return string HTML, or an empty string without a published page.
 */
function genaro_seo_privacy_link() {
	$id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$translated = (int) pll_get_post( $id );
		$id         = $translated ? $translated : $id;
	}
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	return sprintf( '<a class="genaro-privacy-link" href="%1$s">%2$s</a>', esc_url( get_permalink( $id ) ), esc_html( get_the_title( $id ) ) );
}

/**
 * Prints the notice. It stays hidden until the script knows there is no answer yet.
 */
function genaro_seo_cookie_notice() {
	if ( ! genaro_seo_analytics_on() ) {
		return;
	}
	printf(
		'<div id="genaro-cookies" class="genaro-cookies" role="region" aria-label="Cookies" hidden><p>%1$s</p>%2$s<div class="genaro-cookies__buttons"><button type="button" value="no">%3$s</button><button type="button" value="yes">%4$s</button></div></div>',
		esc_html( genaro_seo_cookie_text( 'text' ) ),
		genaro_seo_privacy_link(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped there.
		esc_html( genaro_seo_cookie_text( 'decline' ) ),
		esc_html( genaro_seo_cookie_text( 'accept' ) )
	);
}
add_action( 'wp_body_open', 'genaro_seo_cookie_notice' ); // First in the page, so the keyboard reaches it first.

/**
 * Adds to the footer the privacy page and the button that opens the notice again.
 *
 * @param string $html Template part.
 * @return string
 */
function genaro_seo_footer_links( $html ) {
	$end   = strrpos( $html, '</footer>' );
	$links = genaro_seo_privacy_link();
	if ( genaro_seo_analytics_on() ) {
		$links .= '<button type="button" class="genaro-cookies-open">' . esc_html( genaro_seo_cookie_text( 'settings' ) ) . '</button>';
	}
	return false === $end || ! $links ? $html : substr_replace( $html, '<div class="genaro-footer__legal">' . $links . '</div>', $end, 0 );
}
add_filter( 'render_block_core/template-part', 'genaro_seo_footer_links' );
