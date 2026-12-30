<?php
/**
 * Main plugin class.
 *
 * @package Colours_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * COLOURS Core plugin bootstrap and lifecycle callbacks.
 */
final class Colours_Core {

	/**
	 * Register plugin integrations.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'before_woocommerce_init', array( __CLASS__, 'declare_hpos_compatibility' ) );
		Colours_Core_Product_Category_Thumbnails::init();
		Colours_Core_Featured_Collections::init();
		Colours_Core_Product_Instagram_Video::init();
	}

	/**
	 * Handle plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		// No activation setup is required yet.
	}

	/**
	 * Handle plugin deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// No deactivation cleanup is required yet.
	}

	/**
	 * Declare compatibility with WooCommerce High-Performance Order Storage.
	 *
	 * @return void
	 */
	public static function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				COLOURS_CORE_FILE,
				true
			);
		}
	}
}
