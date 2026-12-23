<?php
/**
 * Loads case-studies.json and the texts in case-studies/ into WordPress.
 *
 * Runs through WP-CLI:  wp eval-file wp-content/seed/case-studies.php [force]
 * Without "force", case studies that already exist are left alone.
 *
 * Runs after projects.php: each case study shows the image of the project with
 * the same slug, in the place marked with {{image}}.
 *
 * @package GenaroPortfolio
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$genaro_force = in_array( 'force', $args, true );
$genaro_cases = json_decode( file_get_contents( __DIR__ . '/case-studies.json' ), true, 512, JSON_THROW_ON_ERROR );
$genaro_count = array(
	'created' => 0,
	'updated' => 0,
	'skipped' => 0,
);

foreach ( $genaro_cases as $genaro_case ) {
	$genaro_existing = get_posts(
		array(
			'post_type'   => 'case_study',
			'post_status' => 'any',
			'name'        => $genaro_case['slug'],
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $genaro_existing && ! $genaro_force ) {
		++$genaro_count['skipped'];
		continue;
	}

	$genaro_project = get_page_by_path( $genaro_case['slug'], OBJECT, 'project' );
	$genaro_image   = $genaro_project ? (int) get_post_thumbnail_id( $genaro_project ) : 0;
	$genaro_figure  = '';
	if ( $genaro_image ) {
		$genaro_figure = sprintf(
			'<!-- wp:image {"id":%1$d,"sizeSlug":"full","linkDestination":"none","align":"wide"} -->' . "\n"
			. '<figure class="wp-block-image alignwide size-full"><img src="%2$s" alt="%3$s" class="wp-image-%1$d"/></figure>' . "\n"
			. '<!-- /wp:image -->',
			$genaro_image,
			esc_url( wp_get_attachment_image_url( $genaro_image, 'full' ) ),
			esc_attr( get_post_meta( $genaro_image, '_wp_attachment_image_alt', true ) )
		);
	}

	$genaro_id = wp_insert_post(
		wp_slash(
			array(
				'ID'           => $genaro_existing[0] ?? 0,
				'post_type'    => 'case_study',
				'post_status'  => 'publish',
				'post_title'   => $genaro_case['title'],
				'post_name'    => $genaro_case['slug'],
				'post_excerpt' => $genaro_case['excerpt'],
				'post_content' => str_replace( '{{image}}', $genaro_figure, file_get_contents( __DIR__ . "/case-studies/{$genaro_case['slug']}.html" ) ),
			)
		),
		true
	);
	if ( is_wp_error( $genaro_id ) ) {
		WP_CLI::error( $genaro_case['slug'] . ': ' . $genaro_id->get_error_message() );
	}
	if ( $genaro_image ) {
		set_post_thumbnail( $genaro_id, $genaro_image );
	}

	++$genaro_count[ $genaro_existing ? 'updated' : 'created' ];
}

WP_CLI::success( sprintf( 'Case studies: %d created, %d updated, %d already there.', ...array_values( $genaro_count ) ) );
