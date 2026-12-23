<?php
/**
 * Draws the Projects block.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused).
 * @var WP_Block $block      Block instance.
 *
 * @package PortfolioProjects
 */

defined( 'ABSPATH' ) || exit;

$genaro_pf_layout   = $attributes['layout'];
$genaro_pf_projects = genaro_pf_get_projects( $attributes['projectType'], $genaro_pf_layout );

if ( ! $genaro_pf_projects ) {
	return;
}

// List items need a list around them; large projects are articles on their own.
$genaro_pf_tag = 'feature' === $genaro_pf_layout ? 'div' : ( 'list' === $genaro_pf_layout ? 'dl' : 'ul' );

$genaro_pf_html = 'list' === $genaro_pf_layout
	? genaro_pf_render_list( $genaro_pf_projects )
	: implode( '', array_map( "genaro_pf_render_{$genaro_pf_layout}", $genaro_pf_projects ) );

printf(
	'<%1$s %2$s>%3$s</%1$s>',
	$genaro_pf_tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of three fixed tags.
	get_block_wrapper_attributes( array( 'class' => 'pfp-' . $genaro_pf_layout . 's' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$genaro_pf_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in each template function.
);
