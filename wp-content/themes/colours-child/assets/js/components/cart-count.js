( function ( document, window ) {
	'use strict';

	const cartCountSelector = '.colours-header__cart-count';
	const cartStoreName = 'wc/store/cart';
	const documentRoot  = document.documentElement;

	if ( ! document.querySelector( cartCountSelector ) ) {
		return;
	}

	if (
		! window.wp ||
		! window.wp.data ||
		'function' !== typeof window.wp.data.select ||
		'function' !== typeof window.wp.data.subscribe
	) {
		console.error( 'COLOURS cart count requires the WooCommerce cart data store.' );
		return;
	}

	const cartStore = window.wp.data.select( cartStoreName );

	if (
		! cartStore ||
		'function' !== typeof cartStore.getCartData ||
		'function' !== typeof cartStore.hasFinishedResolution
	) {
		console.error( 'COLOURS could not access the WooCommerce cart data store.' );
		return;
	}

	if ( 'true' === documentRoot.dataset.coloursCartCountSubscribed ) {
		return;
	}

	const numberFormat = new Intl.NumberFormat( document.documentElement.lang || undefined );

	function syncCartCount() {
		const store = window.wp.data.select( cartStoreName );

		if ( ! store.hasFinishedResolution( 'getCartData', [] ) ) {
			return;
		}

		const cartCount = document.querySelector( cartCountSelector );

		if ( ! cartCount ) {
			return;
		}

		const cartData  = store.getCartData();
		const itemCount = cartData && cartData.itemsCount;

		if ( ! Number.isSafeInteger( itemCount ) || itemCount < 0 ) {
			console.error( 'COLOURS could not read a valid item count from the WooCommerce cart data store.' );
			return;
		}

		const formattedCount = numberFormat.format( itemCount );

		if ( cartCount.textContent !== formattedCount ) {
			cartCount.textContent = formattedCount;
		}
	}

	const unsubscribe = window.wp.data.subscribe( syncCartCount, cartStoreName );

	if ( 'function' !== typeof unsubscribe ) {
		console.error( 'COLOURS could not subscribe to WooCommerce cart updates.' );
		return;
	}

	documentRoot.dataset.coloursCartCountSubscribed = 'true';
	syncCartCount();
} )( document, window );
