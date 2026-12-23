<?php
/**
 * Adds the two mobile apps to the ProntoShop project, in English and Spanish.
 *
 * With WP-CLI:     wp eval-file wp-content/seed/apps.php
 * Without WP-CLI:  php apps.php /path/to/wordpress
 *
 * It writes only in what is still empty or as it was published, never over an edit of the admin.
 *
 * @package GenaroPortfolio
 */

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) ) {
		exit;
	}
	require rtrim( $argv[1], '/' ) . '/wp-load.php';
} elseif ( ! defined( 'WP_CLI' ) ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$genaro_english = get_page_by_path( 'prontoshop', OBJECT, 'project' );
if ( ! $genaro_english || ! function_exists( 'pll_get_post' ) ) {
	echo "STOP: the ProntoShop project or Polylang is missing. Nothing was changed.\n";
	exit( 1 );
}

kses_remove_filters(); // The content comes from this repository, not from a visitor.

$genaro_values = array();
foreach ( array(
	'business' => 'ProntoShop Business home screen with sales, orders and cash on the road',
	'driver'   => 'ProntoShop Driver showing the cash count of the day',
) as $genaro_app => $genaro_alt ) {
	$genaro_file  = "prontoshop-$genaro_app.png";
	$genaro_image = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_seed_file',
			'meta_value'  => $genaro_file,
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	)[0] ?? 0;
	if ( ! $genaro_image ) {
		$genaro_copy = wp_tempnam( $genaro_file ); // WordPress moves the file it receives.
		copy( __DIR__ . "/images/$genaro_file", $genaro_copy );
		$genaro_image = media_handle_sideload(
			array(
				'name'     => $genaro_file,
				'tmp_name' => $genaro_copy,
			)
		);
		if ( is_wp_error( $genaro_image ) ) {
			echo 'STOP: ', esc_html( $genaro_file . ': ' . $genaro_image->get_error_message() ), "\n";
			exit( 1 );
		}
		update_post_meta( $genaro_image, '_seed_file', $genaro_file );
		update_post_meta( $genaro_image, '_wp_attachment_image_alt', $genaro_alt );
	}
	$genaro_values[ "{{{$genaro_app}_id}}" ]  = (string) $genaro_image;
	$genaro_values[ "{{{$genaro_app}_url}}" ] = esc_url_raw( wp_get_attachment_url( $genaro_image ) );
}

foreach ( array( 'en', 'es' ) as $genaro_lang ) {
	$genaro_post = get_post( (int) pll_get_post( $genaro_english->ID, $genaro_lang ) );
	if ( ! $genaro_post ) {
		echo 'Not found: ProntoShop (', esc_html( $genaro_lang ), ")\n";
		continue;
	}
	if ( 'Laravel, React, MySQL' === get_post_meta( $genaro_post->ID, 'project_stack', true ) ) {
		update_post_meta( $genaro_post->ID, 'project_stack', 'Laravel, React, React Native, MySQL' );
	}
	if ( '' !== trim( $genaro_post->post_content ) ) {
		echo 'Already there: apps of ProntoShop (', esc_html( $genaro_lang ), ")\n";
		continue;
	}
	wp_update_post(
		wp_slash(
			array(
				'ID'           => $genaro_post->ID,
				'post_content' => strtr( file_get_contents( __DIR__ . "/apps/$genaro_lang.html" ), $genaro_values ),
			)
		)
	);
	echo 'Saved: apps of ProntoShop (', esc_html( $genaro_lang ), ")\n";
}
