<?php
/**
 * Reads projects and turns each one into HTML.
 *
 * @package PortfolioProjects
 */

defined( 'ABSPATH' ) || exit;

/**
 * Projects of one type, in the order set in the admin.
 *
 * @param string $type   Slug of the project type.
 * @param string $layout feature, card or list to filter by size; wall for all of them.
 * @return WP_Post[]
 */
function genaro_pf_get_projects( $type, $layout ) {
	$projects = get_posts(
		array(
			'post_type'   => 'project',
			'lang'        => genaro_pf_default_language(),
			'numberposts' => 100,
			'orderby'     => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'tax_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- A few dozen posts.
				array(
					'taxonomy' => 'project_type',
					'field'    => 'slug',
					'terms'    => $type,
				),
			),
		)
	);

	if ( 'wall' === $layout ) {
		return array_map( 'genaro_pf_translate', $projects );
	}

	// Filtered here and not in the query: a project saved with the default size has no meta row to find.
	$projects = array_filter(
		$projects,
		static fn( $project ) => genaro_pf_field( $project, 'layout' ) === $layout
	);
	return array_map( 'genaro_pf_translate', array_values( $projects ) );
}

/**
 * One field of a project.
 *
 * @param WP_Post $project Project.
 * @param string  $name    Field name without the "project_" prefix.
 * @return mixed
 */
function genaro_pf_field( $project, $name ) {
	return get_post_meta( $project->ID, 'project_' . $name, true );
}

/**
 * Who it was made with, e.g. "With Ogilvy".
 *
 * @param WP_Post $project Project.
 * @return string
 */
function genaro_pf_partner( $project ) {
	$terms = get_the_terms( $project, 'project_partner' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}

	// A project without a translation still shows its label in the language of the page.
	$translated = function_exists( 'pll_get_term' ) ? pll_get_term( $terms[0]->term_id, genaro_pf_language() ) : 0;
	return $translated ? get_term( $translated )->name : $terms[0]->name;
}

/**
 * Screenshot with rounded corners. Empty if the project has no image.
 *
 * @param WP_Post $project Project.
 * @param string  $sizes   Value of the image "sizes" attribute.
 * @return string
 */
function genaro_pf_shot( $project, $sizes ) {
	$image = get_the_post_thumbnail(
		$project,
		'full',
		array(
			'loading' => 'lazy',
			'sizes'   => $sizes,
		)
	);
	if ( ! $image ) {
		return '';
	}

	return '<div class="pfp-shot">' . $image . '</div>';
}

/**
 * Large project: screenshot on one side and text on the other.
 *
 * @param WP_Post $project Project.
 * @return string
 */
function genaro_pf_render_feature( $project ) {
	$url   = genaro_pf_field( $project, 'url' );
	$shot  = genaro_pf_shot( $project, '(min-width: 900px) 60vw, 90vw' );
	$phone = wp_get_attachment_image(
		genaro_pf_field( $project, 'mobile_image' ),
		'full',
		false,
		array(
			'class'   => 'pfp-feature__phone',
			'loading' => 'lazy',
			'sizes'   => '(min-width: 900px) 15vw, 22vw',
		)
	);
	$label = implode( '. ', array_filter( array( genaro_pf_partner( $project ), genaro_pf_field( $project, 'details' ) ) ) );

	$html = '<article class="pfp-feature">';

	if ( $url ) {
		$html .= sprintf(
			'<a class="pfp-feature__media" href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( $url ),
			/* translators: %s: project name. */
			esc_attr( sprintf( __( 'Visit %s', 'portfolio-projects' ), get_the_title( $project ) ) ),
			$shot . $phone
		);
	} else {
		$html .= sprintf( '<div class="pfp-feature__media%1$s">%2$s</div>', $phone ? ' has-phone' : '', $shot . $phone );
	}

	$html .= '<div class="pfp-feature__text">'
		. '<h3 class="pfp-feature__name">' . esc_html( get_the_title( $project ) ) . '</h3>'
		. ( $label ? '<p class="pfp-label">' . esc_html( $label ) . '</p>' : '' )
		. '<p>' . esc_html( $project->post_excerpt ) . '</p>';

	if ( $url ) {
		$text  = genaro_pf_field( $project, 'link_text' );
		$html .= sprintf(
			'<a class="pfp-button" href="%1$s">%2$s</a>',
			esc_url( $url ),
			esc_html( $text ? $text : __( 'Visit website', 'portfolio-projects' ) )
		);
	}

	return $html . '</div></article>';
}

/**
 * Card: small screenshot, name, label and one sentence.
 *
 * @param WP_Post $project Project.
 * @return string
 */
function genaro_pf_render_card( $project ) {
	$url   = genaro_pf_field( $project, 'url' );
	$shot  = genaro_pf_shot( $project, '(min-width: 960px) 30vw, (min-width: 600px) 45vw, 90vw' );
	$inner = $shot . '<strong class="pfp-card__name">' . esc_html( get_the_title( $project ) ) . '</strong>';

	return sprintf(
		'<li class="pfp-card%1$s">%2$s%3$s%4$s</li>',
		$shot ? '' : ' has-no-image',
		$url ? '<a href="' . esc_url( $url ) . '">' . $inner . '</a>' : $inner,
		genaro_pf_partner( $project ) ? '<span class="pfp-label">' . esc_html( genaro_pf_partner( $project ) ) . '</span>' : '',
		$project->post_excerpt ? '<p>' . esc_html( $project->post_excerpt ) . '</p>' : ''
	);
}

