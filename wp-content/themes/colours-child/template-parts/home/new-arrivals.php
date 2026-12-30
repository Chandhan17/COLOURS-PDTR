<?php

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_products' ) ) {
	return;
}

$products = wc_get_products(
	array(
		'status'       => 'publish',
		'limit'        => 8,
		'orderby'      => 'date',
		'order'        => 'DESC',
		'visibility'   => 'catalog',
		'stock_status' => 'instock',
		'return'       => 'objects',
	)
);

if ( ! is_array( $products ) || empty( $products ) ) {
	return;
}

$product_cards = array();

foreach ( $products as $product ) {
	if (
		! ( $product instanceof WC_Product ) ||
		'publish' !== $product->get_status() ||
		! in_array( $product->get_catalog_visibility(), array( 'visible', 'catalog' ), true ) ||
		'instock' !== $product->get_stock_status()
	) {
		continue;
	}

	$product_name = $product->get_name();
	$product_url  = $product->get_permalink();

	if ( '' === $product_name || ! $product_url ) {
		continue;
	}

	$product_cards[] = array(
		'name'       => $product_name,
		'url'        => $product_url,
		'image'      => $product->get_image(
			'woocommerce_thumbnail',
			array(
				'alt'      => $product_name,
				'class'    => 'colours-new-arrival__image',
				'decoding' => 'async',
				'loading'  => 'lazy',
				'sizes'    => '(max-width: 48rem) 50vw, (max-width: 64rem) 33vw, 18rem',
			)
		),
		'price_html' => $product->get_price_html(),
		'on_sale'    => $product->is_on_sale(),
	);
}

if ( empty( $product_cards ) ) {
	return;
}

$shop_url = wc_get_page_permalink( 'shop' );

if ( ! $shop_url ) {
	$shop_url = get_post_type_archive_link( 'product' );
}

if ( ! $shop_url ) {
	$shop_url = home_url( '/' );
}
?>
<section class="colours-new-arrivals" aria-labelledby="colours-new-arrivals-heading">
	<div class="colours-new-arrivals__inner">
		<header class="colours-new-arrivals__header">
			<div class="colours-new-arrivals__intro">
				<h2 class="colours-new-arrivals__heading" id="colours-new-arrivals-heading">
					<?php esc_html_e( 'New Arrivals', 'colours-child' ); ?>
				</h2>
				<p class="colours-new-arrivals__supporting-text">
					<?php esc_html_e( 'The latest expressions of considered menswear.', 'colours-child' ); ?>
				</p>
			</div>
			<a class="colours-new-arrivals__view-all" href="<?php echo esc_url( $shop_url ); ?>">
				<?php esc_html_e( 'View All', 'colours-child' ); ?>
			</a>
		</header>

		<ul class="colours-new-arrivals__grid">
			<?php foreach ( $product_cards as $product_card ) : ?>
				<li class="colours-new-arrivals__item">
					<article class="colours-new-arrival">
						<div class="colours-new-arrival__media">
							<a class="colours-new-arrival__image-link" href="<?php echo esc_url( $product_card['url'] ); ?>">
								<?php echo wp_kses_post( $product_card['image'] ); ?>
							</a>
							<?php if ( $product_card['on_sale'] ) : ?>
								<span class="colours-new-arrival__sale-badge">
									<?php esc_html_e( 'Sale', 'colours-child' ); ?>
								</span>
							<?php endif; ?>
						</div>

						<h3 class="colours-new-arrival__name">
							<a href="<?php echo esc_url( $product_card['url'] ); ?>">
								<?php echo esc_html( $product_card['name'] ); ?>
							</a>
						</h3>

						<?php if ( '' !== $product_card['price_html'] ) : ?>
							<div class="colours-new-arrival__price">
								<?php echo wp_kses_post( $product_card['price_html'] ); ?>
							</div>
						<?php endif; ?>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
