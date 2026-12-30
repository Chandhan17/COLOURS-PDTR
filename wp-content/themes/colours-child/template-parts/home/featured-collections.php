<?php

defined( 'ABSPATH' ) || exit;

if (
	! class_exists( 'Colours_Core_Featured_Collections' ) ||
	! post_type_exists( Colours_Core_Featured_Collections::POST_TYPE )
) {
	return;
}

$collections_query = new WP_Query(
	array(
		'post_type'              => Colours_Core_Featured_Collections::POST_TYPE,
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'no_found_rows'          => true,
		'update_post_meta_cache' => true,
		'update_post_term_cache' => false,
		'orderby'                => array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
			'ID'         => 'ASC',
		),
	)
);

if ( empty( $collections_query->posts ) ) {
	return;
}

$collection_cards = array();

foreach ( $collections_query->posts as $collection ) {
	$title        = trim( get_the_title( $collection ) );
	$description  = trim( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $collection ) ), 24 ) );
	$category_id  = absint(
		get_post_meta(
			$collection->ID,
			Colours_Core_Featured_Collections::CATEGORY_META_KEY,
			true
		)
	);
	$category     = $category_id ? get_term( $category_id, 'product_cat' ) : false;
	$image_id     = absint( get_post_thumbnail_id( $collection ) );
	$image_post   = $image_id ? get_post( $image_id ) : false;
	$valid_image  = (
		$image_post instanceof WP_Post &&
		'attachment' === $image_post->post_type &&
		'trash' !== $image_post->post_status &&
		wp_attachment_is_image( $image_post )
	);

	if (
		'' === $title ||
		'' === $description ||
		! $category ||
		is_wp_error( $category ) ||
		! $valid_image
	) {
		continue;
	}

	$category_link = get_term_link( $category );

	if ( is_wp_error( $category_link ) ) {
		continue;
	}

	$image = wp_get_attachment_image(
		$image_id,
		'large',
		false,
		array(
			'alt'      => '',
			'class'    => 'colours-featured-collection__image',
			'decoding' => 'async',
			'loading'  => 'lazy',
			'sizes'    => '(max-width: 48rem) calc(100vw - 2.5rem), (max-width: 64rem) 50vw, 36.5rem',
		)
	);

	if ( ! $image ) {
		continue;
	}

	$collection_cards[] = array(
		'title'       => $title,
		'description' => $description,
		'link'        => $category_link,
		'image'       => $image,
	);
}

if ( empty( $collection_cards ) ) {
	return;
}
?>
<section class="colours-featured-collections" aria-labelledby="colours-featured-collections-heading">
	<div class="colours-featured-collections__inner">
		<header class="colours-featured-collections__header">
			<h2 class="colours-featured-collections__heading" id="colours-featured-collections-heading">
				<?php esc_html_e( 'Featured Collections', 'colours-child' ); ?>
			</h2>
			<p class="colours-featured-collections__intro">
				<?php esc_html_e( 'Curated expressions of considered menswear.', 'colours-child' ); ?>
			</p>
		</header>

		<ul class="colours-featured-collections__grid">
			<?php foreach ( $collection_cards as $collection_card ) : ?>
				<li class="colours-featured-collections__item">
					<article class="colours-featured-collection">
						<a class="colours-featured-collection__link" href="<?php echo esc_url( $collection_card['link'] ); ?>">
							<div class="colours-featured-collection__media">
								<?php echo wp_kses_post( $collection_card['image'] ); ?>
							</div>
							<div class="colours-featured-collection__content">
								<h3 class="colours-featured-collection__title"><?php echo esc_html( $collection_card['title'] ); ?></h3>
								<p class="colours-featured-collection__description"><?php echo esc_html( $collection_card['description'] ); ?></p>
								<span class="colours-featured-collection__cta">
									<?php esc_html_e( 'Explore Collection', 'colours-child' ); ?>
								</span>
							</div>
						</a>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
