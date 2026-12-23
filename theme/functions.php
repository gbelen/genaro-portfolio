<?php
/**
 * Genaro theme functions.
 *
 * @package Genaro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Component styles and the phone menu script. Design tokens stay in theme.json.
 *
 * The version is each file's modification time, so browsers never keep a stale copy.
 */
function genaro_enqueue_assets() {
	$path = 'assets/css/theme.css';
	wp_enqueue_style(
		'genaro-theme',
		get_theme_file_uri( $path ),
		array(),
		(string) filemtime( get_theme_file_path( $path ) )
	);

	$script = 'assets/js/menu.js';
	wp_enqueue_script(
		'genaro-menu',
		get_theme_file_uri( $script ),
		array(),
		(string) filemtime( get_theme_file_path( $script ) ),
		array( 'strategy' => 'defer' )
	);
}
add_action( 'wp_enqueue_scripts', 'genaro_enqueue_assets' );

/**
 * Loads the texts of the menu in other languages.
 */
function genaro_load_texts() {
	load_theme_textdomain( 'genaro', get_theme_file_path( 'languages' ) );
}
add_action( 'after_setup_theme', 'genaro_load_texts' );

/**
 * Two texts for screen readers that come from WordPress and Polylang.
 *
 * Translated here so the site does not depend on their language packs.
 *
 * @param string $translation Text WordPress is about to print.
 * @param string $text        Original in English.
 * @return string
 */
function genaro_screen_reader_texts( $translation, $text ) {
	if ( $translation !== $text ) {
		return $translation;
	}
	switch ( $text ) {
		case 'Skip to content':
			return __( 'Skip to content', 'genaro' );
		case 'Choose a language':
			return __( 'Choose a language', 'genaro' );
	}
	return $translation;
}
add_filter( 'gettext_default', 'genaro_screen_reader_texts', 10, 2 );
add_filter( 'gettext_polylang', 'genaro_screen_reader_texts', 10, 2 );

/**
 * Home page address in the language of the visitor.
 *
 * @return string
 */
function genaro_home_url() {
	return function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
}

/**
 * Asks for the font early, so the title doesn't wait for the stylesheet to find it.
 *
 * @param array $resources Files the browser should fetch first.
 * @return array
 */
function genaro_preload_font( $resources ) {
	$resources[] = array(
		'href'        => get_theme_file_uri( 'assets/fonts/archivo-latin-variable.woff2' ),
		'as'          => 'font',
		'type'        => 'font/woff2',
		'crossorigin' => 'anonymous',
	);
	return $resources;
}
add_filter( 'wp_preload_resources', 'genaro_preload_font' );

/**
 * Same styles inside the block editor, so it looks like the front end.
 */
function genaro_editor_styles() {
	add_editor_style( 'assets/css/theme.css' );
}
add_action( 'after_setup_theme', 'genaro_editor_styles' );

/**
 * Favicon from the theme's SVG isologo.
 *
 * WordPress' Site Icon setting doesn't accept SVG, so we print the tag ourselves.
 * If a Site Icon is set in the admin, that one wins.
 */
function genaro_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	printf(
		'<link rel="icon" href="%s" type="image/svg+xml">' . "\n",
		esc_url( get_theme_file_uri( 'assets/images/isologo.svg' ) )
	);
}
add_action( 'wp_head', 'genaro_favicon' );

/**
 * /cv/ always leads to the current CV.
 *
 * Pages link to /cv/ and never to the file, so replacing the PDF breaks no link.
 */
function genaro_cv_redirect() {
	if ( ! is_404() ) {
		return;
	}
	global $wp;
	if ( 'cv' === $wp->request ) {
		$file = 'assets/files/Genaro-Heredia-Belen-CV.pdf';
		// The version changes with the file, so Cloudflare and browsers never serve an old one.
		$version = substr( (string) md5_file( get_theme_file_path( $file ) ), 0, 8 );
		wp_safe_redirect( add_query_arg( 'v', $version, get_theme_file_uri( $file ) ), 302, 'Genaro theme' );
		exit;
	}
}
// Before WordPress' own guess at a similar URL (priority 10).
add_action( 'template_redirect', 'genaro_cv_redirect', 5 );

/**
 * Opens in a new tab the links that leave the site, and the CV, which is a PDF.
 *
 * Links between pages of the site stay in the same tab, so "Back" keeps working.
 *
 * @param string $html Content of the page, the header or the footer.
 * @return string
 */
function genaro_new_tab_links( $html ) {
	$own  = wp_parse_url( home_url(), PHP_URL_HOST );
	$tags = new WP_HTML_Tag_Processor( $html );

	while ( $tags->next_tag( 'a' ) ) {
		$url  = (string) $tags->get_attribute( 'href' );
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( ( $host && $host !== $own ) || '/cv' === untrailingslashit( $path ) ) {
			$tags->set_attribute( 'target', '_blank' );
			$tags->set_attribute( 'rel', 'noopener' );
			$tags->set_attribute( 'aria-describedby', 'genaro-new-tab' );
		}
	}

	return $tags->get_updated_html();
}
add_filter( 'render_block_core/post-content', 'genaro_new_tab_links' );
add_filter( 'render_block_core/template-part', 'genaro_new_tab_links' );

/**
 * The notice that screen readers read after those links.
 */
function genaro_new_tab_notice() {
	printf( '<span id="genaro-new-tab" hidden>%s</span>', esc_html__( 'Opens in a new tab', 'genaro' ) );
}
add_action( 'wp_footer', 'genaro_new_tab_notice' );
