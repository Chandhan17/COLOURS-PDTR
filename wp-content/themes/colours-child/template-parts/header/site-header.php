<?php

defined( 'ABSPATH' ) || exit;

$home_url       = home_url( '/' );
$is_front_page  = is_front_page();
$shop_url       = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
$hero_image_id  = $is_front_page ? absint( get_theme_mod( 'colours_hero_image', 0 ) ) : 0;
$has_hero_image = $hero_image_id && wp_attachment_is_image( $hero_image_id );
$account_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
$cart_url       = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : $home_url;
$wishlist_page  = absint( get_theme_mod( 'colours_wishlist_page', 0 ) );
$wishlist_url   = $wishlist_page ? get_permalink( $wishlist_page ) : home_url( '/wishlist/' );
$woocommerce    = function_exists( 'WC' ) ? WC() : null;
$cart           = $woocommerce && isset( $woocommerce->cart ) ? $woocommerce->cart : null;
$cart_count     = $cart ? $cart->get_cart_contents_count() : 0;
$has_categories = has_nav_menu( 'colours_categories' );
$has_brands     = has_nav_menu( 'colours_brands' );
$wordmark_class = $is_front_page ? ' colours-wordmark' : '';

if ( ! $shop_url ) {
	$shop_url = get_post_type_archive_link( 'product' );
}

if ( ! $shop_url ) {
	$shop_url = $home_url;
}

if ( $has_hero_image ) {
	$wordmark_class .= ' colours-wordmark--light';
}

if ( ! $account_url ) {
	$account_url = wp_login_url();
}

if ( ! $wishlist_url ) {
	$wishlist_url = home_url( '/wishlist/' );
}
?>
<header class="colours-site-header" data-colours-header>
	<div class="colours-site-header__inner">
		<div class="colours-site-header__top">
			<button
				class="colours-site-header__menu-toggle"
				type="button"
				data-colours-menu-toggle
				aria-controls="colours-site-navigation"
				aria-expanded="false"
			>
				<span
					class="screen-reader-text"
					data-colours-menu-label
					data-open-label="<?php esc_attr_e( 'Open navigation', 'colours-child' ); ?>"
					data-close-label="<?php esc_attr_e( 'Close navigation', 'colours-child' ); ?>"
				>
					<?php esc_html_e( 'Open navigation', 'colours-child' ); ?>
				</span>
				<span class="colours-site-header__menu-icon" aria-hidden="true"></span>
			</button>

			<nav
				class="colours-site-header__navigation"
				id="colours-site-navigation"
				data-colours-navigation
				aria-label="<?php esc_attr_e( 'Store navigation', 'colours-child' ); ?>"
			>
				<a class="colours-site-header__shop-link" href="<?php echo esc_url( $shop_url ); ?>">
					<?php esc_html_e( 'Shop', 'colours-child' ); ?>
				</a>

				<?php if ( $has_categories ) : ?>
					<div class="colours-site-header__menu">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'colours_categories',
								'container'      => false,
								'menu_id'        => 'colours-categories-menu',
								'menu_class'     => 'colours-menu',
								'depth'          => 1,
								'fallback_cb'    => false,
							)
						);
						?>
					</div>
				<?php endif; ?>

				<?php if ( $has_brands ) : ?>
					<div class="colours-site-header__menu">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'colours_brands',
								'container'      => false,
								'menu_id'        => 'colours-brands-menu',
								'menu_class'     => 'colours-menu',
								'depth'          => 1,
								'fallback_cb'    => false,
							)
						);
						?>
					</div>
				<?php endif; ?>
			</nav>

			<div class="colours-site-header__brand">
				<?php if ( $is_front_page ) : ?>
					<span class="colours-site-header__wordmark-target" data-colours-wordmark-target>
				<?php endif; ?>
				<a
					class="colours-site-header__wordmark<?php echo esc_attr( $wordmark_class ); ?>"
					href="<?php echo esc_url( $home_url ); ?>"
					<?php if ( $is_front_page ) : ?>
						data-colours-wordmark
					<?php endif; ?>
				>
					<?php esc_html_e( 'COLOURS', 'colours-child' ); ?>
				</a>
				<?php if ( $is_front_page ) : ?>
					</span>
				<?php endif; ?>
			</div>

			<div class="colours-site-header__actions">
				<button
					class="colours-site-header__action colours-site-header__search-trigger"
					type="button"
					data-colours-search-trigger
					aria-controls="colours-search-drawer"
					aria-haspopup="dialog"
					aria-expanded="false"
				>
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<circle cx="10.8" cy="10.8" r="6.3"></circle>
						<path d="m15.5 15.5 5 5"></path>
					</svg>
					<span class="screen-reader-text"><?php esc_html_e( 'Search products', 'colours-child' ); ?></span>
				</button>

				<a class="colours-site-header__action" href="<?php echo esc_url( $account_url ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<circle cx="12" cy="8" r="3.5"></circle>
						<path d="M4.5 20c.7-4 3.2-6 7.5-6s6.8 2 7.5 6"></path>
					</svg>
					<span class="screen-reader-text"><?php esc_html_e( 'Account', 'colours-child' ); ?></span>
				</a>

				<a class="colours-site-header__action colours-site-header__wishlist" href="<?php echo esc_url( $wishlist_url ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M20.4 5.6a5 5 0 0 0-7.1 0L12 6.9l-1.3-1.3a5 5 0 0 0-7.1 7.1l1.3 1.3L12 21l7.1-7 1.3-1.3a5 5 0 0 0 0-7.1Z"></path>
					</svg>
					<span class="screen-reader-text"><?php esc_html_e( 'Wishlist', 'colours-child' ); ?></span>
				</a>

				<a class="colours-site-header__action colours-site-header__cart" href="<?php echo esc_url( $cart_url ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M5 8h14l1 12H4L5 8Z"></path>
						<path d="M9 8V6a3 3 0 0 1 6 0v2"></path>
					</svg>
					<span class="screen-reader-text"><?php esc_html_e( 'Cart', 'colours-child' ); ?></span>
					<span class="colours-header__cart-count" aria-live="polite" aria-atomic="true"><?php echo esc_html( number_format_i18n( $cart_count ) ); ?></span>
				</a>
			</div>
		</div>
	</div>

	<dialog
		class="colours-search-drawer"
		id="colours-search-drawer"
		data-colours-search-drawer
		aria-labelledby="colours-search-title"
		aria-modal="true"
	>
		<div class="colours-search-drawer__heading">
			<h2 id="colours-search-title"><?php esc_html_e( 'Search products', 'colours-child' ); ?></h2>
			<button class="colours-search-drawer__close" type="button" data-colours-search-close>
				<span class="screen-reader-text"><?php esc_html_e( 'Close search', 'colours-child' ); ?></span>
				<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<path d="m5 5 14 14M19 5 5 19"></path>
				</svg>
			</button>
		</div>

		<form class="colours-search-drawer__form" role="search" method="get" action="<?php echo esc_url( $home_url ); ?>">
			<label class="screen-reader-text" for="colours-product-search"><?php esc_html_e( 'Search products', 'colours-child' ); ?></label>
			<input
				id="colours-product-search"
				type="search"
				name="s"
				value="<?php echo esc_attr( get_search_query() ); ?>"
				placeholder="<?php echo esc_attr_x( 'Search products', 'product search placeholder', 'colours-child' ); ?>"
			>
			<input type="hidden" name="post_type" value="product">
			<button type="submit"><?php esc_html_e( 'Search', 'colours-child' ); ?></button>
		</form>
	</dialog>
</header>
