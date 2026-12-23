<?php
/**
 * Loads projects.json and its images into WordPress.
 *
 * Runs through WP-CLI:  wp eval-file wp-content/seed/projects.php [force]
 * Without "force", projects that already exist are left alone.
 *
 * @package GenaroPortfolio
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$genaro_force    = in_array( 'force', $args, true );
$genaro_projects = json_decode( file_get_contents( __DIR__ . '/projects.json' ), true, 512, JSON_THROW_ON_ERROR );

/**
 * Adds an image to the Media Library, or finds it if a previous run added it.
 *
 * @param string $file File name inside images/.
 * @param string $alt  Alternative text.
 * @return int Attachment ID.
 */
$genaro_image = static function ( string $file, string $alt = '' ): int {
	$found = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_seed_file',
			'meta_value'  => $file,
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $found ) {
		return $found[0];
	}

	// WordPress moves the file it receives, so it gets a copy.
	$copy = wp_tempnam( $file );
	copy( __DIR__ . '/images/' . $file, $copy );
	$id = media_handle_sideload(
		array(
			'name'     => $file,
			'tmp_name' => $copy,
		)
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( "$file: " . $id->get_error_message() );
	}
	update_post_meta( $id, '_seed_file', $file );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
};

/**
 * Finds or creates a term, and returns its ID.
 *
 * @param string $name     Term name.
 * @param string $taxonomy Taxonomy.
 * @return int
 */
$genaro_term = static function ( string $name, string $taxonomy ): int {
	$term = get_term_by( 'name', $name, $taxonomy );
	if ( $term ) {
		return $term->term_id;
	}
	$new = wp_insert_term( $name, $taxonomy );
	if ( is_wp_error( $new ) ) {
		WP_CLI::error( "$name: " . $new->get_error_message() );
	}
	return $new['term_id'];
};

$genaro_count = array(
	'created' => 0,
	'updated' => 0,
	'skipped' => 0,
);

foreach ( $genaro_projects as $genaro_index => $genaro_item ) {
	$genaro_slug     = sanitize_title( $genaro_item['name'] );
	$genaro_existing = get_posts(
		array(
			'post_type'   => 'project',
			'post_status' => 'any',
			'name'        => $genaro_slug,
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);

	if ( $genaro_existing && ! $genaro_force ) {
		++$genaro_count['skipped'];
		continue;
	}

	$genaro_meta = array( 'project_layout' => $genaro_item['layout'] );
	foreach ( array( 'url', 'link_text', 'details', 'stack' ) as $genaro_key ) {
		$genaro_meta[ "project_$genaro_key" ] = $genaro_item[ $genaro_key ] ?? '';
	}
	$genaro_meta['project_icon']         = isset( $genaro_item['icon'] ) ? $genaro_image( $genaro_item['icon'] ) : 0;
	$genaro_meta['project_mobile_image'] = isset( $genaro_item['mobile_image'] ) ? $genaro_image( $genaro_item['mobile_image'], $genaro_item['mobile_alt'] ?? '' ) : 0;

	$genaro_id = wp_insert_post(
		wp_slash(
			array(
				'ID'           => $genaro_existing[0] ?? 0,
				'post_type'    => 'project',
				'post_status'  => 'publish',
				'post_title'   => $genaro_item['name'],
				'post_name'    => $genaro_slug,
				'post_excerpt' => $genaro_item['text'] ?? '',
				'post_content' => $genaro_item['content'] ?? '',
				'menu_order'   => $genaro_item['order'] ?? ( $genaro_index + 1 ) * 10, // Later projects set "order" to go in between.
				'meta_input'   => $genaro_meta,
			)
		),
		true
	);
	if ( is_wp_error( $genaro_id ) ) {
		WP_CLI::error( $genaro_item['name'] . ': ' . $genaro_id->get_error_message() );
	}

	wp_set_object_terms( $genaro_id, $genaro_term( $genaro_item['type'], 'project_type' ), 'project_type' );
	wp_set_object_terms(
		$genaro_id,
		isset( $genaro_item['partner'] ) ? $genaro_term( $genaro_item['partner'], 'project_partner' ) : array(),
		'project_partner'
	);

	if ( isset( $genaro_item['image'] ) ) {
		set_post_thumbnail( $genaro_id, $genaro_image( $genaro_item['image'], $genaro_item['alt'] ?? '' ) );
	} else {
		delete_post_thumbnail( $genaro_id );
	}

	++$genaro_count[ $genaro_existing ? 'updated' : 'created' ];
}

WP_CLI::success( sprintf( 'Projects: %d created, %d updated, %d already there.', ...array_values( $genaro_count ) ) );
