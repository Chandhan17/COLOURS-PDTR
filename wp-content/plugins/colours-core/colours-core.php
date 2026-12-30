<?php
/**
 * Plugin Name: COLOURS Core
 * Description: Core foundation for the COLOURS men's fashion e-commerce site.
 * Version: 1.0.0
 * Text Domain: colours-core
 *
 * @package Colours_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'COLOURS_CORE_FILE', __FILE__ );

require_once plugin_dir_path( __FILE__ ) . 'includes/class-colours-core.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-colours-core-colour-swatches.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-colours-core-product-category-thumbnails.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-colours-core-featured-collections.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-colours-core-product-instagram-video.php';

register_activation_hook( __FILE__, array( 'Colours_Core', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Colours_Core', 'deactivate' ) );

Colours_Core::init();
