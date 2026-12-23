<?php
/**
 * Marks the content as English and adds the Spanish versions from es/.
 *
 * Runs through WP-CLI:  wp eval-file wp-content/seed/translations.php [force]
 * Without "force", translations that already exist are left alone.
 *
 * @package GenaroPortfolio
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$genaro_force = in_array( 'force', $args, true );
$genaro_es    = json_decode( file_get_contents( __DIR__ . '/es/content.json' ), true, 512, JSON_THROW_ON_ERROR );
$genaro_count = array(
	'created' => 0,
	'updated' => 0,
	'skipped' => 0,
);

// The contact text of the footer is a pattern, so it can be edited in the admin.
$genaro_contact = get_page_by_path( 'contact', OBJECT, 'wp_block' );
if ( ! $genaro_contact || $genaro_force ) {
	$genaro_contact = get_post(
		wp_insert_post(
			wp_slash(
				array(
					'ID'           => $genaro_contact ? $genaro_contact->ID : 0,
					'post_type'    => 'wp_block',
					'post_status'  => 'publish',
					'post_title'   => 'Contact',
					'post_name'    => 'contact',
					'post_content' => file_get_contents( __DIR__ . '/contact/en.html' ),
				)
			)
		)
	);
}

// Everything written before Polylang is in English.
$genaro_types = array( 'page', 'project', 'case_study', 'wp_block' );
foreach ( get_posts(
	array(
		'post_type'   => $genaro_types,
		'post_status' => 'any',
		'numberposts' => -1,
		'fields'      => 'ids',
		'lang'        => '',
	)
) as $genaro_id ) {
	if ( ! pll_get_post_language( $genaro_id ) ) {
		pll_set_post_language( $genaro_id, 'en' );
	}
}
foreach ( get_terms(
	array(
		'taxonomy'   => 'project_partner',
		'hide_empty' => false,
		'lang'       => '',
	)
) as $genaro_term ) {
	if ( ! pll_get_term_language( $genaro_term->term_id ) ) {
		pll_set_term_language( $genaro_term->term_id, 'en' );
	}

	$genaro_name = $genaro_es['partners'][ $genaro_term->name ] ?? '';
	if ( $genaro_name && ! pll_get_term( $genaro_term->term_id, 'es' ) ) {
		$genaro_new = pll_insert_term( $genaro_name, 'project_partner', 'es' );
		if ( is_wp_error( $genaro_new ) ) {
			WP_CLI::error( "$genaro_name: " . $genaro_new->get_error_message() );
		}
		pll_save_term_translations(
			array(
				'en' => $genaro_term->term_id,
				'es' => $genaro_new['term_id'],
			)
		);
	}
}

/**
 * Creates or updates the Spanish version of a post. Returns its ID, or 0 if it was left alone.
 *
 * @param WP_Post|null $original English post.
 * @param array        $texts    Fields of the Spanish post.
 * @return int
 */
$genaro_translate = static function ( $original, array $texts ) use ( $genaro_force, &$genaro_count ): int {
	if ( ! $original ) {
		WP_CLI::error( 'No English version of: ' . $texts['post_title'] );
	}
	$existing = (int) pll_get_post( $original->ID, 'es' );
	if ( $existing && ! $genaro_force ) {
		++$genaro_count['skipped'];
		return 0;
	}

	$id = wp_insert_post(
		wp_slash(
			$texts + array(
				'ID'          => $existing,
				'post_type'   => $original->post_type,
				'post_status' => 'publish',
				'menu_order'  => $original->menu_order,
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $texts['post_title'] . ': ' . $id->get_error_message() );
	}
	pll_set_post_language( $id, 'es' );
	pll_save_post_translations(
		array(
			'en' => $original->ID,
			'es' => $id,
		)
	);
	if ( has_post_thumbnail( $original ) ) {
		set_post_thumbnail( $id, get_post_thumbnail_id( $original ) );
	}

	++$genaro_count[ $existing ? 'updated' : 'created' ];
	return $id;
};

// Home page, with its own image for social networks.
$genaro_home = $genaro_translate(
	get_post( (int) get_option( 'page_on_front' ) ),
	array(
		'post_title'   => $genaro_es['home']['title'],
		'post_name'    => $genaro_es['home']['slug'],
		'post_excerpt' => $genaro_es['home']['excerpt'],
		'post_content' => file_get_contents( __DIR__ . '/es/home.html' ),
	)
);
if ( $genaro_home ) {
	$genaro_image = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_seed_file',
			'meta_value'  => $genaro_es['home']['image'],
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	)[0] ?? 0;
	if ( ! $genaro_image ) {
		$genaro_copy = wp_tempnam( $genaro_es['home']['image'] ); // WordPress moves the file it receives.
		copy( __DIR__ . '/images/' . $genaro_es['home']['image'], $genaro_copy );
		$genaro_image = media_handle_sideload(
			array(
				'name'     => $genaro_es['home']['image'],
				'tmp_name' => $genaro_copy,
			)
		);
		if ( is_wp_error( $genaro_image ) ) {
			WP_CLI::error( $genaro_image->get_error_message() );
		}
		update_post_meta( $genaro_image, '_seed_file', $genaro_es['home']['image'] );
		update_post_meta( $genaro_image, '_wp_attachment_image_alt', $genaro_es['home']['alt'] );
	}
	set_post_thumbnail( $genaro_home, $genaro_image );
}

