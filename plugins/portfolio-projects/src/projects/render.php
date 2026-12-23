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

$pfp_layout   = $attributes['layout'];
$pfp_projects = pfp_get_projects( $attributes['projectType'], $pfp_layout );

if ( ! $pfp_projects ) {
	return;
}

// List items need a list around them; large projects are articles on their own.
$pfp_tag = 'feature' === $pfp_layout ? 'div' : ( 'list' === $pfp_layout ? 'dl' : 'ul' );

$pfp_html = 'list' === $pfp_layout
	? pfp_render_list( $pfp_projects )
	: implode( '', array_map( "pfp_render_{$pfp_layout}", $pfp_projects ) );

printf(
	'<%1$s %2$s>%3$s</%1$s>',
	$pfp_tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of three fixed tags.
	get_block_wrapper_attributes( array( 'class' => 'pfp-' . $pfp_layout . 's' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by WordPress.
	$pfp_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in each template function.
);
