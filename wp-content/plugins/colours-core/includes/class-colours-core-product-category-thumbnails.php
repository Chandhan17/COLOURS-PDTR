<?php
/**
 * Automatically manage WooCommerce product category thumbnails.
 *
 * @package Colours_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Keep product category thumbnails in sync with eligible products.
 */
final class Colours_Core_Product_Category_Thumbnails {

	/**
	 * WooCommerce product category thumbnail metadata key.
	 *
	 * @var string
	 */
	const THUMBNAIL_META_KEY = 'thumbnail_id';

	/**
	 * Metadata key recording the thumbnail managed by this class.
	 *
	 * @var string
	 */
	const MANAGED_THUMBNAIL_META_KEY = '_colours_core_auto_thumbnail_id';

	/**
	 * Category IDs queued for recalculation during this request.
	 *
	 * @var array
	 */
	private static $queued_category_ids = array();

	/**
	 * Whether the shutdown recalculation callback has been registered.
	 *
	 * @var bool
	 */
	private static $shutdown_scheduled = false;

	/**
	 * Whether category recalculation is currently running.
	 *
	 * @var bool
	 */
	private static $is_recalculating = false;

	/**
	 * Register WordPress and WooCommerce product lifecycle hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_after_insert_post', array( __CLASS__, 'on_after_insert_post' ), 100, 2 );
		add_action( 'woocommerce_new_product', array( __CLASS__, 'queue_product_categories' ), 100, 1 );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'queue_product_categories' ), 100, 1 );
		add_action( 'set_object_terms', array( __CLASS__, 'on_product_terms_changed' ), 100, 6 );
		add_action( 'added_post_meta', array( __CLASS__, 'on_thumbnail_meta_changed' ), 100, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_thumbnail_meta_changed' ), 100, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'on_thumbnail_meta_changed' ), 100, 3 );
		add_action( 'transition_post_status', array( __CLASS__, 'on_post_status_transition' ), 100, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'on_before_delete_post' ), 10, 2 );
		add_action( 'delete_attachment', array( __CLASS__, 'on_delete_attachment' ), 10, 2 );
	}

	/**
	 * Queue categories after WordPress has saved a product, its terms, and metadata.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Saved post.
	 * @return void
	 */
	public static function on_after_insert_post( $post_id, $post ) {
		if ( ! ( $post instanceof WP_Post ) || 'product' !== $post->post_type ) {
			return;
		}

		self::queue_product_categories( $post_id );
	}

	/**
	 * Queue a product's current categories for recalculation.
	 *
	 * @param int  $product_id          Product ID.
	 * @param bool $include_unpublished Include products transitioning out of publish status.
	 * @return void
	 */
	public static function queue_product_categories( $product_id, $include_unpublished = false ) {
		$product_id = absint( $product_id );

		if (
			! $product_id ||
			'product' !== get_post_type( $product_id ) ||
			( ! $include_unpublished && 'publish' !== get_post_status( $product_id ) ) ||
			! taxonomy_exists( 'product_cat' )
		) {
			return;
		}

		$category_ids = wp_get_object_terms(
			$product_id,
			'product_cat',
			array( 'fields' => 'ids' )
		);

		if ( is_wp_error( $category_ids ) ) {
			self::log_error( 'Could not retrieve product categories for product ' . $product_id . '.' );
			return;
		}

		foreach ( $category_ids as $category_id ) {
			self::queue_category( $category_id );
		}
	}

	/**
	 * Queue both removed and current categories when product terms change.
	 *
	 * @param int    $object_id  Object ID.
	 * @param array  $terms      New terms.
	 * @param array  $tt_ids     New term taxonomy IDs.
	 * @param string $taxonomy   Taxonomy name.
	 * @param bool   $append     Whether terms were appended.
	 * @param array  $old_tt_ids Previous term taxonomy IDs.
	 * @return void
	 */
	public static function on_product_terms_changed( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
		if ( 'product_cat' !== $taxonomy || 'product' !== get_post_type( $object_id ) ) {
			return;
		}

		foreach ( $old_tt_ids as $old_tt_id ) {
			$old_term = get_term_by( 'term_taxonomy_id', absint( $old_tt_id ), 'product_cat' );

			if ( $old_term && ! is_wp_error( $old_term ) ) {
				self::queue_category( $old_term->term_id );
			}
		}

		if ( 'publish' === get_post_status( $object_id ) ) {
			self::queue_product_categories( $object_id );
		}
	}