$genaro_translate(
	$genaro_contact,
	array(
		'post_title'   => 'Contacto',
		'post_name'    => 'contacto',
		'post_content' => file_get_contents( __DIR__ . '/contact/es.html' ),
	)
);

foreach ( $genaro_es['projects'] as $genaro_item ) {
	$genaro_slug     = sanitize_title( $genaro_item['name'] );
	$genaro_original = get_page_by_path( $genaro_slug, OBJECT, 'project' );
	$genaro_id       = $genaro_translate(
		$genaro_original,
		array(
			'post_title'   => $genaro_item['name'],
			'post_name'    => "$genaro_slug-es",
			'post_excerpt' => $genaro_item['text'],
			'post_content' => $genaro_item['content'] ?? '',
		)
	);
	if ( ! $genaro_id ) {
		continue;
	}

	foreach ( array( 'layout', 'url', 'stack', 'icon', 'mobile_image' ) as $genaro_key ) {
		update_post_meta( $genaro_id, "project_$genaro_key", get_post_meta( $genaro_original->ID, "project_$genaro_key", true ) );
	}
	update_post_meta( $genaro_id, 'project_details', $genaro_item['details'] ?? '' );
	update_post_meta( $genaro_id, 'project_link_text', $genaro_item['link_text'] ?? get_post_meta( $genaro_original->ID, 'project_link_text', true ) );

	wp_set_object_terms( $genaro_id, wp_get_object_terms( $genaro_original->ID, 'project_type', array( 'fields' => 'ids' ) ), 'project_type' );
	$genaro_partners = wp_get_object_terms( $genaro_original->ID, 'project_partner', array( 'fields' => 'ids' ) );
	wp_set_object_terms( $genaro_id, array_filter( array_map( static fn( $term ) => (int) pll_get_term( $term, 'es' ), $genaro_partners ) ), 'project_partner' );
}

foreach ( $genaro_es['case_studies'] as $genaro_case ) {
	$genaro_original = get_page_by_path( $genaro_case['original'], OBJECT, 'case_study' );
	$genaro_figure   = $genaro_original && preg_match( '#<!-- wp:image .*?<!-- /wp:image -->#s', $genaro_original->post_content, $genaro_match ) ? $genaro_match[0] : '';
	$genaro_translate(
		$genaro_original,
		array(
			'post_title'   => $genaro_case['title'],
			'post_name'    => $genaro_case['slug'],
			'post_excerpt' => $genaro_case['excerpt'],
			'post_content' => str_replace( '{{image}}', $genaro_figure, file_get_contents( __DIR__ . "/es/case-studies/{$genaro_case['original']}.html" ) ),
		)
	);
}

// The tagline is a setting, not a post: Polylang keeps it in Languages > Translations.
$genaro_language = PLL()->model->languages->get( 'es' );
$genaro_strings  = new PLL_MO();
$genaro_strings->import_from_db( $genaro_language );
$genaro_tagline = get_option( 'blogdescription' );
if ( $genaro_force || $genaro_strings->translate( $genaro_tagline ) === $genaro_tagline ) {
	$genaro_strings->add_entry( $genaro_strings->make_entry( $genaro_tagline, $genaro_es['tagline'] ) );
	$genaro_strings->export_to_db( $genaro_language );
}
flush_rewrite_rules();

WP_CLI::success( sprintf( 'Spanish: %d created, %d updated, %d already there.', ...array_values( $genaro_count ) ) );
