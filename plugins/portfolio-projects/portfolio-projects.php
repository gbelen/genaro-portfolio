<?php
/**
 * Plugin Name:       Portfolio Projects
 * Plugin URI:        https://github.com/gbelen/genaro-portfolio
 * Description:       Projects and career blocks for the home page. Content lives in a plugin so it survives a theme change.
 * Version:           0.3.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Genaro Heredia Belen
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       portfolio-projects
 *
 * @package PortfolioProjects
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/templates.php';

/**
 * Registers the project post type.
 *
 * Projects have no page of their own: they only appear inside other pages.
 * The title is the name, the excerpt is the description, the featured image is
 * the screenshot and "Order" sets the position.
 */
function genaro_pf_register_post_type() {
	register_post_type(
		'project',
		array(
			'labels'        => array(
				'name'               => __( 'Projects', 'portfolio-projects' ),
				'singular_name'      => __( 'Project', 'portfolio-projects' ),
				'add_new_item'       => __( 'Add new project', 'portfolio-projects' ),
				'edit_item'          => __( 'Edit project', 'portfolio-projects' ),
				'all_items'          => __( 'All projects', 'portfolio-projects' ),
				'search_items'       => __( 'Search projects', 'portfolio-projects' ),
				'not_found'          => __( 'No projects found.', 'portfolio-projects' ),
				'featured_image'     => __( 'Screenshot', 'portfolio-projects' ),
				'set_featured_image' => __( 'Set screenshot', 'portfolio-projects' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_rest'  => true, // Required for the block editor.
			'menu_icon'     => 'dashicons-screenoptions',
			'menu_position' => 5,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
		)
	);
}
add_action( 'init', 'genaro_pf_register_post_type' );

/**
 * Registers the two ways to group projects.
 *
 * The name of a "Made with" term is the label visitors read, e.g. "With Ogilvy".
 */
function genaro_pf_register_taxonomies() {
	$common = array(
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'hierarchical'      => true, // Checkboxes in the editor, instead of free text.
	);

	register_taxonomy(
		'project_type',
		'project',
		array_merge(
			$common,
			array(
				'labels' => array(
					'name'          => __( 'Types', 'portfolio-projects' ),
					'singular_name' => __( 'Type', 'portfolio-projects' ),
				),
			)
		)
	);

	register_taxonomy(
		'project_partner',
		'project',
		array_merge(
			$common,
			array(
				'labels' => array(
					'name'          => __( 'Made with', 'portfolio-projects' ),
					'singular_name' => __( 'Made with', 'portfolio-projects' ),
				),
			)
		)
	);
}
add_action( 'init', 'genaro_pf_register_taxonomies' );

/**
 * The extra fields of a project.
 *
 * @return array<string, array{type: string, description: string, sanitize: callable}>
 */
function genaro_pf_fields() {
	return array(
		'project_layout'       => array(
			'type'        => 'string',
			'description' => __( 'How much room it gets: feature, card or list.', 'portfolio-projects' ),
			'sanitize'    => 'genaro_pf_sanitize_layout',
		),
		'project_url'          => array(
			'type'        => 'string',
			'description' => __( 'Link. Leave empty if the live site is no longer mine.', 'portfolio-projects' ),
			'sanitize'    => 'esc_url_raw',
		),
		'project_link_text'    => array(
			'type'        => 'string',
			'description' => __( 'Text of the link.', 'portfolio-projects' ),
			'sanitize'    => 'sanitize_text_field',
		),
		'project_details'      => array(
			'type'        => 'string',
			'description' => __( 'Short line under the name.', 'portfolio-projects' ),
			'sanitize'    => 'sanitize_text_field',
		),
		'project_stack'        => array(
			'type'        => 'string',
			'description' => __( 'Technologies, separated by commas.', 'portfolio-projects' ),
			'sanitize'    => 'sanitize_text_field',
		),
		'project_caption'      => array(
			'type'        => 'string',
			'description' => __( 'Text above the screenshot. Empty: the domain of the link.', 'portfolio-projects' ),
			'sanitize'    => 'sanitize_text_field',
		),
		'project_icon'         => array(
			'type'        => 'integer',
			'description' => __( 'Logo (image ID).', 'portfolio-projects' ),
			'sanitize'    => 'absint',
		),
		'project_mobile_image' => array(
			'type'        => 'integer',
			'description' => __( 'Phone screenshot (image ID).', 'portfolio-projects' ),
			'sanitize'    => 'absint',
		),
	);
}

/**
 * Only accepts the three known layouts.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function genaro_pf_sanitize_layout( $value ) {
	return in_array( $value, array( 'feature', 'card', 'list' ), true ) ? $value : 'card';
}

/**
 * Registers the fields as post meta, exposed in the REST API so the editor can change them.
 */
function genaro_pf_register_meta() {
	foreach ( genaro_pf_fields() as $key => $field ) {
		register_post_meta(
			'project',
			$key,
			array(
				'type'              => $field['type'],
				'description'       => $field['description'],
				'single'            => true,
				'default'           => 'integer' === $field['type'] ? 0 : ( 'project_layout' === $key ? 'card' : '' ),
				'show_in_rest'      => true,
				'sanitize_callback' => $field['sanitize'],
				'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
			)
		);
	}
}
add_action( 'init', 'genaro_pf_register_meta' );

/**
 * Registers the blocks from the compiled files (npm run build).
 */
function genaro_pf_register_blocks() {
	foreach ( array( 'projects', 'year-bar' ) as $name ) {
		if ( file_exists( __DIR__ . "/build/$name/block.json" ) ) {
			register_block_type( __DIR__ . "/build/$name" );
		}
	}
}
add_action( 'init', 'genaro_pf_register_blocks' );
