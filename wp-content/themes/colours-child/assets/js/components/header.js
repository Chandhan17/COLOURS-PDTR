( function ( document, window ) {
	'use strict';

	const toggle = document.querySelector( '[data-colours-menu-toggle]' );
	const navigation = document.querySelector( '[data-colours-navigation]' );
	const desktopQuery = window.matchMedia( '(min-width: 48.001rem)' );
	const searchTrigger = document.querySelector( '[data-colours-search-trigger]' );
	const searchDrawer = document.querySelector( '[data-colours-search-drawer]' );
	const searchInput = searchDrawer ? searchDrawer.querySelector( 'input[type="search"]' ) : null;

	function setNavigationOpen( isOpen, moveFocus ) {
		if ( ! toggle || ! navigation ) {
			return;
		}

		const label = toggle.querySelector( '[data-colours-menu-label]' );

		toggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
		navigation.classList.toggle( 'is-open', isOpen );

		if ( label ) {
			label.textContent = isOpen ? label.dataset.closeLabel : label.dataset.openLabel;
		}

		if ( isOpen && moveFocus ) {
			const firstLink = navigation.querySelector( 'a' );

			if ( firstLink ) {
				firstLink.focus();
			}
		}
	}

	if ( toggle && navigation ) {
		toggle.addEventListener( 'click', function () {
			const isOpen = 'true' === toggle.getAttribute( 'aria-expanded' );
			setNavigationOpen( ! isOpen, ! isOpen );
		} );

		navigation.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( 'a' ) && ! desktopQuery.matches ) {
				setNavigationOpen( false, false );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && 'true' === toggle.getAttribute( 'aria-expanded' ) ) {
				setNavigationOpen( false, false );
				toggle.focus();
			}
		} );

		const resetNavigation = function () {
			setNavigationOpen( false, false );
		};

		if ( desktopQuery.addEventListener ) {
			desktopQuery.addEventListener( 'change', resetNavigation );
		} else {
			desktopQuery.addListener( resetNavigation );
		}
	}

	if ( searchTrigger && searchDrawer ) {
		const closeButton = searchDrawer.querySelector( '[data-colours-search-close]' );

		function closeSearchDrawer() {
			if ( 'function' === typeof searchDrawer.close && searchDrawer.open ) {
				searchDrawer.close();
			} else if ( searchDrawer.open ) {
				searchDrawer.removeAttribute( 'open' );
				searchTrigger.setAttribute( 'aria-expanded', 'false' );
				searchTrigger.focus();
			}
		}

		searchTrigger.addEventListener( 'click', function () {
			if ( toggle && 'true' === toggle.getAttribute( 'aria-expanded' ) ) {
				setNavigationOpen( false, false );
			}

			if ( 'function' === typeof searchDrawer.showModal ) {
				searchDrawer.showModal();
			} else {
				searchDrawer.setAttribute( 'open', '' );
			}

			searchTrigger.setAttribute( 'aria-expanded', 'true' );

			if ( searchInput ) {
				searchInput.focus();
			}
		} );

		if ( closeButton ) {
			closeButton.addEventListener( 'click', closeSearchDrawer );
		}

		searchDrawer.addEventListener( 'click', function ( event ) {
			if ( event.target === searchDrawer ) {
				closeSearchDrawer();
			}
		} );

		searchDrawer.addEventListener( 'close', function () {
			searchTrigger.setAttribute( 'aria-expanded', 'false' );
			searchTrigger.focus();
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && searchDrawer.open ) {
				event.preventDefault();
				closeSearchDrawer();
			}
		} );
	}
} )( document, window );
