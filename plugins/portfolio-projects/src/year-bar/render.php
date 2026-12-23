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

$genaro_pf_first = 2011;
$genaro_pf_span  = genaro_pf_year_number( '' ) - $genaro_pf_first;

// Position of a month on the scale, from 0 to 100.
$genaro_pf_place = static fn( $month ) => round( max( 0, min( 100, ( genaro_pf_year_number( $month ) - $genaro_pf_first ) / $genaro_pf_span * 100 ) ), 2 );

$genaro_pf_start  = $genaro_pf_place( $attributes['start'] );
$genaro_pf_end    = $genaro_pf_place( $attributes['end'] );
$genaro_pf_change = $attributes['lighterFrom'] ? $genaro_pf_place( $attributes['lighterFrom'] ) : $genaro_pf_end;

$genaro_pf_part = static fn( $css_class, $from, $to ) => $to > $from
	? sprintf( '<i class="%1$s" style="left:%2$s%%;width:%3$s%%"></i>', esc_attr( $css_class ), esc_attr( $from ), esc_attr( round( $to - $from, 2 ) ) )
	: '';

$genaro_pf_years = '';
if ( $attributes['showYears'] ) {
	for ( $genaro_pf_year = $genaro_pf_first; $genaro_pf_year - $genaro_pf_first < $genaro_pf_span; $genaro_pf_year += 3 ) {
		$genaro_pf_left = round( ( $genaro_pf_year - $genaro_pf_first ) / $genaro_pf_span * 100, 2 );
		if ( $genaro_pf_left <= 95 ) { // Closer to the edge it would not fit.
			$genaro_pf_years .= sprintf( '<span style="left:%1$s%%">%2$d</span>', esc_attr( $genaro_pf_left ), $genaro_pf_year );
		}
	}
	$genaro_pf_years = '<div class="pfp-years">' . $genaro_pf_years . '</div>';
}

printf(
	'<div %1$s aria-hidden="true">%2$s<div class="pfp-bar" style="--pfp-year:%3$s%%">%4$s%5$s</div><div class="pfp-ends"><span>%6$d</span><span>%7$s</span></div></div>',
	get_block_wrapper_attributes( array( 'class' => $attributes['highlight'] ? 'is-current' : '' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$genaro_pf_years, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	esc_attr( round( 100 / $genaro_pf_span, 3 ) ),
	$genaro_pf_part( 'pfp-bar__main', $genaro_pf_start, min( $genaro_pf_change, $genaro_pf_end ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	$genaro_pf_part( 'pfp-bar__light', max( $genaro_pf_change, $genaro_pf_start ), $genaro_pf_end ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	(int) $genaro_pf_first,
	esc_html__( 'Now', 'portfolio-projects' )
);
