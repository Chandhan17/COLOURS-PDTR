<?php

function colours_child_enqueue_styles() {
	wp_enqueue_style(
		'colours-child-style',
		get_stylesheet_uri(),
		array( 'astra-theme-css' ),
		wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'colours_child_enqueue_styles', 20 );
