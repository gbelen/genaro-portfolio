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

// Corrections to texts already published: the old ones and the new one. Each is replaced only if
// nobody has edited it in the admin.
$genaro_texts = array(
	'seguros-universal'    => array(
		'old' => array(
			'Websites for the insurer and its group, including Grupo Universal and AFI Universal.',
			'Websites for the insurer and its group, including AFI Universal.',
		),
		'new' => 'Sites of the insurer and its group, including AFI Universal. I built the front end in HTML and CSS.',
	),
	'seguros-universal-es' => array(
		'old' => array(
			'Webs de la aseguradora y su grupo, incluidos Grupo Universal y AFI Universal.',
			'Webs de la aseguradora y su grupo, incluida AFI Universal.',
		),
		'new' => 'Webs de la aseguradora y su grupo, incluida AFI Universal. Hice la maquetación en HTML y CSS.',
	),
);
foreach ( $genaro_texts as $genaro_slug => $genaro_text ) {
	$genaro_post = get_page_by_path( $genaro_slug, OBJECT, 'project' );
	if ( $genaro_post && in_array( $genaro_post->post_excerpt, $genaro_text['old'], true ) ) {
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $genaro_post->ID,
					'post_excerpt' => $genaro_text['new'],
				)
			)
		);
		echo 'Text updated: ', esc_html( $genaro_slug ), "\n";
	}
}

// The same, for one line of each home page.
kses_remove_filters(); // The content comes from this repository, not from a visitor.
$genaro_lines = array(
	'en' => array( '<li>Websites for Seguros Universal and its group, and for UNIBE.</li>', '<li>The UNIBE website, and the HTML and CSS of the Seguros Universal group sites.</li>' ),
	'es' => array( '<li>Webs para Seguros Universal y su grupo, y para UNIBE.</li>', '<li>La web de UNIBE, y la maquetación en HTML y CSS de las webs del grupo Seguros Universal.</li>' ),
);
foreach ( $genaro_lines as $genaro_lang => $genaro_line ) {
	$genaro_post = get_post( (int) pll_get_post( (int) get_option( 'page_on_front' ), $genaro_lang ) );
	if ( $genaro_post && 1 === substr_count( $genaro_post->post_content, $genaro_line[0] ) ) {
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $genaro_post->ID,
					'post_content' => str_replace( $genaro_line[0], $genaro_line[1], $genaro_post->post_content ),
				)
			)
		);
		echo 'Text updated: home page (', esc_html( $genaro_lang ), ")\n";
	}
}
echo "DONE\n";
