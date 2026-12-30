<?php
/**
 * Featured collection post type and administration.
 *
 * @package Colours_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register and manage homepage featured collections.
 */
final class Colours_Core_Featured_Collections {

	/**
	 * Collection post type.
	 *
	 * @var string
	 */
	const POST_TYPE = 'colours_collection';

	/**
	 * Collection destination category metadata key.
	 *
	 * @var string
	 */
	const CATEGORY_META_KEY = '_colours_core_collection_category';

	/**
	 * Nonce action and field for the collection meta box.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'colours_core_save_collection';

	/**
	 * Register collection administration hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ), 5 );
		add_action( 'init', array( __CLASS__, 'register_meta' ), 10 );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta' ), 10, 2 );
	}

	/**
	 * Register a private, admin-managed collection post type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'                  => __( 'Featured Collections', 'colours-core' ),
					'singular_name'         => __( 'Featured Collection', 'colours-core' ),
					'menu_name'             => __( 'Featured Collections', 'colours-core' ),
					'name_admin_bar'        => __( 'Featured Collection', 'colours-core' ),
					'add_new'               => __( 'Add Collection', 'colours-core' ),
					'add_new_item'          => __( 'Add New Featured Collection', 'colours-core' ),
					'new_item'              => __( 'New Featured Collection', 'colours-core' ),
					'edit_item'             => __( 'Edit Featured Collection', 'colours-core' ),
					'view_item'             => __( 'View Featured Collection', 'colours-core' ),
					'all_items'             => __( 'All Featured Collections', 'colours-core' ),
					'search_items'          => __( 'Search Featured Collections', 'colours-core' ),
					'not_found'             => __( 'No featured collections found.', 'colours-core' ),
					'not_found_in_trash'    => __( 'No featured collections found in Trash.', 'colours-core' ),
					'featured_image'        => __( 'Collection Banner', 'colours-core' ),
					'set_featured_image'    => __( 'Set collection banner', 'colours-core' ),
					'remove_featured_image' => __( 'Remove collection banner', 'colours-core' ),
					'use_featured_image'    => __( 'Use as collection banner', 'colours-core' ),
				),
				'description'         => __( 'Curated homepage collections linked to product categories.', 'colours-core' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'hierarchical'        => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'menu_icon'           => 'dashicons-images-alt2',
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
			)
		);
	}

	/**
	 * Register the destination category metadata with validation callbacks.
	 *
	 * @return void
	 */
	public static function register_meta() {
		register_post_meta(
			self::POST_TYPE,
			self::CATEGORY_META_KEY,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => array( __CLASS__, 'sanitize_category_id' ),
				'auth_callback'     => array( __CLASS__, 'authorize_meta' ),
			)
		);
	}

	/**
	 * Add collection destination category controls.
	 *
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box(
			'colours-core-collection-details',
			__( 'Collection Details', 'colours-core' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'side',
			'high'
		);
	}

	/**
	 * Render the destination category selector and short-description guidance.
	 *
	 * @param WP_Post $post Collection post.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION . '_' . $post->ID, 'colours_core_collection_nonce' );
		?>
		<p><?php esc_html_e( 'Use the Excerpt panel for the short description. Set display order in Page Attributes; lower numbers appear first.', 'colours-core' ); ?></p>
		<?php

		if ( ! taxonomy_exists( 'product_cat' ) ) {
			?>
			<p><?php esc_html_e( 'Product category selection is unavailable while WooCommerce is inactive.', 'colours-core' ); ?></p>
			<?php
			return;
		}

		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $categories ) ) {
			?>
			<p><?php esc_html_e( 'Product categories could not be loaded. Please try again later.', 'colours-core' ); ?></p>
			<?php
			return;
		}

		if ( empty( $categories ) ) {
			?>
			<p><?php esc_html_e( 'Create a WooCommerce product category before assigning a collection.', 'colours-core' ); ?></p>
			<?php
			return;
		}

		$selected_category_id = absint( get_post_meta( $post->ID, self::CATEGORY_META_KEY, true ) );
		?>
		<p>
			<label for="colours-core-collection-category"><?php esc_html_e( 'Destination product category', 'colours-core' ); ?></label>
			<select class="widefat" id="colours-core-collection-category" name="<?php echo esc_attr( self::CATEGORY_META_KEY ); ?>">
				<option value="0"><?php esc_html_e( 'Select a category', 'colours-core' ); ?></option>
				<?php foreach ( $categories as $category ) : ?>
					<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( $selected_category_id, $category->term_id ); ?>>
						<?php echo esc_html( $category->name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	}

	/**
	 * Save validated destination category metadata.
	 *
	 * Display order is stored in WordPress's native menu_order post field.
	 *
	 * @param int     $post_id Collection post ID.
	 * @param WP_Post $post    Collection post.
	 * @return void
	 */
	public static function save_meta( $post_id, $post ) {
		if (
			! ( $post instanceof WP_Post ) ||
			self::POST_TYPE !== $post->post_type ||
			( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
			wp_is_post_revision( $post_id ) ||
			wp_is_post_autosave( $post_id ) ||
			! current_user_can( 'edit_post', $post_id ) ||
			! isset( $_POST['colours_core_collection_nonce'] )
		) {
			return;
		}

		$nonce = wp_unslash( $_POST['colours_core_collection_nonce'] );

		if ( ! is_string( $nonce ) ) {
			return;
		}

		$nonce = sanitize_text_field( $nonce );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION . '_' . $post_id ) ) {
			return;
		}

		if ( isset( $_POST[ self::CATEGORY_META_KEY ] ) ) {
			$category_id = self::sanitize_category_id( wp_unslash( $_POST[ self::CATEGORY_META_KEY ] ) );

			if ( $category_id ) {
				update_post_meta( $post_id, self::CATEGORY_META_KEY, $category_id );
			} else {
				delete_post_meta( $post_id, self::CATEGORY_META_KEY );
			}
		}
	}

	/**
	 * Sanitize a category ID and ensure it belongs to WooCommerce's category taxonomy.
	 *
	 * @param mixed $category_id Submitted category value.
	 * @return int
	 */
	public static function sanitize_category_id( $category_id ) {
		if ( ! is_scalar( $category_id ) || ! taxonomy_exists( 'product_cat' ) ) {
			return 0;
		}

		$category_id = absint( $category_id );
		$category    = $category_id ? get_term( $category_id, 'product_cat' ) : false;

		if ( ! $category || is_wp_error( $category ) ) {
			return 0;
		}

		return absint( $category->term_id );
	}

	/**
	 * Authorize access to collection metadata.
	 *
	 * @param bool   $allowed  Whether access is already allowed.
	 * @param string $meta_key Metadata key.
	 * @param int    $post_id  Collection post ID.
	 * @return bool
	 */
	public static function authorize_meta( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	}
}
