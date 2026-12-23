<?php
/**
 * Keeps user names out of public pages.
 *
 * The site has one author, so author pages add nothing to search results and
 * their address reveals the name used to log in.
 *
 * @package PortfolioSEO
 */

defined( 'ABSPATH' ) || exit;

/**
 * Removes the list of users from the sitemap.
 *
 * @param WP_Sitemaps_Provider $provider Sitemap section.
 * @param string               $name     Its name.
 * @return WP_Sitemaps_Provider|false
 */
function genaro_seo_sitemap_provider( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'genaro_seo_sitemap_provider', 10, 2 );

/**
 * Author pages answer "not found".
 *
 * Runs before redirect_canonical(), which would show the name in the address.
 */
function genaro_seo_no_author_pages() {
	if ( is_author() || get_query_var( 'author' ) || get_query_var( 'author_name' ) ) {
		remove_action( 'template_redirect', 'redirect_canonical' );
		$GLOBALS['wp_query']->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'genaro_seo_no_author_pages', 1 );

/**
 * The REST API lists users only to people who are logged in.
 *
 * @param array $endpoints REST routes.
 * @return array
 */
function genaro_seo_rest_users( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'genaro_seo_rest_users' );

/**
 * Previews embedded in other sites do not link to the author page.
 *
 * @param array $data Preview data.
 * @return array
 */
function genaro_seo_oembed_author( $data ) {
	unset( $data['author_url'] );
	return $data;
}
add_filter( 'oembed_response_data', 'genaro_seo_oembed_author' );
