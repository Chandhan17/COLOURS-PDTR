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
	$header_css_path = $theme_directory . '/assets/css/components/header.css';
	$header_js_path  = $theme_directory . '/assets/js/components/header.js';
	$footer_css_path = $theme_directory . '/assets/css/components/footer.css';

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

	wp_enqueue_style(
		'colours-header',
		$theme_uri . '/assets/css/components/header.css',
		array( 'colours-base' ),
		filemtime( $header_css_path )
	);

	wp_enqueue_style(
		'colours-footer',
		$theme_uri . '/assets/css/components/footer.css',
		array( 'colours-base' ),
		filemtime( $footer_css_path )
	);

	wp_enqueue_script(
		'colours-storefront',
		$theme_uri . '/assets/js/storefront.js',
		array(),
		filemtime( $script_path ),
		true
	);

	wp_enqueue_script(
		'colours-header',
		$theme_uri . '/assets/js/components/header.js',
		array( 'colours-storefront' ),
		filemtime( $header_js_path ),
		true
	);

	if ( function_exists( 'is_cart' ) && is_cart() ) {
		$cart_css_path = $theme_directory . '/assets/css/components/cart.css';

		if ( file_exists( $cart_css_path ) ) {
			wp_enqueue_style(
				'colours-cart',
				$theme_uri . '/assets/css/components/cart.css',
				array( 'colours-base' ),
				filemtime( $cart_css_path )
			);
		} else {
			error_log( 'COLOURS cart stylesheet is missing.' );
		}

		$cart_count_js_path = $theme_directory . '/assets/js/components/cart-count.js';

		if ( file_exists( $cart_count_js_path ) ) {
			wp_enqueue_script(
				'colours-cart-count',
				$theme_uri . '/assets/js/components/cart-count.js',
				array( 'wc-blocks-data-store' ),
				filemtime( $cart_count_js_path ),
				true
			);
		} else {
			error_log( 'COLOURS cart count script is missing.' );
		}
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$filter_module_path = $theme_directory . '/assets/js/components/catalog-filter-deferred.js';
		$filter_css_path    = $theme_directory . '/assets/css/components/catalog-filter-deferred.css';
		$filter_modules    = array(
			'woocommerce/product-filters',
			'@wordpress/interactivity',
		);

		if ( ! file_exists( $filter_module_path ) || ! file_exists( $filter_css_path ) ) {
			error_log( 'COLOURS deferred catalog filter assets are missing.' );
		} elseif ( ! function_exists( 'wp_enqueue_script_module' ) ) {
			error_log( 'COLOURS deferred catalog filters require the WordPress Script Modules API.' );
		} else {
			wp_enqueue_style(
				'colours-catalog-filter-deferred',
				$theme_uri . '/assets/css/components/catalog-filter-deferred.css',
				array(),
				filemtime( $filter_css_path )
			);

			wp_enqueue_script_module(
				'colours/catalog-filter-deferred',
				$theme_uri . '/assets/js/components/catalog-filter-deferred.js',
				$filter_modules,
				filemtime( $filter_module_path )
			);
		}
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		$single_product_css_path = $theme_directory . '/assets/css/components/single-product.css';

		if ( file_exists( $single_product_css_path ) ) {
			wp_enqueue_style(
				'colours-single-product',
				$theme_uri . '/assets/css/components/single-product.css',
				array( 'colours-base' ),
				filemtime( $single_product_css_path )
			);
		} else {
			error_log( 'COLOURS single product stylesheet is missing.' );
		}
	}

	if ( function_exists( 'is_product' ) && is_product() ) {
		$product_instagram_css_path = $theme_directory . '/assets/css/components/product-instagram-video.css';

		if ( file_exists( $product_instagram_css_path ) ) {
			wp_enqueue_style(
				'colours-product-instagram-video',
				$theme_uri . '/assets/css/components/product-instagram-video.css',
				array( 'colours-base' ),
				filemtime( $product_instagram_css_path )
			);
		} else {
			error_log( 'COLOURS product Instagram video stylesheet is missing.' );
		}
	}

	if (
		function_exists( 'is_product' ) &&
		is_product() &&
		function_exists( 'wc_get_product' ) &&
		class_exists( 'Colours_Core_Colour_Swatches' )
	) {
		$variation_product = wc_get_product( get_queried_object_id() );

		if ( $variation_product instanceof WC_Product && $variation_product->is_type( 'variable' ) ) {
			$variation_swatches_js_path  = $theme_directory . '/assets/js/components/product-variation-swatches.js';
			$variation_swatches_css_path = $theme_directory . '/assets/css/components/product-variation-swatches.css';

			if ( ! file_exists( $variation_swatches_js_path ) || ! file_exists( $variation_swatches_css_path ) ) {
				error_log( 'COLOURS product variation swatch assets are missing.' );
			} else {
				$resolved_colours = array();

				foreach ( $variation_product->get_attributes() as $attribute ) {
					if ( ! ( $attribute instanceof WC_Product_Attribute ) ) {
						continue;
					}

					$attribute_label = wp_strip_all_tags( wc_attribute_label( $attribute->get_name() ) );

					if ( ! preg_match( '/\bcolou?r\b/i', $attribute_label ) ) {
						continue;
					}

					if ( $attribute->is_taxonomy() ) {
						$terms = $attribute->get_terms();

						if ( is_wp_error( $terms ) ) {
							error_log( 'COLOURS could not load product colour attribute terms.' );
							continue;
						}

						foreach ( $terms as $term ) {
							if ( $term instanceof WP_Term ) {
								$resolved_colours[ $term->slug ] = Colours_Core_Colour_Swatches::resolve_colour(
									$term->name,
									$term->slug
								);
							}
						}

						continue;
					}

					foreach ( $attribute->get_options() as $option ) {
						if ( ! is_scalar( $option ) ) {
							continue;
						}

						$colour_name = sanitize_text_field( (string) $option );

						if ( '' !== $colour_name ) {
							$resolved_colours[ $colour_name ] = Colours_Core_Colour_Swatches::resolve_colour( $colour_name );
						}
					}
				}

				$variation_swatches_data = array(
					'mapping'        => Colours_Core_Colour_Swatches::get_mapping(),
					'resolvedColors' => $resolved_colours,
					'fallback'       => Colours_Core_Colour_Swatches::FALLBACK_HEX,
				);
				$variation_swatches_json = wp_json_encode(
					$variation_swatches_data,
					JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
				);

				if ( false === $variation_swatches_json ) {
					error_log( 'COLOURS could not encode product variation swatch data.' );
				} else {
					wp_enqueue_style(
						'colours-product-variation-swatches',
						$theme_uri . '/assets/css/components/product-variation-swatches.css',
						array( 'colours-base' ),
						filemtime( $variation_swatches_css_path )
					);

					wp_enqueue_script(
						'colours-product-variation-swatches',
						$theme_uri . '/assets/js/components/product-variation-swatches.js',
						array( 'jquery', 'wc-add-to-cart-variation' ),
						filemtime( $variation_swatches_js_path ),
						true
					);

					if ( ! wp_add_inline_script(
						'colours-product-variation-swatches',
						'window.coloursVariationSwatchesData = ' . $variation_swatches_json . ';',
						'before'
					) ) {
						error_log( 'COLOURS could not attach product variation swatch data.' );
					}
				}
			}
		}
	}

	if ( is_front_page() ) {
		$hero_css_path        = $theme_directory . '/assets/css/components/hero.css';
		$hero_js_path         = $theme_directory . '/assets/js/components/hero.js';
		$category_css_path    = $theme_directory . '/assets/css/components/shop-by-category.css';
		$collections_css_path = $theme_directory . '/assets/css/components/featured-collections.css';
		$new_arrivals_css_path = $theme_directory . '/assets/css/components/new-arrivals.css';
		$best_sellers_css_path = $theme_directory . '/assets/css/components/best-sellers.css';

		wp_enqueue_style(
			'colours-hero',
			$theme_uri . '/assets/css/components/hero.css',
			array( 'colours-base' ),
			filemtime( $hero_css_path )
		);

		wp_enqueue_style(
			'colours-shop-by-category',
			$theme_uri . '/assets/css/components/shop-by-category.css',
			array( 'colours-base' ),
			filemtime( $category_css_path )
		);

		wp_enqueue_style(
			'colours-featured-collections',
			$theme_uri . '/assets/css/components/featured-collections.css',
			array( 'colours-base' ),
			filemtime( $collections_css_path )
		);

		wp_enqueue_style(
			'colours-new-arrivals',
			$theme_uri . '/assets/css/components/new-arrivals.css',
			array( 'colours-base' ),
			filemtime( $new_arrivals_css_path )
		);

		wp_enqueue_style(
			'colours-best-sellers',
			$theme_uri . '/assets/css/components/best-sellers.css',
			array( 'colours-base' ),
			filemtime( $best_sellers_css_path )
		);

		wp_enqueue_script(
			'colours-hero',
			$theme_uri . '/assets/js/components/hero.js',
			array( 'colours-storefront' ),
			filemtime( $hero_js_path ),
			true
		);
	}
}
add_action( 'wp_enqueue_scripts', 'colours_child_enqueue_assets', 20 );
