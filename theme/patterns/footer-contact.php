<?php
/**
 * Title: Footer contact
 * Slug: genaro/footer-contact
 * Inserter: no
 *
 * Shows the "Contact" pattern in the language of the page. Its text is edited
 * in Appearance > Editor > Patterns, not here.
 *
 * @package Genaro
 */

$genaro_contact = get_page_by_path( 'contact', OBJECT, 'wp_block' );
if ( ! $genaro_contact ) {
	return;
}

$genaro_contact_id = function_exists( 'pll_get_post' ) ? pll_get_post( $genaro_contact->ID ) : 0;
?>
<!-- wp:block {"ref":<?php echo (int) ( $genaro_contact_id ? $genaro_contact_id : $genaro_contact->ID ); ?>} /-->
