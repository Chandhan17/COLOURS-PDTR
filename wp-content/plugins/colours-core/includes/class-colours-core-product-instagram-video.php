<?php
/**
 * Product-specific Instagram video URL metadata.
 *
 * @package Colours_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register and manage the optional Instagram Reel or post URL for products.
 */
final class Colours_Core_Product_Instagram_Video {

	/**
	 * Product metadata key.
	 *
	 * @var string
	 */
	const META_KEY = '_colours_core_instagram_video_url';

	/**
	 * Register product editor hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'render_admin_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product_meta' ) );
		add_action( 'woocommerce_after_single_product', array( __CLASS__, 'render_product_widget' ) );
	}

	/**
	 * Render the optional URL field in WooCommerce's General product-data panel.
	 *
	 * @return void
	 */
	public static function render_admin_field() {
		global $product_object;

		if (
			! function_exists( 'woocommerce_wp_text_input' ) ||
			! ( $product_object instanceof WC_Product )
		) {
			return;
		}

		$value = $product_object->get_meta( self::META_KEY, true, 'edit' );

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_KEY,
				'type'        => 'url',
				'data_type'   => 'url',
				'value'       => is_string( $value ) ? $value : '',
				'label'       => __( 'Instagram Video URL', 'colours-core' ),
				'placeholder' => 'https://www.instagram.com/reel/...',
				'description' => __( 'Enter a public Instagram Reel or post URL. HTTPS Instagram links only.', 'colours-core' ),
				'desc_tip'    => true,
			)
		);
	}

	/**
	 * Validate and save the submitted URL through WooCommerce product CRUD.
	 *
	 * @param WC_Product $product Product being saved.
	 * @return void
	 */
	public static function save_product_meta( $product ) {
		if (
			! ( $product instanceof WC_Product ) ||
			! isset( $_POST[ self::META_KEY ] ) ||
			! is_string( $_POST[ self::META_KEY ] )
		) {
			return;
		}

		$submitted_url = wc_clean( wp_unslash( $_POST[ self::META_KEY ] ) );

		if ( '' === trim( $submitted_url ) ) {
			$product->delete_meta_data( self::META_KEY );
			return;
		}

		$instagram_url = self::normalize_instagram_url( $submitted_url );

		if ( false === $instagram_url ) {
			if ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
				WC_Admin_Meta_Boxes::add_error(
					__( 'Enter a valid HTTPS Instagram post or Reel URL.', 'colours-core' )
				);
			}
			return;
		}

		$product->update_meta_data( self::META_KEY, $instagram_url );
	}

	/**
	 * Render the floating official Instagram embed for a valid product permalink.
	 *
	 * @return void
	 */
	public static function render_product_widget() {
		global $product;

		if ( ! ( $product instanceof WC_Product ) ) {
			return;
		}

		$stored_url = $product->get_meta( self::META_KEY, true, 'view' );

		if ( ! is_string( $stored_url ) || '' === trim( $stored_url ) ) {
			return;
		}

		$instagram_url = self::normalize_instagram_url( $stored_url );

		if ( false === $instagram_url ) {
			return;
		}

		if ( ! self::enqueue_product_video_scripts() ) {
			return;
		}

		$video_id = wp_unique_id( 'colours-product-video-widget-' );
		$title_id = $video_id . '-title';
		?>
		<dialog
			id="<?php echo esc_attr( $video_id ); ?>"
			class="colours-product-video-widget"
			data-mode="compact"
			aria-labelledby="<?php echo esc_attr( $title_id ); ?>"
			open
		>
			<div class="colours-product-video-widget__header">
				<h2 id="<?php echo esc_attr( $title_id ); ?>" class="colours-product-video-widget__title">
					<?php esc_html_e( 'Product video', 'colours-core' ); ?>
				</h2>
				<button
					class="colours-product-video-widget__control colours-product-video-widget__expand"
					type="button"
					data-product-video-expand
					aria-label="<?php esc_attr_e( 'Expand product video', 'colours-core' ); ?>"
					hidden
				>
					<?php esc_html_e( 'Expand', 'colours-core' ); ?>
				</button>
				<button
					class="colours-product-video-widget__control colours-product-video-widget__close"
					type="button"
					data-product-video-dismiss
					aria-label="<?php esc_attr_e( 'Close product video preview', 'colours-core' ); ?>"
				>
					<span aria-hidden="true">&times;</span>
				</button>
				<button
					class="colours-product-video-widget__control colours-product-video-widget__expanded-close"
					type="button"
					data-product-video-close
					aria-label="<?php esc_attr_e( 'Close expanded product video', 'colours-core' ); ?>"
					hidden
				>
					<span aria-hidden="true">&times;</span>
				</button>
			</div>
			<div class="colours-product-video-widget__content">
				<div class="colours-product-video-widget__frame" data-product-video-frame>
					<blockquote
						class="instagram-media"
						data-instgrm-permalink="<?php echo esc_url( $instagram_url ); ?>"
						data-instgrm-version="14"
					>
						<div>
							<a href="<?php echo esc_url( $instagram_url ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'View this Reel on Instagram', 'colours-core' ); ?>
							</a>
						</div>
					</blockquote>
				</div>
				<p class="colours-product-video-widget__status" data-product-video-status role="status" aria-live="polite" hidden>
					<?php esc_html_e( 'Instagram preview unavailable.', 'colours-core' ); ?>
				</p>
				<p class="colours-product-video-widget__link">
					<a href="<?php echo esc_url( $instagram_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Watch on Instagram', 'colours-core' ); ?>
					</a>
				</p>
			</div>
		</dialog>
		<?php
	}

	/**
	 * Enqueue the controller for a valid product URL.
	 *
	 * @return bool
	 */
	private static function enqueue_product_video_scripts() {
		$controller_handle = 'colours-core-product-instagram-video';
		$controller_path   = plugin_dir_path( COLOURS_CORE_FILE ) . 'assets/js/product-instagram-video.js';

		if ( ! file_exists( $controller_path ) ) {
			error_log( 'COLOURS product Instagram video controller is missing.' );
			return false;
		}

		if ( ! wp_script_is( $controller_handle, 'enqueued' ) && ! wp_script_is( $controller_handle, 'done' ) ) {
			wp_enqueue_script(
				$controller_handle,
				plugins_url( 'assets/js/product-instagram-video.js', COLOURS_CORE_FILE ),
				array(),
				filemtime( $controller_path ),
				true
			);
		}

		return true;
	}

	/**
	 * Validate an Instagram URL and return its canonical public post permalink.
	 *
	 * @param string $url Submitted URL.
	 * @return string|false
	 */
	private static function normalize_instagram_url( $url ) {
		$url = esc_url_raw( $url, array( 'https' ) );

		if ( '' === $url ) {
			return false;
		}

		$parts = wp_parse_url( $url );

		if (
			! is_array( $parts ) ||
			empty( $parts['scheme'] ) ||
			empty( $parts['host'] ) ||
			empty( $parts['path'] ) ||
			'https' !== strtolower( $parts['scheme'] ) ||
			! in_array( strtolower( $parts['host'] ), array( 'instagram.com', 'www.instagram.com' ), true ) ||
			isset( $parts['user'] ) ||
			isset( $parts['pass'] ) ||
			isset( $parts['port'] )
		) {
			return false;
		}

		if ( ! preg_match( '~^/(p|reel)/([A-Za-z0-9_-]+)/?$~D', $parts['path'], $matches ) ) {
			return false;
		}

		return 'https://www.instagram.com/' . $matches[1] . '/' . $matches[2] . '/';
	}
}
