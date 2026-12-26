<?php

defined( 'ABSPATH' ) || exit;

/**
 * Register navigation locations for storefront menus.
 *
 * @return void
 */
function colours_child_register_storefront_menus() {
	register_nav_menus(
		array(
			'colours_categories' => __( 'COLOURS Product Categories', 'colours-child' ),
			'colours_brands'     => __( 'COLOURS Brands', 'colours-child' ),
		)
	);
}
add_action( 'after_setup_theme', 'colours_child_register_storefront_menus', 20 );

/**
 * Remove Astra header output before rendering the custom header.
 *
 * @return void
 */
function colours_child_remove_astra_header() {
	remove_action( 'astra_header', 'astra_header_markup' );

	if ( class_exists( 'Astra_Mobile_Header' ) ) {
		$mobile_header = Astra_Mobile_Header::get_instance();
		remove_action( 'astra_header', array( $mobile_header, 'mobile_header_markup' ), 5 );
	}

	if ( class_exists( 'Astra_Builder_Header' ) ) {
		$builder_header = Astra_Builder_Header::get_instance();
		remove_action( 'astra_header', array( $builder_header, 'global_astra_header' ), 0 );
		remove_action( 'astra_header', array( $builder_header, 'header_builder_markup' ) );
	}

	if ( class_exists( 'Astra_Ext_Transparent_Header_Markup' ) ) {
		$transparent_header = Astra_Ext_Transparent_Header_Markup::get_instance();
		remove_action( 'astra_header', array( $transparent_header, 'transparent_header_logo' ), 1 );
	}
}
add_action( 'astra_header_before', 'colours_child_remove_astra_header', 0 );

/**
 * Render the COLOURS storefront header in Astra's header hook.
 *
 * @return void
 */
function colours_child_render_storefront_header() {
	get_template_part( 'template-parts/header/site-header' );
}
add_action( 'astra_header', 'colours_child_render_storefront_header', 10 );

/**
 * Refresh the custom cart count when WooCommerce cart fragments are updated.
 *
 * @param array $fragments Cart fragments.
 * @return array
 */
function colours_child_update_cart_count_fragment( $fragments ) {
	if ( ! function_exists( 'WC' ) ) {
		return $fragments;
	}

	$woocommerce = WC();

	if ( ! $woocommerce || ! isset( $woocommerce->cart ) || ! $woocommerce->cart ) {
		return $fragments;
	}

	$cart_count = $woocommerce->cart->get_cart_contents_count();
	$fragments['span.colours-header__cart-count'] = sprintf(
		'<span class="colours-header__cart-count" aria-live="polite" aria-atomic="true">%s</span>',
		esc_html( number_format_i18n( $cart_count ) )
	);

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'colours_child_update_cart_count_fragment' );

/**
 * Remove Astra footer output before rendering the COLOURS footer.
 *
 * @return void
 */
function colours_child_remove_astra_footer() {
	remove_action( 'astra_footer', 'astra_footer_markup' );

	if ( class_exists( 'Astra_Builder_Footer' ) ) {
		$builder_footer = Astra_Builder_Footer::get_instance();
		remove_action( 'astra_footer', array( $builder_footer, 'footer_markup' ), 10 );
	}
}
add_action( 'astra_footer_before', 'colours_child_remove_astra_footer', 0 );

/**
 * Render the COLOURS footer in Astra's footer hook.
 *
 * @return void
 */
function colours_child_render_storefront_footer() {
	get_template_part( 'template-parts/footer/site-footer' );
}
add_action( 'astra_footer', 'colours_child_render_storefront_footer', 10 );
