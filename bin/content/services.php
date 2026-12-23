<?php
/**
 * Adds the service pages, in English and Spanish, and links to them from each home page.
 *
 * With WP-CLI:     wp eval-file wp-content/seed/services.php [force]
 * Without WP-CLI:  php services.php /path/to/wordpress [force]
 *
 * Without "force", pages that already exist are left alone. The home page is never
 * replaced: each link is added after its sentence, only if the sentence is still there.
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

$genaro_force = in_array( 'force', $genaro_options, true );
$genaro_sets  = array(
	'en' => json_decode( file_get_contents( __DIR__ . '/services.json' ), true, 512, JSON_THROW_ON_ERROR ),
	'es' => json_decode( file_get_contents( __DIR__ . '/es/content.json' ), true, 512, JSON_THROW_ON_ERROR )['services'],
);
$genaro_ids   = array();
$genaro_links = 0;
$genaro_count = array( 0, 0, 0 );

foreach ( $genaro_sets as $genaro_lang => $genaro_items ) {
	$genaro_path = 'en' === $genaro_lang ? '/' : "/$genaro_lang/";

	foreach ( $genaro_items as $genaro_item ) {
		$genaro_page = get_page_by_path( $genaro_item['slug'] );
		if ( $genaro_page && ! $genaro_force ) {
			$genaro_ids[ $genaro_item['slug'] ] = $genaro_page->ID;
			++$genaro_count[2];
			continue;
		}

		$genaro_id = wp_insert_post(
			wp_slash(
				array(
					'ID'           => $genaro_page ? $genaro_page->ID : 0,
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $genaro_item['title'],
					'post_name'    => $genaro_item['slug'],
					'post_excerpt' => $genaro_item['excerpt'],
					'post_content' => file_get_contents( __DIR__ . "{$genaro_path}services/{$genaro_item['slug']}.html" ),
				)
			),
			true
		);
		if ( is_wp_error( $genaro_id ) ) {
			echo esc_html( $genaro_item['title'] . ': ' . $genaro_id->get_error_message() ), "\n";
			exit( 1 );
		}
		update_post_meta( $genaro_id, '_wp_page_template', 'service' );
		pll_set_post_language( $genaro_id, $genaro_lang );
		$genaro_ids[ $genaro_item['slug'] ] = $genaro_id;
		++$genaro_count[ $genaro_page ? 1 : 0 ];
	}

	$genaro_home = get_post( (int) pll_get_post( (int) get_option( 'page_on_front' ), $genaro_lang ) );
	$genaro_text = $genaro_home ? $genaro_home->post_content : '';
	foreach ( $genaro_items as $genaro_item ) {
		$genaro_url = "$genaro_path{$genaro_item['slug']}/";
		$genaro_end = $genaro_item['home_text'] . '</p>';
		if ( str_contains( $genaro_text, "href=\"$genaro_url\"" ) ) {
			++$genaro_links;
		} elseif ( 1 === substr_count( $genaro_text, $genaro_end ) ) {
			$genaro_text = str_replace( $genaro_end, "{$genaro_item['home_text']} <a href=\"$genaro_url\">{$genaro_item['home_link']}</a></p>", $genaro_text );
			++$genaro_links;
		}
	}
	if ( $genaro_home && $genaro_text !== $genaro_home->post_content ) {
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $genaro_home->ID,
					'post_content' => $genaro_text,
				)
			)
		);
	}
}

// Each English page and its Spanish version point to each other.
foreach ( $genaro_sets['en'] as $genaro_item ) {
	pll_save_post_translations(
		array(
			'en' => $genaro_ids[ $genaro_item['slug'] ],
			'es' => $genaro_ids[ $genaro_item['spanish'] ],
		)
	);
}

printf(
	"Success: Services: %d created, %d updated, %d already there. Linked from the home pages: %d of %d.\n",
	(int) $genaro_count[0],
	(int) $genaro_count[1],
	(int) $genaro_count[2],
	(int) $genaro_links,
	count( $genaro_ids )
);
