<?php
/**
 * The two messages of WP-CLI that the seed files use, for servers without it.
 *
 * @package GenaroPortfolio
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound

/**
 * Stands in for WP-CLI. Loaded only by add-projects.php.
 */
class WP_CLI {

	/**
	 * Ends with an error.
	 *
	 * @param string $message Reason.
	 */
	public static function error( $message ) {
		genaro_add_stop( $message );
	}

	/**
	 * Prints a message.
	 *
	 * @param string $message Result.
	 */
	public static function success( $message ) {
		echo esc_html( "Success: $message" ), "\n";
	}
}
