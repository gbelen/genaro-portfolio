<?php
/**
 * Sets up Polylang: English at / and Spanish at /es/.
 *
 * Runs through WP-CLI:  wp eval-file wp-content/seed/languages.php
 * Languages that already exist are left alone. translations.php runs after it,
 * in another process, once WordPress has started with both languages.
 *
 * @package GenaroPortfolio
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}
if ( ! function_exists( 'PLL' ) ) {
	WP_CLI::error( 'Polylang is not active.' );
}

$genaro_spanish   = json_decode( file_get_contents( __DIR__ . '/es/content.json' ), true, 512, JSON_THROW_ON_ERROR );
$genaro_languages = array(
	array(
		'name'   => 'English',
		'slug'   => 'en',
		'locale' => 'en_US',
		'flag'   => 'us',
	),
	$genaro_spanish['language'],
);

foreach ( $genaro_languages as $genaro_order => $genaro_language ) {
	if ( PLL()->model->languages->get( $genaro_language['slug'] ) ) {
		continue;
	}
	$genaro_result = PLL()->model->languages->add( $genaro_language + array( 'term_group' => $genaro_order ) );
	if ( is_wp_error( $genaro_result ) ) {
		WP_CLI::error( $genaro_language['name'] . ': ' . $genaro_result->get_error_message() );
	}
}

$genaro_options = array(
	'default_lang'  => 'en',
	'force_lang'    => 1, // The language is in the address: /es/.
	'hide_default'  => true, // English has no prefix.
	'rewrite'       => true, // /es/ and not /language/es/.
	'redirect_lang' => true, // The Spanish home page is /es/ and not /es/inicio/.
	'browser'       => false, // Visitors and Google get the page they asked for.
	'media_support' => false, // One media library for both.
);
foreach ( $genaro_options as $genaro_name => $genaro_value ) {
	PLL()->options->set( $genaro_name, $genaro_value );
}
PLL()->options->save();
delete_transient( 'pll_activation_redirect' ); // Skips the setup assistant.
flush_rewrite_rules();

WP_CLI::success( 'Languages: ' . implode( ', ', wp_list_pluck( PLL()->model->languages->get_list(), 'name' ) ) . '.' );
