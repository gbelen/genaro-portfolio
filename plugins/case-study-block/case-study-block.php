<?php
/**
 * Plugin Name:       Case Study Block
 * Plugin URI:        https://github.com/gbelen/genaro-portfolio
 * Description:       Registers the "case_study" post type (URLs under /work/) and its summary data. Content lives in a plugin so it survives a theme change.
 * Version:           0.1.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Genaro Heredia Belen
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       case-study-block
 * Domain Path:       /languages
 *
 * @package CaseStudyBlock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the case_study post type.
 */
function genaro_cs_register_post_type() {
	register_post_type(
		'case_study',
		array(
			'labels'        => array(
				'name'          => __( 'Case studies', 'case-study-block' ),
				'singular_name' => __( 'Case study', 'case-study-block' ),
				'add_new_item'  => __( 'Add new case study', 'case-study-block' ),
				'edit_item'     => __( 'Edit case study', 'case-study-block' ),
				'all_items'     => __( 'All case studies', 'case-study-block' ),
			),
			'public'        => true,
			'has_archive'   => 'work',
			'rewrite'       => array(
				'slug'       => 'work',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-portfolio',
			'menu_position' => 5,
			'show_in_rest'  => true, // Required for the block editor.
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
			// Every new case study starts with this structure.
			// Part B adds the summary block at the top: array( 'genaro/case-study-summary' ).
			'template'      => array(
				array( 'core/heading', array( 'content' => 'Problem' ) ),
				array( 'core/paragraph', array( 'placeholder' => 'What was broken or missing, and for whom?' ) ),
				array( 'core/heading', array( 'content' => 'Solution' ) ),
				array( 'core/paragraph', array( 'placeholder' => 'What I built and the key technical decisions.' ) ),
				array( 'core/heading', array( 'content' => 'Result' ) ),
				array( 'core/paragraph', array( 'placeholder' => 'What changed. Numbers only if they are real and public.' ) ),
			),
		)
	);
}
add_action( 'init', 'genaro_cs_register_post_type' );

/**
 * Loads the translated labels before the post type uses them.
 */
function genaro_cs_load_texts() {
	load_plugin_textdomain( 'case-study-block', false, 'case-study-block/languages' );
}
add_action( 'init', 'genaro_cs_load_texts', 1 );

/**
 * Registers the summary fields as post meta, exposed in the REST API so the block editor can edit them.
 *
 * Stored as meta (not block attributes) so the home page and /work/ can read them
 * without parsing the post content.
 */
function genaro_cs_register_meta() {
	$auth = static function () {
		return current_user_can( 'edit_posts' );
	};

	$text_fields = array( 'client', 'role', 'years', 'key_result' );
	foreach ( $text_fields as $field ) {
		register_post_meta(
			'case_study',
			'csb_' . $field,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => $auth,
			)
		);
	}

	register_post_meta(
		'case_study',
		'csb_stack',
		array(
			'type'          => 'array',
			'single'        => true,
			'default'       => array(),
			'show_in_rest'  => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
			),
			'auth_callback' => $auth,
		)
	);

	register_post_meta(
		'case_study',
		'csb_links',
		array(
			'type'          => 'array',
			'single'        => true,
			'default'       => array(),
			'show_in_rest'  => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'label' => array( 'type' => 'string' ),
							'url'   => array(
								'type'   => 'string',
								'format' => 'uri',
							),
						),
					),
				),
			),
			'auth_callback' => $auth,
		)
	);
}
add_action( 'init', 'genaro_cs_register_meta' );

/**
 * On activation, register the post type and rebuild the rewrite rules so /work/ works right away.
 */
function genaro_cs_activate() {
	genaro_cs_register_post_type();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'genaro_cs_activate' );

/**
 * On deactivation, remove the /work/ rules.
 */
function genaro_cs_deactivate() {
	unregister_post_type( 'case_study' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'genaro_cs_deactivate' );
