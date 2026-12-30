<?php

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_products' ) ) {
	return;
}

$products = wc_get_products(
	array(
		'status'       => 'publish',
		'limit'        => 8,
		'orderby'      => 'meta_value_num',
		'order'        => 'DESC',
		'meta_key'     => 'total_sales',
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
		'instock' !== $product->get_stock_status() ||
		$product->get_total_sales() <= 0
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
				'class'    => 'colours-best-seller__image',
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
<section class="colours-best-sellers" aria-labelledby="colours-best-sellers-heading">
	<div class="colours-best-sellers__inner">
		<header class="colours-best-sellers__header">
			<div class="colours-best-sellers__intro">
				<h2 class="colours-best-sellers__heading" id="colours-best-sellers-heading">
					<?php esc_html_e( 'Best Sellers', 'colours-child' ); ?>
				</h2>
				<p class="colours-best-sellers__supporting-text">
					<?php esc_html_e( 'The pieces our customers return to, season after season.', 'colours-child' ); ?>
				</p>
			</div>
			<a class="colours-best-sellers__view-all" href="<?php echo esc_url( $shop_url ); ?>">
				<?php esc_html_e( 'View All', 'colours-child' ); ?>
			</a>
		</header>

		<ul class="colours-best-sellers__grid">
			<?php foreach ( $product_cards as $product_card ) : ?>
				<li class="colours-best-sellers__item">
					<article class="colours-best-seller">
						<div class="colours-best-seller__media">
							<a class="colours-best-seller__image-link" href="<?php echo esc_url( $product_card['url'] ); ?>">
								<?php echo wp_kses_post( $product_card['image'] ); ?>
							</a>
							<?php if ( $product_card['on_sale'] ) : ?>
								<span class="colours-best-seller__sale-badge">
									<?php esc_html_e( 'Sale', 'colours-child' ); ?>
								</span>
							<?php endif; ?>
						</div>

						<h3 class="colours-best-seller__name">
							<a href="<?php echo esc_url( $product_card['url'] ); ?>">
								<?php echo esc_html( $product_card['name'] ); ?>
							</a>
						</h3>

						<?php if ( '' !== $product_card['price_html'] ) : ?>
							<div class="colours-best-seller__price">
								<?php echo wp_kses_post( $product_card['price_html'] ); ?>
							</div>
						<?php endif; ?>
					</article>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
