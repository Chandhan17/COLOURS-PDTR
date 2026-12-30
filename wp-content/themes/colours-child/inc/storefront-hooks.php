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
 * Exclude invalid and placeholder attachments from the current product gallery.
 *
 * @param array     $gallery_image_ids Gallery attachment IDs.
 * @param WC_Product $product          Product object.
 * @return array
 */
function colours_child_filter_product_gallery_image_ids( $gallery_image_ids, $product ) {
	if (
		! function_exists( 'is_product' ) ||
		! is_product() ||
		! ( $product instanceof WC_Product ) ||
		$product->get_id() !== absint( get_queried_object_id() ) ||
		! is_array( $gallery_image_ids )
	) {
		return $gallery_image_ids;
	}

	$featured_image_id       = absint( $product->get_image_id() );
	$placeholder_image_id    = absint( get_option( 'woocommerce_placeholder_image' ) );
	$placeholder_image_url   = function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src() : '';
	$placeholder_image_path  = wp_parse_url( $placeholder_image_url, PHP_URL_PATH );
	$placeholder_image_name  = basename( (string) $placeholder_image_path );
	$placeholder_image_name  = preg_replace( '/-\d+x\d+(?=\.[^.]+$)/', '', $placeholder_image_name );
	$valid_gallery_image_ids = array();

	foreach ( $gallery_image_ids as $gallery_image_id ) {
		$gallery_image_id = absint( $gallery_image_id );

		if (
			! $gallery_image_id ||
			$gallery_image_id === $featured_image_id ||
			( $placeholder_image_id && $gallery_image_id === $placeholder_image_id ) ||
			! wp_attachment_is_image( $gallery_image_id )
		) {
			continue;
		}

		$image_source = wp_get_attachment_image_src( $gallery_image_id, 'full' );

		if ( false === $image_source || empty( $image_source[0] ) ) {
			continue;
		}

		$image_path = wp_parse_url( $image_source[0], PHP_URL_PATH );
		$image_name = basename( (string) $image_path );
		$image_name = preg_replace( '/-\d+x\d+(?=\.[^.]+$)/', '', $image_name );

		if ( $placeholder_image_name && $image_name === $placeholder_image_name ) {
			continue;
		}

		$valid_gallery_image_ids[] = $gallery_image_id;
	}

	return $valid_gallery_image_ids;
}
add_filter( 'woocommerce_product_gallery_attachment_ids', 'colours_child_filter_product_gallery_image_ids', 10, 2 );

/**
 * Hide the SKU label when the current product has no SKU.
 *
 * @param bool $enabled Whether SKU output is enabled.
 * @return bool
 */
function colours_child_hide_missing_product_sku( $enabled ) {
	if (
		! $enabled ||
		! function_exists( 'is_product' ) ||
		! is_product() ||
		! function_exists( 'wc_get_product' )
	) {
		return $enabled;
	}

	$product = wc_get_product( get_queried_object_id() );

	if ( ! ( $product instanceof WC_Product ) || '' !== $product->get_sku() ) {
		return $enabled;
	}

	return false;
}
add_filter( 'wc_product_sku_enabled', 'colours_child_hide_missing_product_sku' );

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