	/**
	 * Queue categories when a product's featured image changes.
	 *
	 * @param int    $meta_id   Metadata ID.
	 * @param int    $object_id Object ID.
	 * @param string $meta_key Metadata key.
	 * @return void
	 */
	public static function on_thumbnail_meta_changed( $meta_id, $object_id, $meta_key ) {
		if ( self::THUMBNAIL_META_KEY !== $meta_key ) {
			return;
		}

		self::queue_product_categories( $object_id );
	}

	/**
	 * Queue categories when a product's publication status changes.
	 *
	 * @param string  $new_status New status.
	 * @param string  $old_status Previous status.
	 * @param WP_Post $post       Post object.
	 * @return void
	 */
	public static function on_post_status_transition( $new_status, $old_status, $post ) {
		if ( ! ( $post instanceof WP_Post ) ) {
			return;
		}

		if (
			'attachment' === $post->post_type &&
			( 'trash' === $new_status || 'trash' === $old_status )
		) {
			self::queue_products_with_thumbnail( $post->ID );
			return;
		}

		if ( 'product' !== $post->post_type ) {
			return;
		}

		if ( 'publish' === $new_status || 'publish' === $old_status ) {
			self::queue_product_categories( $post->ID, true );
		}
	}

	/**
	 * Queue a product's categories before its relationships are deleted.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function on_before_delete_post( $post_id, $post ) {
		if ( $post instanceof WP_Post && 'product' === $post->post_type ) {
			self::queue_product_categories( $post_id );
		}
	}

	/**
	 * Queue products that reference an attachment before it is deleted.
	 *
	 * @param int     $attachment_id Attachment ID.
	 * @param WP_Post $post          Attachment post.
	 * @return void
	 */
	public static function on_delete_attachment( $attachment_id, $post ) {
		if ( $post instanceof WP_Post ) {
			self::queue_products_with_thumbnail( $attachment_id );
		}
	}

	/**
	 * Queue categories for published products that reference a given attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return void
	 */
	private static function queue_products_with_thumbnail( $attachment_id ) {
		$attachment_id = absint( $attachment_id );

		if ( ! $attachment_id || ! taxonomy_exists( 'product_cat' ) ) {
			return;
		}

		$page              = 1;
		$products_per_page = 100;

		do {
			$query = new WP_Query(
				array(
					'post_type'              => 'product',
					'post_status'            => 'publish',
					'fields'                 => 'ids',
					'posts_per_page'         => $products_per_page,
					'paged'                  => $page,
					'no_found_rows'          => true,
					'cache_results'          => false,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'meta_query'             => array(
						array(
							'key'     => '_thumbnail_id',
							'value'   => $attachment_id,
							'compare' => '=',
							'type'    => 'NUMERIC',
						),
					),
				)
			);

			foreach ( $query->posts as $product_id ) {
				self::queue_product_categories( $product_id );
			}

			if ( count( $query->posts ) < $products_per_page ) {
				break;
			}

			++$page;
		} while ( true );
	}

	/**
	 * Queue a category once and defer recalculation until the request has finished saving.
	 *
	 * @param int $category_id Product category ID.
	 * @return void
	 */
	private static function queue_category( $category_id ) {
		$category_id         = absint( $category_id );
		$default_category_id = absint( get_option( 'default_product_cat', 0 ) );

		if ( ! $category_id || $category_id === $default_category_id ) {
			return;
		}

		self::$queued_category_ids[ $category_id ] = $category_id;

		if ( ! self::$shutdown_scheduled ) {
			add_action( 'shutdown', array( __CLASS__, 'recalculate_queued_categories' ), 1000 );
			self::$shutdown_scheduled = true;
		}
	}

	/**
	 * Recalculate every queued category from the final product state.
	 *
	 * @return void
	 */
	public static function recalculate_queued_categories() {
		if ( self::$is_recalculating || empty( self::$queued_category_ids ) ) {
			return;
		}

		self::$is_recalculating     = true;
		$category_ids               = array_values( self::$queued_category_ids );
		self::$queued_category_ids = array();
		self::$shutdown_scheduled  = false;

		foreach ( $category_ids as $category_id ) {
			self::recalculate_category( $category_id );
		}

		self::$is_recalculating = false;
	}

