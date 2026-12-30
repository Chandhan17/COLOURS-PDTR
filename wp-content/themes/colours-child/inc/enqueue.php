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
