( function ( document, window ) {
	'use strict';

	const wordmark = document.querySelector( '[data-colours-wordmark]' );
	const origin = document.querySelector( '[data-colours-wordmark-origin]' );
	const target = document.querySelector( '[data-colours-wordmark-target]' );

	if ( ! wordmark || ! origin || ! target ) {
		return;
	}

	const reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	let startX = 0;
	let startY = 0;
	let endX = 0;
	let endY = 0;
	let endScale = 1;
	let transitionDistance = 1;
	let frameRequested = false;
	let measureFrameRequested = false;

	function measure() {
		const originRect = origin.getBoundingClientRect();
		const targetRect = target.getBoundingClientRect();
		const wordmarkWidth = wordmark.offsetWidth;
		const wordmarkHeight = wordmark.offsetHeight;

		startX = originRect.left + window.scrollX + ( originRect.width - wordmarkWidth ) / 2;
		startY = originRect.top + window.scrollY + ( originRect.height - wordmarkHeight ) / 2;
		endScale = Math.min( targetRect.width / wordmarkWidth, targetRect.height / wordmarkHeight );
		endX = targetRect.left + ( targetRect.width - wordmarkWidth * endScale ) / 2;
		endY = targetRect.top + ( targetRect.height - wordmarkHeight * endScale ) / 2;
		transitionDistance = Math.max(
			1,
			Math.min( 360, document.documentElement.scrollHeight - window.innerHeight )
		);
	}

	function updateWordmark() {
		const scrollPosition = Math.max( 0, window.scrollY );
		let progress = Math.min( 1, scrollPosition / transitionDistance );

		document.documentElement.classList.toggle( 'colours-header-scrolled', scrollPosition > 0 );

		if ( reducedMotion.matches ) {
			progress = progress < 0.5 ? 0 : 1;
		}

		const currentX = startX - window.scrollX + ( endX - ( startX - window.scrollX ) ) * progress;
		const currentY = startY - window.scrollY + ( endY - ( startY - window.scrollY ) ) * progress;
		const scale = 1 + ( endScale - 1 ) * progress;

		wordmark.style.transform = 'translate3d(' + currentX + 'px, ' + currentY + 'px, 0) scale(' + scale + ')';
	}

	function scheduleUpdate() {
		if ( frameRequested ) {
			return;
		}

		frameRequested = true;
		window.requestAnimationFrame( function () {
			frameRequested = false;
			updateWordmark();
		} );
	}

	function scheduleMeasure() {
		if ( measureFrameRequested ) {
			return;
		}

		measureFrameRequested = true;
		window.requestAnimationFrame( function () {
			measureFrameRequested = false;
			measure();
			updateWordmark();
		} );
	}

	wordmark.classList.add( 'is-shared' );
	measure();
	updateWordmark();
	document.documentElement.classList.add( 'colours-wordmark-ready' );

	window.addEventListener( 'scroll', scheduleUpdate, { passive: true } );
	window.addEventListener( 'resize', scheduleMeasure );
	window.addEventListener( 'orientationchange', scheduleMeasure );

	if ( window.visualViewport ) {
		window.visualViewport.addEventListener( 'resize', scheduleMeasure );
	}

	if ( reducedMotion.addEventListener ) {
		reducedMotion.addEventListener( 'change', scheduleUpdate );
	} else {
		reducedMotion.addListener( scheduleUpdate );
	}
} )( document, window );
