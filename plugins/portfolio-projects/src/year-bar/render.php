<?php
/**
 * Draws the Year bar block.
 *
 * Hidden from screen readers: the dates are already written next to it.
 *
 * @var array $attributes Block attributes.
 *
 * @package PortfolioProjects
 */

defined( 'ABSPATH' ) || exit;

$pfp_first = 2011;
$pfp_span  = pfp_year_number( '' ) - $pfp_first;

// Position of a month on the scale, from 0 to 100.
$pfp_place = static fn( $month ) => round( max( 0, min( 100, ( pfp_year_number( $month ) - $pfp_first ) / $pfp_span * 100 ) ), 2 );

$pfp_start  = $pfp_place( $attributes['start'] );
$pfp_end    = $pfp_place( $attributes['end'] );
$pfp_change = $attributes['lighterFrom'] ? $pfp_place( $attributes['lighterFrom'] ) : $pfp_end;

$pfp_part = static fn( $css_class, $from, $to ) => $to > $from
	? sprintf( '<i class="%1$s" style="left:%2$s%%;width:%3$s%%"></i>', esc_attr( $css_class ), esc_attr( $from ), esc_attr( round( $to - $from, 2 ) ) )
	: '';

$pfp_years = '';
if ( $attributes['showYears'] ) {
	for ( $pfp_year = $pfp_first; $pfp_year - $pfp_first < $pfp_span; $pfp_year += 3 ) {
		$pfp_left = round( ( $pfp_year - $pfp_first ) / $pfp_span * 100, 2 );
		if ( $pfp_left <= 95 ) { // Closer to the edge it would not fit.
			$pfp_years .= sprintf( '<span style="left:%1$s%%">%2$d</span>', esc_attr( $pfp_left ), $pfp_year );
		}
	}
	$pfp_years = '<div class="pfp-years">' . $pfp_years . '</div>';
}

printf(
	'<div %1$s aria-hidden="true">%2$s<div class="pfp-bar" style="--pfp-year:%3$s%%">%4$s%5$s</div><div class="pfp-ends"><span>%6$d</span><span>%7$s</span></div></div>',
	get_block_wrapper_attributes( array( 'class' => $attributes['highlight'] ? 'is-current' : '' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$pfp_years, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	esc_attr( round( 100 / $pfp_span, 3 ) ),
	$pfp_part( 'pfp-bar__main', $pfp_start, min( $pfp_change, $pfp_end ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$pfp_part( 'pfp-bar__light', max( $pfp_change, $pfp_start ), $pfp_end ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	(int) $pfp_first,
	esc_html__( 'Now', 'portfolio-projects' )
);