	/**
	 * Set or remove the category thumbnail based on its latest eligible product.
	 *
	 * @param int $category_id Product category ID.
	 * @return void
	 */
	private static function recalculate_category( $category_id ) {
		$category_id         = absint( $category_id );
		$default_category_id = absint( get_option( 'default_product_cat', 0 ) );
		$category            = get_term( $category_id, 'product_cat' );

		if ( ! $category_id || $category_id === $default_category_id || ! $category || is_wp_error( $category ) ) {
			return;
		}

		$thumbnail_id         = self::find_latest_product_thumbnail( $category_id );
		$current_thumbnail_id = absint( get_term_meta( $category_id, self::THUMBNAIL_META_KEY, true ) );
		$managed_thumbnail_id = absint( get_term_meta( $category_id, self::MANAGED_THUMBNAIL_META_KEY, true ) );

		if ( $thumbnail_id ) {
			if (
				$thumbnail_id !== $current_thumbnail_id &&
				false === update_term_meta( $category_id, self::THUMBNAIL_META_KEY, $thumbnail_id )
			) {
				self::log_error( 'Could not update the thumbnail for product category ' . $category_id . '.' );
				return;
			}

			if (
				$thumbnail_id !== $managed_thumbnail_id &&
				false === update_term_meta( $category_id, self::MANAGED_THUMBNAIL_META_KEY, $thumbnail_id )
			) {
				self::log_error( 'Could not record the managed thumbnail for product category ' . $category_id . '.' );
			}

			return;
		}

		if (
			$managed_thumbnail_id &&
			$managed_thumbnail_id === $current_thumbnail_id &&
			! delete_term_meta( $category_id, self::THUMBNAIL_META_KEY )
		) {
			self::log_error( 'Could not remove the managed thumbnail for product category ' . $category_id . '.' );
		}

		if ( $managed_thumbnail_id && ! delete_term_meta( $category_id, self::MANAGED_THUMBNAIL_META_KEY ) ) {
			self::log_error( 'Could not clear the managed thumbnail marker for product category ' . $category_id . '.' );
		}
	}

	/**
	 * Find the newest published product in a category with a valid featured image.
	 *
	 * @param int $category_id Product category ID.
	 * @return int Featured image attachment ID, or zero when none is eligible.
	 */
	private static function find_latest_product_thumbnail( $category_id ) {
		$page              = 1;
		$products_per_page = 20;

		do {
			$query = new WP_Query(
				array(
					'post_type'              => 'product',
					'post_status'            => 'publish',
					'posts_per_page'         => $products_per_page,
					'paged'                  => $page,
					'no_found_rows'          => true,
					'cache_results'          => false,
					'ignore_sticky_posts'    => true,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
					'orderby'                => array(
						'modified' => 'DESC',
						'ID'       => 'DESC',
					),
					'tax_query'              => array(
						array(
							'taxonomy'         => 'product_cat',
							'field'            => 'term_id',
							'terms'            => array( absint( $category_id ) ),
							'include_children' => false,
						),
					),
					'meta_query'             => array(
						array(
							'key'     => '_thumbnail_id',
							'value'   => 0,
							'compare' => '>',
							'type'    => 'NUMERIC',
						),
					),
				)
			);

			foreach ( $query->posts as $product ) {
				$thumbnail_id = absint( get_post_thumbnail_id( $product->ID ) );

				if ( $thumbnail_id && self::is_valid_product_thumbnail( $thumbnail_id ) ) {
					return $thumbnail_id;
				}
			}

			if ( count( $query->posts ) < $products_per_page ) {
				break;
			}

			++$page;
		} while ( true );

		return 0;
	}

	/**
	 * Check that a product's featured image is an existing, non-trashed image attachment.
	 *
	 * @param int $thumbnail_id Featured image attachment ID.
	 * @return bool
	 */
	private static function is_valid_product_thumbnail( $thumbnail_id ) {
		$attachment = get_post( $thumbnail_id );

		return (
			$attachment instanceof WP_Post &&
			'attachment' === $attachment->post_type &&
			'trash' !== $attachment->post_status &&
			wp_attachment_is_image( $attachment )
		);
	}

	/**
	 * Write a failure to the PHP error log.
	 *
	 * @param string $message Error detail.
	 * @return void
	 */
	private static function log_error( $message ) {
		error_log( 'COLOURS Core: ' . $message );
	}
}
