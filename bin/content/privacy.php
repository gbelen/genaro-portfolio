<?php
/**
 * Adds the privacy page, in English and Spanish, and sets it as the one of the site.
 *
 * With WP-CLI:     wp eval-file wp-content/seed/privacy.php [force]
 * Without WP-CLI:  php privacy.php /path/to/wordpress [force]
 *
 * Without "force", pages that already exist are left alone.
 *
 * @package GenaroPortfolio
 */

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
		exit;
	}
	$genaro_options = array_slice( $argv, 2 );
	require rtrim( $argv[1], '/' ) . '/wp-load.php';
} elseif ( defined( 'WP_CLI' ) ) {
	$genaro_options = $args;
} else {
	exit;
}

if ( ! function_exists( 'pll_set_post_language' ) ) {
	echo "Polylang is not active.\n";
	exit( 1 );
}

kses_remove_filters(); // The content comes from this repository, not from a visitor.

$genaro_pages = array(
	'en' => array(
		'post_title'   => 'Privacy and cookies',
		'post_name'    => 'privacy',
		'post_excerpt' => 'What data this website collects, what it is for and how to change your mind about cookies.',
	),
	'es' => array(
		'post_title'   => 'Privacidad y cookies',
		'post_name'    => 'privacidad',
		'post_excerpt' => 'Qué datos recoge esta web, para qué se usan y cómo cambiar de opinión sobre las cookies.',
	),
);
$genaro_ids   = array();

foreach ( $genaro_pages as $genaro_lang => $genaro_page ) {
	$genaro_found = get_page_by_path( $genaro_page['post_name'] );
	if ( $genaro_found && ! in_array( 'force', $genaro_options, true ) ) {
		$genaro_ids[ $genaro_lang ] = $genaro_found->ID;
		echo 'Already there: ', esc_html( $genaro_page['post_title'] ), "\n";
		continue;
	}
	$genaro_id = wp_insert_post(
		wp_slash(
			$genaro_page + array(
				'ID'           => $genaro_found ? $genaro_found->ID : 0,
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => file_get_contents( __DIR__ . "/privacy/$genaro_lang.html" ),
			)
		),
		true
	);
	if ( is_wp_error( $genaro_id ) ) {
		echo esc_html( $genaro_page['post_title'] . ': ' . $genaro_id->get_error_message() ), "\n";
		exit( 1 );
	}
	pll_set_post_language( $genaro_id, $genaro_lang );
	$genaro_ids[ $genaro_lang ] = $genaro_id;
	echo 'Saved: ', esc_html( $genaro_page['post_title'] ), "\n";
}

pll_save_post_translations( $genaro_ids );
// WordPress starts with a draft as its privacy page; a published one is somebody's choice.
$genaro_current = (int) get_option( 'wp_page_for_privacy_policy' );
if ( ! $genaro_current || 'publish' !== get_post_status( $genaro_current ) ) {
	update_option( 'wp_page_for_privacy_policy', $genaro_ids['en'] );
}
