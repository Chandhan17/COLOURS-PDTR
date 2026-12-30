<?php

defined( 'ABSPATH' ) || exit;

if ( ! taxonomy_exists( 'product_cat' ) ) {
	return;
}

$default_category_id = absint( get_option( 'default_product_cat', 0 ) );
$category_args       = array(
	'taxonomy'   => 'product_cat',
	'hide_empty' => true,
	'exclude'    => $default_category_id ? array( $default_category_id ) : array(),
);
$categories          = get_terms( $category_args );

if ( is_wp_error( $categories ) || empty( $categories ) ) {
	return;
}

$category_cards = array();

foreach ( $categories as $category ) {
	$category_link = get_term_link( $category );

	if ( is_wp_error( $category_link ) ) {
		continue;
	}

	$category_cards[] = array(
		'category'     => $category,
		'link'         => $category_link,
		'thumbnail_id' => absint( get_term_meta( $category->term_id, 'thumbnail_id', true ) ),
	);
}

if ( empty( $category_cards ) ) {
	return;
}
?>
<section class="colours-category-section" aria-labelledby="colours-category-heading">
	<div class="colours-category-section__inner">
		<header class="colours-category-section__header">
			<h2 class="colours-category-section__heading" id="colours-category-heading">
				<?php esc_html_e( 'Shop by Category', 'colours-child' ); ?>
			</h2>
			<p class="colours-category-section__intro">
				<?php esc_html_e( 'Discover considered essentials for every part of your wardrobe.', 'colours-child' ); ?>
			</p>
		</header>

		<ul class="colours-category-grid">
			<?php foreach ( $category_cards as $category_card ) : ?>
				<?php $category = $category_card['category']; ?>
				<li class="colours-category-grid__item">
					<a class="colours-category-card" href="<?php echo esc_url( $category_card['link'] ); ?>">
						<span class="colours-category-card__media">
							<?php
							if ( $category_card['thumbnail_id'] ) {
								echo wp_get_attachment_image(
									$category_card['thumbnail_id'],
									'large',
									false,
									array(
										'alt'      => '',
										'class'    => 'colours-category-card__image',
										'decoding' => 'async',
										'loading'  => 'lazy',
										'sizes'    => '(max-width: 48rem) 50vw, (max-width: 64rem) 33vw, 18rem',
									)
								);
							}
							?>
						</span>
						<span class="colours-category-card__name"><?php echo esc_html( $category->name ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
