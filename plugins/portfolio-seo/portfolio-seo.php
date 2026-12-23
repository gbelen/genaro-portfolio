<?php
/**
 * Plugin Name:       Portfolio SEO
 * Plugin URI:        https://github.com/gbelen/genaro-portfolio
 * Description:       Search description, social sharing tags and structured data, taken from what is written in the admin.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Genaro Heredia Belen
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       portfolio-seo
 *
 * WordPress already prints the title, the canonical link, robots.txt and the
 * sitemap. This plugin only adds what is missing:
 *
 *   Description   The excerpt of the page.
 *   Image         The featured image of the page, or the one of the home page.
 *   Person        Site title, tagline and the fields in Settings > General.
 *
 * @package PortfolioSEO
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/privacy.php';
require_once __DIR__ . '/includes/analytics.php';

/**
 * Pages get an excerpt, which is their description in search results.
 */
function genaro_seo_page_excerpt() {
	add_post_type_support( 'page', 'excerpt' );
}
add_action( 'init', 'genaro_seo_page_excerpt' );

/**
 * Description of the current page, or an empty string.
 *
 * @return string
 */
function genaro_seo_description() {
	return is_singular() ? trim( wp_strip_all_tags( get_post( get_queried_object_id() )->post_excerpt ) ) : '';
}

/**
 * Image for social networks: address, width, height and alternative text.
 *
 * @return array|null
 */
function genaro_seo_image() {
	$image = is_singular() ? get_post_thumbnail_id( get_queried_object_id() ) : 0;
	$image = $image ? $image : get_post_thumbnail_id( (int) get_option( 'page_on_front' ) );
	$file  = $image ? wp_get_attachment_image_src( $image, 'full' ) : false;

	return $file ? array(
		'url'    => $file[0],
		'width'  => $file[1],
		'height' => $file[2],
		'alt'    => (string) get_post_meta( $image, '_wp_attachment_image_alt', true ),
	) : null;
}

/**
 * Prints the description and the tags that LinkedIn, WhatsApp and others read.
 */
function genaro_seo_meta_tags() {
	if ( ! is_singular() ) {
		return;
	}

	$description = genaro_seo_description();
	$image       = genaro_seo_image();

	$tags = array(
		'og:type'         => is_front_page() ? 'website' : 'article',
		'og:site_name'    => get_bloginfo( 'name' ),
		'og:locale'       => get_locale(),
		'og:title'        => wp_get_document_title(),
		'og:description'  => $description,
		'og:url'          => wp_get_canonical_url(),
		'og:image'        => $image['url'] ?? '',
		'og:image:width'  => $image['width'] ?? '',
		'og:image:height' => $image['height'] ?? '',
		'og:image:alt'    => $image['alt'] ?? '',
	);

	if ( $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	}
	foreach ( array_filter( $tags ) as $property => $content ) {
		// The title arrives with HTML entities; decoding avoids escaping it twice.
		printf( '<meta property="%1$s" content="%2$s">' . "\n", esc_attr( $property ), esc_attr( html_entity_decode( (string) $content, ENT_QUOTES, 'UTF-8' ) ) );
	}
	printf( '<meta name="twitter:card" content="%s">' . "\n", $image ? 'summary_large_image' : 'summary' );
}
add_action( 'wp_head', 'genaro_seo_meta_tags', 5 );

/**
 * Tells search engines, on the home page, who the site is about.
 */
function genaro_seo_structured_data() {
	if ( ! is_front_page() ) {
		return;
	}

	$home  = home_url( '/' );
	$name  = html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
	$image = genaro_seo_image();
	$city  = get_option( 'genaro_seo_city' );
	$land  = get_option( 'genaro_seo_country' );

	$person = array(
		'@type'       => 'Person',
		'@id'         => $home . '#person',
		'name'        => $name,
		'url'         => $home,
		'jobTitle'    => html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' ),
		'description' => genaro_seo_description(),
		'address'     => $city || $land ? array_filter(
			array(
				'@type'           => 'PostalAddress',
				'addressLocality' => $city,
				'addressCountry'  => $land,
			)
		) : null,
		'knowsAbout'  => genaro_seo_lines( 'genaro_seo_topics' ),
		'sameAs'      => genaro_seo_lines( 'genaro_seo_profiles' ),
	);

	$graph = array(
		array(
			'@type'     => 'WebSite',
			'@id'       => $home . '#website',
			'url'       => $home,
			'name'      => $name,
			'publisher' => array( '@id' => $home . '#person' ),
		),
		array_filter(
			array(
				'@type'              => 'ProfilePage',
				'@id'                => wp_get_canonical_url( get_queried_object_id() ) . '#page',
				'url'                => wp_get_canonical_url( get_queried_object_id() ),
				'inLanguage'         => get_bloginfo( 'language' ),
				'name'               => html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' ),
				'isPartOf'           => array( '@id' => $home . '#website' ),
				'mainEntity'         => array( '@id' => $home . '#person' ),
				'primaryImageOfPage' => $image ? $image['url'] : null,
				'dateModified'       => get_the_modified_date( 'c', get_queried_object_id() ),
			)
		),
		array_filter( $person ),
	);

	wp_print_inline_script_tag(
		wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		),
		array( 'type' => 'application/ld+json' )
	);
}
add_action( 'wp_head', 'genaro_seo_structured_data', 6 );
