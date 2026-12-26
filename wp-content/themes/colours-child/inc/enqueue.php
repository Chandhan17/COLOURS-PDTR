<?php

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue COLOURS Child frontend assets.
 *
 * @return void
 */
function colours_child_enqueue_assets() {
	if ( is_admin() ) {
		return;
	}

	$theme_directory = get_stylesheet_directory();
	$theme_uri       = get_stylesheet_directory_uri();
	$stylesheet_path = $theme_directory . '/style.css';
	$base_css_path   = $theme_directory . '/assets/css/base.css';
	$script_path     = $theme_directory . '/assets/js/storefront.js';

	wp_enqueue_style(
		'colours-child-style',
		get_stylesheet_uri(),
		array( 'astra-theme-css' ),
		filemtime( $stylesheet_path )
	);

	wp_enqueue_style(
		'colours-base',
		$theme_uri . '/assets/css/base.css',
		array( 'colours-child-style' ),
		filemtime( $base_css_path )
	);

	wp_enqueue_script(
		'colours-storefront',
		$theme_uri . '/assets/js/storefront.js',
		array(),
		filemtime( $script_path ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'colours_child_enqueue_assets', 20 );