/**
 * Names only, grouped by who they were made with.
 *
 * @param WP_Post[] $projects Projects.
 * @return string
 */
function genaro_pf_render_list( $projects ) {
	$groups = array();
	foreach ( $projects as $project ) {
		$name = esc_html( get_the_title( $project ) );
		$url  = genaro_pf_field( $project, 'url' );

		$groups[ genaro_pf_partner( $project ) ][] = $url ? '<a href="' . esc_url( $url ) . '">' . $name . '</a>' : $name;
	}

	$html = '';
	foreach ( $groups as $partner => $names ) {
		$html .= '<div><dt>' . esc_html( $partner ) . '</dt><dd>' . implode( ', ', $names ) . '</dd></div>';
	}
	return $html;
}

/**
 * Product tile: logo, name, what it is, technologies and a picture.
 *
 * Without a screenshot, the content written in the editor takes its place. With one, a large
 * tile shows that content below.
 *
 * @param WP_Post $project Project.
 * @return string
 */
function genaro_pf_render_wall( $project ) {
	$is_large = 'feature' === genaro_pf_field( $project, 'layout' );
	$url      = genaro_pf_field( $project, 'url' );
	$details  = genaro_pf_field( $project, 'details' );
	$stack    = genaro_pf_field( $project, 'stack' );
	$icon     = wp_get_attachment_image(
		genaro_pf_field( $project, 'icon' ),
		'full',
		false,
		array(
			'alt'     => '',
			'loading' => 'lazy',
		)
	);

	if ( ! $icon ) {
		$icon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6l6 6-6 6M12 18h8"/></svg>';
	}

	$link = '';
	if ( $url ) {
		$text = genaro_pf_field( $project, 'link_text' );
		$link = sprintf(
			'<a class="%1$s" href="%2$s">%3$s</a>',
			$is_large ? 'pfp-button' : 'pfp-tile__link',
			esc_url( $url ),
			esc_html( $text ? $text : __( 'Visit website', 'portfolio-projects' ) )
		);
	}

	// A published case study with the same slug gets its link here.
	$case = post_type_exists( 'case_study' ) ? get_page_by_path( genaro_pf_slug( $project ), OBJECT, 'case_study' ) : null;
	$case = $case ? genaro_pf_translate( $case ) : null;
	if ( $case && 'publish' === $case->post_status ) {
		$link .= sprintf(
			'<a class="pfp-tile__link" href="%1$s">%2$s</a>',
			esc_url( get_permalink( $case ) ),
			/* translators: %s: name of the product. */
			esc_html( sprintf( __( 'Read the %s case study', 'portfolio-projects' ), get_the_title( $project ) ) )
		);
	}

	$picture = get_the_post_thumbnail(
		$project,
		'full',
		array(
			'loading' => 'lazy',
			'sizes'   => $is_large ? '(min-width: 760px) 50vw, 90vw' : '(min-width: 760px) 40vw, 90vw',
		)
	);
	$content = $project->post_content ? do_blocks( $project->post_content ) : '';
	$content = str_replace( '<img ', '<img loading="lazy" ', $content ); // Always far from the top of the page.
	$content = wp_filter_content_tags( $content );
	$more    = '';
	if ( ! $picture ) {
		$picture = $content;
	} elseif ( $is_large ) {
		$more = $content;
	}

	return sprintf( '<li class="pfp-tile%1$s" id="project-%2$s">', $is_large ? ' is-large' : '', esc_attr( genaro_pf_slug( $project ) ) )
		. '<div class="pfp-tile__text"><span class="pfp-tile__icon">' . $icon . '</span>'
		. '<h3 class="pfp-tile__name">' . esc_html( get_the_title( $project ) ) . '</h3>'
		. ( $details ? '<p class="pfp-tile__kind">' . esc_html( $details ) . '</p>' : '' )
		. '<p>' . esc_html( $project->post_excerpt ) . '</p>'
		. ( $stack ? '<p class="pfp-tile__stack">' . esc_html( $stack ) . '</p>' : '' )
		. $link . '</div>'
		. ( $picture ? '<div class="pfp-tile__picture">' . $picture . '</div>' : '' )
		. ( $more ? '<div class="pfp-tile__more">' . $more . '</div>' : '' )
		. '</li>';
}

/**
 * A month as a decimal year: "2016-07" is 2016.5. Empty means today.
 *
 * @param string $month Month as YYYY-MM.
 * @return float
 */
function genaro_pf_year_number( $month ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})$/', $month, $parts ) ) {
		return (int) wp_date( 'Y' ) + (int) wp_date( 'z' ) / 365;
	}
	return (int) $parts[1] + ( (int) $parts[2] - 1 ) / 12;
}
