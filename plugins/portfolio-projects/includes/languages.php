<?php
/**
 * Projects in several languages, with Polylang.
 *
 * English decides which projects exist, their order and their size. Another
 * language only adds the texts: a project without a translation appears in
 * English, so no list is ever incomplete.
 *
 * Without Polylang everything here returns the original.
 *
 * @package PortfolioProjects
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the texts that are written in the code, such as "Visit website".
 */
function genaro_pf_load_texts() {
	load_plugin_textdomain( 'portfolio-projects', false, 'portfolio-projects/languages' );
}
add_action( 'init', 'genaro_pf_load_texts', 1 );

/**
 * Main language of the site, or an empty string without Polylang.
 *
 * @return string
 */
function genaro_pf_default_language() {
	return function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '';
}

/**
 * Language of the page being shown.
 *
 * In the editor the preview arrives through the REST API, where the language is
 * the one of the page being edited.
 *
 * @return string
 */
function genaro_pf_language() {
	if ( ! function_exists( 'pll_current_language' ) ) {
		return '';
	}

	$language = defined( 'REST_REQUEST' ) && REST_REQUEST && get_the_ID() ? pll_get_post_language( get_the_ID() ) : '';
	$language = $language ? $language : pll_current_language();
	return $language ? $language : genaro_pf_default_language();
}

/**
 * The same post in the language of the page, if someone translated it.
 *
 * @param WP_Post $post Post in any language.
 * @return WP_Post
 */
function genaro_pf_translate( $post ) {
	$id = function_exists( 'pll_get_post' ) ? pll_get_post( $post->ID, genaro_pf_language() ) : 0;
	return $id && 'publish' === get_post_status( $id ) ? get_post( $id ) : $post;
}

/**
 * Slug of a project in the main language, so links like #project-prontoshop work in all of them.
 *
 * @param WP_Post $project Project.
 * @return string
 */
function genaro_pf_slug( $project ) {
	$id = function_exists( 'pll_get_post' ) ? pll_get_post( $project->ID, genaro_pf_default_language() ) : 0;
	return $id ? get_post_field( 'post_name', $id ) : $project->post_name;
}

/**
 * Tells Polylang what can be translated.
 *
 * @param string[] $types       Post types.
 * @param bool     $is_settings True on the settings page, where fixed choices are left out.
 * @return string[]
 */
function genaro_pf_translated_types( $types, $is_settings ) {
	if ( $is_settings ) {
		unset( $types['project'], $types['case_study'] );
		return $types;
	}
	return array_merge(
		$types,
		array(
			'project'    => 'project',
			'case_study' => 'case_study',
		)
	);
}
add_filter( 'pll_get_post_types', 'genaro_pf_translated_types', 10, 2 );

/**
 * The "Made with" labels can be translated. The types cannot: nobody sees them.
 *
 * @param string[] $taxonomies  Taxonomies.
 * @param bool     $is_settings True on the settings page.
 * @return string[]
 */
function genaro_pf_translated_taxonomies( $taxonomies, $is_settings ) {
	if ( $is_settings ) {
		unset( $taxonomies['project_partner'] );
		return $taxonomies;
	}
	$taxonomies['project_partner'] = 'project_partner';
	return $taxonomies;
}
add_filter( 'pll_get_taxonomies', 'genaro_pf_translated_taxonomies', 10, 2 );

/**
 * What is the same in every language is edited once: link, images, size and technologies.
 *
 * @param string[] $keys Fields that Polylang copies.
 * @param bool     $sync True when saving, false when a translation is created.
 * @param int      $from Post being saved.
 * @return string[]
 */
function genaro_pf_shared_fields( $keys, $sync, $from ) {
	if ( 'project' !== get_post_type( $from ) ) {
		return $keys;
	}
	return array_unique(
		array_merge(
			$keys,
			array( '_thumbnail_id', 'project_layout', 'project_url', 'project_stack', 'project_icon', 'project_mobile_image' )
		)
	);
}
add_filter( 'pll_copy_post_metas', 'genaro_pf_shared_fields', 10, 3 );
