(() => {
	'use strict';

	const video = document.querySelector( '.colours-product-video-widget' );

	if (
		!( video instanceof HTMLDialogElement ) ||
		video.dataset.controllerReady === 'true'
	) {
		return;
	}

	const expandButton = video.querySelector( '[data-product-video-expand]' );
	const dismissButton = video.querySelector( '[data-product-video-dismiss]' );
	const closeButton = video.querySelector( '[data-product-video-close]' );
	const title = video.querySelector( '.colours-product-video-widget__title' );
	const embed = video.querySelector( '.instagram-media' );
	const embedFrameContainer = video.querySelector( '[data-product-video-frame]' );
	const embedFallbackLink = embed ? embed.querySelector( 'a' ) : null;
	const status = video.querySelector( '[data-product-video-status]' );

	if ( ! expandButton || ! dismissButton || ! closeButton || ! title || ! embed || ! embedFrameContainer || ! status ) {
		return;
	}

	video.dataset.controllerReady = 'true';

	const supportsModalDialog =
		'function' === typeof video.showModal &&
		'function' === typeof video.close;
	const embedPromiseKey = '__coloursInstagramEmbedScriptPromise';
	let expanded = false;
	let dismissed = false;
	let scrollSnapshot = null;
	let embedResizeObserver = null;
	let resizeFrame = 0;

	expandButton.hidden = ! supportsModalDialog;

	function createInstagramIcon() {
		const namespace = 'http://www.w3.org/2000/svg';
		const icon = document.createElementNS( namespace, 'svg' );
		const frame = document.createElementNS( namespace, 'rect' );
		const lens = document.createElementNS( namespace, 'circle' );
		const indicator = document.createElementNS( namespace, 'circle' );

		icon.setAttribute( 'class', 'colours-product-video-widget__instagram-icon' );
		icon.setAttribute( 'viewBox', '0 0 24 24' );
		icon.setAttribute( 'fill', 'none' );
		icon.setAttribute( 'stroke', 'currentColor' );
		icon.setAttribute( 'stroke-width', '2' );
		icon.setAttribute( 'stroke-linecap', 'round' );
		icon.setAttribute( 'stroke-linejoin', 'round' );
		icon.setAttribute( 'aria-hidden', 'true' );
		icon.setAttribute( 'focusable', 'false' );

		frame.setAttribute( 'x', '3' );
		frame.setAttribute( 'y', '3' );
		frame.setAttribute( 'width', '18' );
		frame.setAttribute( 'height', '18' );
		frame.setAttribute( 'rx', '5' );
		lens.setAttribute( 'cx', '12' );
		lens.setAttribute( 'cy', '12' );
		lens.setAttribute( 'r', '4' );
		indicator.setAttribute( 'cx', '17.5' );
		indicator.setAttribute( 'cy', '6.5' );
		indicator.setAttribute( 'r', '1' );
		indicator.setAttribute( 'fill', 'currentColor' );
		indicator.setAttribute( 'stroke', 'none' );

		icon.append( frame, lens, indicator );

		return icon;
	}

	function createControlIcon( paths ) {
		const namespace = 'http://www.w3.org/2000/svg';
		const icon = document.createElementNS( namespace, 'svg' );

		icon.setAttribute( 'class', 'colours-product-video-widget__icon' );
		icon.setAttribute( 'viewBox', '0 0 24 24' );
		icon.setAttribute( 'fill', 'none' );
		icon.setAttribute( 'stroke', 'currentColor' );
		icon.setAttribute( 'stroke-width', '2' );
		icon.setAttribute( 'stroke-linecap', 'round' );
		icon.setAttribute( 'stroke-linejoin', 'round' );
		icon.setAttribute( 'aria-hidden', 'true' );
		icon.setAttribute( 'focusable', 'false' );

		paths.forEach( ( pathData ) => {
			const path = document.createElementNS( namespace, 'path' );
			path.setAttribute( 'd', pathData );
			icon.appendChild( path );
		} );

		return icon;
	}

	title.replaceChildren( createInstagramIcon() );
	title.setAttribute( 'aria-label', 'Instagram product video' );
	title.title = 'Instagram product video';

	expandButton.replaceChildren(
		createControlIcon( [ 'M15 3h6v6', 'M21 3l-7 7', 'M3 21l7-7', 'M9 21H3v-6' ] )
	);
	dismissButton.replaceChildren( createControlIcon( [ 'M18 6 6 18', 'm6 6 12 12' ] ) );
	closeButton.replaceChildren( createControlIcon( [ 'M18 6 6 18', 'm6 6 12 12' ] ) );
	[ expandButton, dismissButton, closeButton ].forEach( ( button ) => {
		button.title = button.getAttribute( 'aria-label' ) || '';
	} );

	function getInstagramEmbedsApi() {
		if (
			window.instgrm &&
			window.instgrm.Embeds &&
			'function' === typeof window.instgrm.Embeds.process
		) {
			return window.instgrm.Embeds;
		}

		return null;
	}

	function loadInstagramEmbedScript() {
		const embedsApi = getInstagramEmbedsApi();

		if ( embedsApi ) {
			return Promise.resolve( embedsApi );
		}

		if ( window[ embedPromiseKey ] ) {
			return window[ embedPromiseKey ];
		}

		let script = document.querySelector(
			'script[src^="https://www.instagram.com/embed.js"]'
		);

		const scriptPromise = new Promise( ( resolve, reject ) => {
			let settled = false;
			const deadline = Date.now() + 15000;

			function finish( error, api ) {
				if ( settled ) {
					return;
				}

				settled = true;
				script.removeEventListener( 'error', handleError );

				if ( error ) {
					reject( error );
					return;
				}

				resolve( api );
			}

			function handleError() {
				finish( new Error( 'Instagram embed script failed to load.' ) );
			}

			function checkForApi() {
				if ( settled ) {
					return;
				}

				const api = getInstagramEmbedsApi();

				if ( api ) {
					finish( null, api );
					return;
				}

				if ( Date.now() >= deadline ) {
					finish( new Error( 'Instagram embed API is unavailable.' ) );
					return;
				}

				window.setTimeout( checkForApi, 100 );
			}

			if ( ! script ) {
				script = document.createElement( 'script' );
				script.src = 'https://www.instagram.com/embed.js';
				script.async = true;
			}

			script.addEventListener( 'error', handleError, { once: true } );

			if ( ! script.isConnected ) {
				document.head.appendChild( script );
			}

			checkForApi();
		} );

		window[ embedPromiseKey ] = scriptPromise;
		scriptPromise.then(
			() => {},
			() => {
				if ( window[ embedPromiseKey ] === scriptPromise ) {
					window[ embedPromiseKey ] = null;
				}
			}
		);

		return scriptPromise;
	}

	function findEmbedFrame() {
		const frame = embedFrameContainer.querySelector( 'iframe.instagram-media' );

		if ( ! frame ) {
			return null;
		}

		return frame.offsetWidth > 100 && frame.offsetHeight > 100 ? frame : null;
	}

	function waitForEmbedFrame() {
		if ( findEmbedFrame() ) {
			return Promise.resolve();
		}

		return new Promise( ( resolve, reject ) => {
			const deadline = Date.now() + 15000;

			function checkForFrame() {
				if ( findEmbedFrame() ) {
					resolve();
					return;
				}

				if ( Date.now() >= deadline ) {
					reject( new Error( 'Instagram did not render a visible embed frame.' ) );
					return;
				}

				window.setTimeout( checkForFrame, 250 );
			}

			checkForFrame();
		} );
	}

	function fitEmbedFrame() {
		resizeFrame = 0;

		const frame = findEmbedFrame();

		if ( ! frame ) {
			return;
		}

		const frameWidth = frame.offsetWidth;
		const frameHeight = frame.offsetHeight;
		const contentWidth = video.querySelector( '.colours-product-video-widget__content' ).clientWidth;
		let scale = 1;

		if ( ! expanded ) {
			const videoStyle = window.getComputedStyle( video );
			const headerStyle = window.getComputedStyle( video.querySelector( '.colours-product-video-widget__header' ) );
			const nonVideoHeight =
				video.querySelector( '.colours-product-video-widget__header' ).offsetHeight +
				parseFloat( headerStyle.marginBottom || 0 ) +
				parseFloat( videoStyle.paddingTop || 0 ) +
				parseFloat( videoStyle.paddingBottom || 0 ) +
				parseFloat( videoStyle.borderTopWidth || 0 ) +
				parseFloat( videoStyle.borderBottomWidth || 0 );
			const maxWidgetHeight = parseFloat( videoStyle.maxHeight );
			const availableVideoHeight = Math.max( 1, maxWidgetHeight - nonVideoHeight );

			scale = Math.min( 1, contentWidth / frameWidth, availableVideoHeight / frameHeight );
		}

		embedFrameContainer.style.setProperty( '--product-video-embed-scale', String( scale ) );
		embedFrameContainer.style.width = `${ frameWidth * scale }px`;
		embedFrameContainer.style.height = `${ frameHeight * scale }px`;
	}

	function scheduleEmbedFit() {
		if ( resizeFrame || dismissed ) {
			return;
		}

		resizeFrame = window.requestAnimationFrame( fitEmbedFrame );
	}

	function observeEmbedFrame() {
		const frame = findEmbedFrame();

		if ( ! frame ) {
			return;
		}

		if ( 'function' === typeof ResizeObserver ) {
			if ( embedResizeObserver ) {
				embedResizeObserver.disconnect();
			}

			embedResizeObserver = new ResizeObserver( scheduleEmbedFit );
			embedResizeObserver.observe( frame );
		}

		scheduleEmbedFit();
	}

	function showEmbedFallback() {
		video.dataset.embedStatus = 'unavailable';
		embedFrameContainer.hidden = true;

		if ( embedFallbackLink ) {
			embedFallbackLink.hidden = true;
		}

		status.hidden = false;
	}

	function loadInstagramEmbed() {
		const embedsApi = getInstagramEmbedsApi();
		const embedding = embedsApi
			? Promise.resolve().then( () => embedsApi.process() )
			: loadInstagramEmbedScript();

		embedding
			.then( waitForEmbedFrame )
			.then( () => {
				video.dataset.embedStatus = 'ready';
				embedFrameContainer.hidden = false;
				status.hidden = true;
				video.querySelector( '.colours-product-video-widget__link' ).hidden = true;
				observeEmbedFrame();
			} )
			.catch( showEmbedFallback );
	}

	function saveInlineProperties( element, properties ) {
		const saved = {};

		properties.forEach( ( property ) => {
			saved[ property ] = {
				value: element.style.getPropertyValue( property ),
				priority: element.style.getPropertyPriority( property ),
			};
		} );

		return saved;
	}

	function restoreInlineProperties( element, saved ) {
		Object.keys( saved ).forEach( ( property ) => {
			const previous = saved[ property ];

			if ( previous.value ) {
				element.style.setProperty( property, previous.value, previous.priority );
			} else {
				element.style.removeProperty( property );
			}
		} );
	}

	function lockBackgroundScroll() {
		const body = document.body;
		const root = document.documentElement;

		scrollSnapshot = {
			scrollY: window.scrollY,
			body: saveInlineProperties( body, [ 'position', 'top', 'left', 'right', 'width', 'overflow' ] ),
			root: saveInlineProperties( root, [ 'overflow' ] ),
		};

		body.style.setProperty( 'position', 'fixed' );
		body.style.setProperty( 'top', `${ -scrollSnapshot.scrollY }px` );
		body.style.setProperty( 'left', '0' );
		body.style.setProperty( 'right', '0' );
		body.style.setProperty( 'width', '100%' );
		body.style.setProperty( 'overflow', 'hidden' );
		root.style.setProperty( 'overflow', 'hidden' );
	}

	function restoreBackgroundScroll() {
		if ( ! scrollSnapshot ) {
			return;
		}

		const saved = scrollSnapshot;
		scrollSnapshot = null;

		restoreInlineProperties( document.body, saved.body );
		restoreInlineProperties( document.documentElement, saved.root );
		window.scrollTo( 0, saved.scrollY );
	}

	function openExpandedView() {
		if ( ! supportsModalDialog || dismissed || expanded ) {
			return;
		}

		video.close();
		video.classList.add( 'is-expanded' );

		try {
			video.showModal();
		} catch ( error ) {
			video.classList.remove( 'is-expanded' );
			video.setAttribute( 'open', '' );
			return;
		}

		expanded = true;
		video.dataset.mode = 'expanded';
		video.setAttribute( 'aria-modal', 'true' );
		expandButton.hidden = true;
		dismissButton.hidden = true;
		closeButton.hidden = false;
		lockBackgroundScroll();
		scheduleEmbedFit();
		closeButton.focus();
	}

	function closeExpandedView() {
		if ( ! expanded ) {
			return;
		}

		expanded = false;
		video.close();
		video.classList.remove( 'is-expanded' );
		video.removeAttribute( 'aria-modal' );
		video.setAttribute( 'open', '' );
		video.dataset.mode = 'compact';
		closeButton.hidden = true;
		dismissButton.hidden = false;
		expandButton.hidden = ! supportsModalDialog;
		restoreBackgroundScroll();
		expandButton.focus( { preventScroll: true } );
		scheduleEmbedFit();
	}

	function dismissWidget() {
		if ( expanded || dismissed ) {
			return;
		}

		dismissed = true;
		video.hidden = true;
	}

	expandButton.addEventListener( 'click', openExpandedView );
	dismissButton.addEventListener( 'click', dismissWidget );
	closeButton.addEventListener( 'click', closeExpandedView );

	video.addEventListener( 'cancel', ( event ) => {
		if ( expanded ) {
			event.preventDefault();
			closeExpandedView();
		}
	} );

	video.addEventListener( 'click', ( event ) => {
		if ( expanded && event.target === video ) {
			closeExpandedView();
		}
	} );

	document.addEventListener(
		'keydown',
		( event ) => {
			if ( expanded && 'Escape' === event.key ) {
				event.preventDefault();
				closeExpandedView();
			}
		},
		true
	);

	window.addEventListener( 'resize', scheduleEmbedFit );
	loadInstagramEmbed();
})();
