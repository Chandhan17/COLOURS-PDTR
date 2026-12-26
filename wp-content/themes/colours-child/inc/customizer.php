<?php

defined( 'ABSPATH' ) || exit;

/**
 * Register storefront image and wishlist page settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 * @return void
 */
function colours_child_customize_storefront( $wp_customize ) {
	$wp_customize->add_section(
		'colours_storefront',
		array(
			'title'    => __( 'COLOURS Storefront', 'colours-child' ),
			'priority' => 160,
		)
	);

	$wp_customize->add_setting(
		'colours_hero_image',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'colours_hero_image',
			array(
				'label'       => __( 'Homepage hero image', 'colours-child' ),
				'description' => __( 'Choose a replaceable editorial image for the homepage hero.', 'colours-child' ),
				'section'     => 'colours_storefront',
				'mime_type'   => 'image',
			)
		)
	);

	$wp_customize->add_setting(
		'colours_wishlist_page',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);

	$wp_customize->add_control(
		'colours_wishlist_page',
		array(
			'label'       => __( 'Wishlist page', 'colours-child' ),
			'description' => __( 'Select the page used by the header wishlist link.', 'colours-child' ),
			'section'     => 'colours_storefront',
			'type'        => 'dropdown-pages',
		)
	);
}
add_action( 'customize_register', 'colours_child_customize_storefront' );
