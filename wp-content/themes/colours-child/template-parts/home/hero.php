<?php

defined( 'ABSPATH' ) || exit;

$hero_image_id = absint( get_theme_mod( 'colours_hero_image', 0 ) );
$has_hero_image = $hero_image_id && wp_attachment_is_image( $hero_image_id );
$shop_url       = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';

if ( ! $shop_url ) {
	$shop_url = get_post_type_archive_link( 'product' );
}

if ( ! $shop_url ) {
	$shop_url = home_url( '/' );
}
?>
<section class="colours-hero <?php echo $has_hero_image ? 'colours-hero--image' : 'colours-hero--placeholder'; ?>" data-colours-hero>
	<div class="colours-hero__media" aria-hidden="true">
		<?php if ( $has_hero_image ) : ?>
			<picture class="colours-hero__picture">
				<?php
				echo wp_kses_post(
					wp_get_attachment_image(
						$hero_image_id,
						'full',
						false,
						array(
							'alt'           => '',
							'class'         => 'colours-hero__image',
							'decoding'      => 'async',
							'fetchpriority' => 'high',
							'loading'       => 'eager',
							'sizes'         => '100vw',
						)
					)
				);
				?>
			</picture>
		<?php else : ?>
			<div class="colours-hero__image-placeholder"></div>
		<?php endif; ?>
	</div>

	<div class="colours-hero__content">
		<div class="colours-hero__wordmark-slot" aria-hidden="true">
			<span class="colours-hero__wordmark-origin" data-colours-wordmark-origin>
				<span class="colours-hero__wordmark-fallback<?php echo $has_hero_image ? ' colours-wordmark--light' : ''; ?>">
					<?php esc_html_e( 'COLOURS', 'colours-child' ); ?>
				</span>
			</span>
		</div>

		<p class="colours-hero__tagline">
			<?php esc_html_e( 'Timeless menswear. Considered in every detail.', 'colours-child' ); ?>
		</p>

		<a class="colours-hero__cta" href="<?php echo esc_url( $shop_url ); ?>">
			<?php esc_html_e( 'Shop now', 'colours-child' ); ?>
		</a>
	</div>
</section>
