<?php
/**
 * Adds to a published site the projects that are new in projects.json, in English and Spanish.
 *
 * Usage, as the user that owns the site:  php add-projects.php /path/to/wordpress
 *
 * Only for a site made with seed.sh. It looks first, and stops without changing anything if
 * something else is missing there: the seed files would create that too, and it may have been
 * removed or renamed on purpose. Existing content is never replaced.
 *
 * @package GenaroPortfolio
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) || empty( $argv[1] ) ) {
	exit;
}

define( 'PLL_ADMIN', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- The same Polylang as in the admin and in WP-CLI.
require rtrim( $argv[1], '/' ) . '/wp-load.php';

/**
 * Prints a message and ends with an error.
 *
 * @param string $message Reason.
 */
function genaro_add_stop( $message ) {
	fwrite( STDERR, "STOP: $message\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	exit( 1 );
}

if ( ! function_exists( 'pll_get_post' ) || ! post_type_exists( 'project' ) ) {
	genaro_add_stop( 'Polylang or the projects plugin is not active. Nothing was changed.' );
}
if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/jpeg' ) ) ) {
	genaro_add_stop( 'PHP cannot resize images here. Nothing was changed.' );
}

$genaro_items   = json_decode( file_get_contents( __DIR__ . '/projects.json' ), true, 512, JSON_THROW_ON_ERROR );
$genaro_spanish = json_decode( file_get_contents( __DIR__ . '/es/content.json' ), true, 512, JSON_THROW_ON_ERROR );
$genaro_new     = array();
$genaro_missing = array();

// Projects added after the first version have an "order".
foreach ( $genaro_items as $genaro_item ) {
	if ( ! get_page_by_path( sanitize_title( $genaro_item['name'] ), OBJECT, 'project' ) ) {
		if ( isset( $genaro_item['order'] ) ) {
			$genaro_new[] = $genaro_item['name'];
		} else {
			$genaro_missing[] = $genaro_item['name'];
		}
	}
}
foreach ( $genaro_spanish['projects'] as $genaro_item ) {
	$genaro_post = get_page_by_path( sanitize_title( $genaro_item['name'] ), OBJECT, 'project' );
	if ( $genaro_post && ! pll_get_post( $genaro_post->ID, 'es' ) ) {
		$genaro_missing[] = $genaro_item['name'] . ' (es)';
	}
}
foreach ( $genaro_spanish['case_studies'] as $genaro_item ) {
	$genaro_post = get_page_by_path( $genaro_item['original'], OBJECT, 'case_study' );
	if ( ! $genaro_post || ! pll_get_post( $genaro_post->ID, 'es' ) ) {
		$genaro_missing[] = $genaro_item['original'];
	}
}
$genaro_contact = get_page_by_path( 'contact', OBJECT, 'wp_block' );
if ( ! $genaro_contact || ! pll_get_post( $genaro_contact->ID, 'es' ) ) {
	$genaro_missing[] = 'Contact';
}
if ( ! pll_get_post( (int) get_option( 'page_on_front' ), 'es' ) ) {
	$genaro_missing[] = 'Home (es)';
}

if ( $genaro_missing ) {
	genaro_add_stop( 'This is missing or renamed on the site: ' . implode( ', ', $genaro_missing ) . '. Nothing was changed.' );
}

echo 'New projects: ', esc_html( $genaro_new ? implode( ', ', $genaro_new ) : 'none' ), "\n";

if ( $genaro_new ) {
	require __DIR__ . '/class-wp-cli.php';
	define( 'WP_CLI', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals

	$args = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride, WordPress.NamingConventions.PrefixAllGlobals
	require __DIR__ . '/projects.php';
	require __DIR__ . '/translations.php';
}

// Grupo Universal has its own card now. Only if the text is still the original one.
$genaro_texts = array(
	'seguros-universal'    => array( 'Websites for the insurer and its group, including Grupo Universal and AFI Universal.', 'Websites for the insurer and its group, including AFI Universal.' ),
	'seguros-universal-es' => array( 'Webs de la aseguradora y su grupo, incluidos Grupo Universal y AFI Universal.', 'Webs de la aseguradora y su grupo, incluida AFI Universal.' ),
);
foreach ( $genaro_texts as $genaro_slug => $genaro_text ) {
	$genaro_post = get_page_by_path( $genaro_slug, OBJECT, 'project' );
	if ( $genaro_post && $genaro_post->post_excerpt === $genaro_text[0] ) {
		wp_update_post(
			array(
				'ID'           => $genaro_post->ID,
				'post_excerpt' => $genaro_text[1],
			)
		);
		echo 'Text updated: ', esc_html( $genaro_slug ), "\n";
	}
}
echo "DONE\n";
