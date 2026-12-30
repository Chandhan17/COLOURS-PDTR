( function ( $, document, window ) {
	'use strict';

	const config = window.coloursVariationSwatchesData;

	if (
		! config ||
		! config.mapping ||
		! config.resolvedColors ||
		window.coloursVariationSwatchesControllerInitialized
	) {
		return;
	}

	window.coloursVariationSwatchesControllerInitialized = true;

	const fallbackColour = isValidHex( config.fallback ) ? config.fallback : '#D8D4CF';
	const formStates = new WeakMap();
	const optionSnapshots = new WeakMap();

	function isValidHex( value ) {
		return 'string' === typeof value && /^#[\da-f]{3}(?:[\da-f]{3})?$/i.test( value );
	}

	function captureFormOptions( form ) {
		if ( optionSnapshots.has( form ) ) {
			return optionSnapshots.get( form );
		}

		const snapshots = new Map();

		form.querySelectorAll( '.variations select' ).forEach( function ( select ) {
			const options = Array.from( select.options )
				.filter( function ( option ) {
					return '' !== option.value;
				} )
				.map( function ( option ) {
					return {
						value: option.value,
						label: option.textContent.trim(),
					};
				} );

			snapshots.set( select, options );
		} );

		optionSnapshots.set( form, snapshots );

		return snapshots;
	}

	function getAttributeType( select ) {
		const row = select.closest( 'tr' );
		const label = row ? row.querySelector( '.label label' ) : null;
		const labelText = label ? label.textContent.trim() : '';
		const attributeName = (
			select.getAttribute( 'data-attribute_name' ) ||
			select.name ||
			''
		)
			.toLowerCase()
			.replace( /^attribute_/, '' )
			.replace( /^pa_/, '' )
			.replace( /[_-]+/g, ' ' );
		const descriptor = ( labelText + ' ' + attributeName )
			.toLowerCase()
			.replace( /[^a-z0-9]+/g, ' ' )
			.trim();

		if ( /(^|\s)colou?r(\s|$)/.test( descriptor ) ) {
			return 'colour';
		}

		if ( /(^|\s)size(\s|$)/.test( descriptor ) ) {
			return 'size';
		}

		return '';
	}

	function getApparelSizeRank( label ) {
		const size = label.replace( /\s+/g, '' ).toUpperCase();
		const alphaSize = size.match( /^(X*)(S|M|L)$/ );

		if ( alphaSize ) {
			if ( 'S' === alphaSize[2] ) {
				return -alphaSize[1].length;
			}

			if ( 'M' === alphaSize[2] ) {
				return alphaSize[1] ? null : 1;
			}

			return 2 + alphaSize[1].length;
		}

		const numberedSize = size.match( /^(\d+)XL$/ );

		return numberedSize ? 2 + parseInt( numberedSize[1], 10 ) : null;
	}

	function sortSizeOptions( options ) {
		return options.slice().sort( function ( first, second ) {
			const firstRank = getApparelSizeRank( first.label );
			const secondRank = getApparelSizeRank( second.label );

			if ( null !== firstRank && null !== secondRank && firstRank !== secondRank ) {
				return firstRank - secondRank;
			}

			if ( null !== firstRank && null === secondRank ) {
				return -1;
			}

			if ( null === firstRank && null !== secondRank ) {
				return 1;
			}

			return first.label.localeCompare( second.label, undefined, {
				numeric: true,
				sensitivity: 'base',
			} );
		} );
	}

	function getColourInfo( option ) {
		const resolved = config.resolvedColors[ option.value ];

		return {
			hex: resolved && isValidHex( resolved.hex ) ? resolved.hex : fallbackColour,
			label: resolved && resolved.original_name ? resolved.original_name : option.label,
		};
	}

	function createButton( select, option, type ) {
		const button = document.createElement( 'button' );

		button.type = 'button';
		button.className = 'colours-variation-control colours-variation-control--' + type;
		button.dataset.value = option.value;
		button.setAttribute( 'aria-label', option.label );
		button.setAttribute( 'aria-pressed', 'false' );

		if ( 'colour' === type ) {
			const colour = getColourInfo( option );
			button.title = colour.label;
			button.style.setProperty( '--colours-variation-swatch-colour', colour.hex );
		} else {
			button.textContent = option.label;
		}

		button.addEventListener( 'click', function () {
			if ( button.disabled ) {
				return;
			}

			select.value = option.value;
			$( select ).trigger( 'change' );
		} );

		return button;
	}

	function syncForm( form ) {
		const state = formStates.get( form );

		if ( ! state ) {
			return;
		}

		state.entries.forEach( function ( entry ) {
			const selectedValue = entry.select.value;

			entry.options.forEach( function ( option ) {
				const button = entry.buttons.get( option.value );
				const currentOption = Array.from( entry.select.options ).find( function ( selectOption ) {
					return selectOption.value === option.value;
				} );
				const unavailable = ! currentOption || currentOption.disabled || currentOption.hidden;
				const selected = selectedValue === option.value;

				button.disabled = unavailable;
				button.classList.toggle( 'is-unavailable', unavailable );
				button.classList.toggle( 'is-selected', selected );
				button.setAttribute( 'aria-disabled', unavailable ? 'true' : 'false' );
				button.setAttribute( 'aria-pressed', selected ? 'true' : 'false' );

				if ( entry.selectedLabels.has( option.value ) ) {
					entry.selectedLabels.get( option.value ).hidden = ! selected;
				}
			} );
		} );
	}

	function updateResetLink( form ) {
		const resetLink = form.querySelector( '.reset_variations' );

		if ( ! resetLink ) {
			return;
		}

		resetLink.textContent = 'Clear selection';
		resetLink.setAttribute( 'aria-label', 'Clear selection' );
		resetLink.classList.add( 'colours-variation-reset' );
	}

	function initializeForm( form ) {
		if ( formStates.has( form ) ) {
			updateResetLink( form );
			syncForm( form );
			return;
		}

		const snapshots = captureFormOptions( form );
		const entries = [];

		form.querySelectorAll( '.variations select' ).forEach( function ( select ) {
			const type = getAttributeType( select );
			const sourceOptions = snapshots.get( select ) || [];
			const options = 'size' === type ? sortSizeOptions( sourceOptions ) : sourceOptions;

			if ( ! type || ! options.length ) {
				return;
			}

			const row = select.closest( 'tr' );
			const label = row ? row.querySelector( '.label label' ) : null;
			const controls = document.createElement( 'div' );
			const buttons = new Map();
			const selectedLabels = new Map();

			controls.className = 'colours-variation-controls colours-variation-controls--' + type;
			controls.setAttribute( 'role', 'group' );
			controls.setAttribute(
				'aria-label',
				label && label.textContent.trim() ? label.textContent.trim() : ( 'colour' === type ? 'Colour' : 'Size' )
			);

			options.forEach( function ( option ) {
				const button = createButton( select, option, type );
				buttons.set( option.value, button );

				if ( 'colour' === type ) {
					const swatchOption = document.createElement( 'span' );
					const selectedLabel = document.createElement( 'span' );

					swatchOption.className = 'colours-variation-swatch-option';
					selectedLabel.className = 'colours-variation-selected-colour';
					selectedLabel.hidden = true;
					selectedLabel.setAttribute( 'aria-hidden', 'true' );
					selectedLabel.textContent = option.label;
					swatchOption.appendChild( button );
					swatchOption.appendChild( selectedLabel );
					controls.appendChild( swatchOption );
					selectedLabels.set( option.value, selectedLabel );
				} else {
					controls.appendChild( button );
				}
			} );

			select.insertAdjacentElement( 'afterend', controls );
			select.classList.add( 'colours-variation-select--enhanced' );
			entries.push( {
				select: select,
				options: options,
				controls: controls,
				buttons: buttons,
				selectedLabels: selectedLabels,
			} );
		} );

		if ( ! entries.length ) {
			return;
		}

		formStates.set( form, { entries: entries } );
		updateResetLink( form );

		$( form ).on(
			'change.coloursVariationSwatches',
			'.variations select',
			function () {
				syncForm( form );
			}
		);
		$( form ).on(
			'woocommerce_update_variation_values.coloursVariationSwatches found_variation.coloursVariationSwatches show_variation.coloursVariationSwatches hide_variation.coloursVariationSwatches reset_data.coloursVariationSwatches reset_image.coloursVariationSwatches',
			function () {
				syncForm( form );
			}
		);

		syncForm( form );
	}

	document.querySelectorAll( '.variations_form' ).forEach( captureFormOptions );

	$( document ).on(
		'wc_variation_form.coloursVariationSwatches',
		'.variations_form',
		function () {
			captureFormOptions( this );
			initializeForm( this );
		}
	);

	$( function () {
		document.querySelectorAll( '.variations_form' ).forEach( initializeForm );
	} );
} )( jQuery, document, window );
