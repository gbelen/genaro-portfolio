<?php
/**
 * Title: Header bar
 * Slug: genaro/header-bar
 * Inserter: no
 *
 * Logo, menu button (phones and tablets) and section links.
 * HTML templates can't run PHP, so this pattern builds the URLs.
 *
 * @package Genaro
 */

$genaro_links = array(
	'stores'   => __( 'Stores', 'genaro' ),
	'websites' => __( 'Websites', 'genaro' ),
	'work'     => __( 'Products', 'genaro' ),
	'services' => __( 'Services', 'genaro' ),
	'career'   => __( 'Experience', 'genaro' ),
	'contact'  => __( 'Contact', 'genaro' ),
);
?>
<!-- wp:html -->
<a href="<?php echo esc_url( genaro_home_url() ); ?>" rel="home" class="genaro-logo"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo.svg' ) ); ?>" alt="<?php esc_attr_e( 'Genaro web development, home', 'genaro' ); ?>" width="148" height="39"></a>
<button class="genaro-toggle" type="button" aria-label="<?php esc_attr_e( 'Menu', 'genaro' ); ?>" aria-expanded="false" aria-controls="site-menu"><span></span><span></span><span></span></button>
<!-- /wp:html -->

<!-- wp:group {"anchor":"site-menu","className":"genaro-menu","layout":{"type":"default"}} -->
<div class="wp-block-group genaro-menu" id="site-menu">
	<!-- wp:navigation {"overlayMenu":"never","ariaLabel":"Main"} -->
<?php foreach ( $genaro_links as $genaro_anchor => $genaro_label ) : ?>
		<!-- wp:navigation-link 
		<?php
		echo wp_json_encode(
			array(
				'label' => $genaro_label,
				'url'   => genaro_home_url() . '#' . $genaro_anchor,
				'kind'  => 'custom',
			),
			JSON_UNESCAPED_SLASHES
		);
		?>
								/-->
<?php endforeach; ?>
	<!-- /wp:navigation -->
</div>
<!-- /wp:group -->
<?php if ( function_exists( 'pll_the_languages' ) ) : ?>

<!-- wp:polylang/language-switcher {"layout":"horizontal","hide_current":true,"className":"genaro-language"} /-->
<?php endif; ?>
