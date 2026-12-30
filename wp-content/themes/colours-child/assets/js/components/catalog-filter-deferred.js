import { getConfig, getContext, getElement, store, withScope } from '@wordpress/interactivity';

const STORE_NAME = 'woocommerce/product-filters';
const ROOT_SELECTOR = '.wp-block-woocommerce-product-filters.is-mobile-overlay';
const NATIVE_APPLY_SELECTOR = '.wc-block-product-filters__apply';
const DESKTOP_APPLY_CLASS = 'colours-catalog-filter-deferred__apply';
const PRICE_DEBOUNCE_MS = 1000;

const controllers = new WeakMap();
const controllerSet = new Set();

function logUnavailable(reason) {
	console.error(`COLOURS deferred catalog filters are unavailable: ${reason}`);
}

function normalizePriceInput(value) {
	const currency = getConfig('woocommerce')?.currency;

	if (!currency) {
		return value;
	}

	let normalized = value.trim();

	[currency.symbol, currency.thousandSeparator].forEach((separator) => {
		if (typeof separator === 'string' && separator) {
			normalized = normalized.split(separator).join('');
		}
	});

	if (
		typeof currency.decimalSeparator === 'string' &&
		currency.decimalSeparator &&
		currency.decimalSeparator !== '.'
	) {
		normalized = normalized.split(currency.decimalSeparator).join('.');
	}

	return normalized;
}

function getRawMethod(target, name) {
	const descriptor = Object.getOwnPropertyDescriptor(target, name);

	return descriptor && typeof descriptor.value === 'function' ? descriptor.value : null;
}

function cloneFilters(filters) {
	if (!Array.isArray(filters)) {
		return null;
	}

	return filters.map((filter) => ({ ...filter }));
}

function getPriceInputValues(root) {
	const values = {};

	['min', 'max'].forEach((axis) => {
		const word = axis === 'min' ? 'minimum' : 'maximum';
		const input = root.querySelector(`input[type="text"][aria-label="Filter products by ${word} price"]`);

		if (input) {
			values[axis] = input.value;
		}
	});

	return Object.keys(values).length ? values : null;
}

function getFilterKey(filter) {
	return [filter.type || '', filter.value || '', filter.attributeQueryType || ''].join('\u001f');
}

function areFiltersEqual(first, second) {
	if (!Array.isArray(first) || !Array.isArray(second) || first.length !== second.length) {
		return false;
	}

	const firstKeys = first.map(getFilterKey).sort();
	const secondKeys = second.map(getFilterKey).sort();

	return firstKeys.every((key, index) => key === secondKeys[index]);
}

function getRootFromElement(element) {
	if (!(element instanceof Element)) {
		return null;
	}

	return element.closest(ROOT_SELECTOR);
}

function getControllerForCurrentAction() {
	const element = getElement()?.ref;
	const root = getRootFromElement(element);

	return root ? controllers.get(root) || null : null;
}

function getContextSafely() {
	try {
		return getContext();
	} catch (error) {
		console.error('COLOURS deferred catalog filters could not read the WooCommerce filter context.', error);
		return null;
	}
}

function getDesktopButtonVisibility(controller) {
	const openButton = controller.root.querySelector('.wc-block-product-filters__open-overlay');

	if (!openButton) {
		return null;
	}

	return 'none' === window.getComputedStyle(openButton).display;
}

function updateButtons(controller) {
	if (controller.desktopButton) {
		controller.desktopButton.hidden = !controller.isDesktop;
		controller.desktopButton.disabled = !controller.dirty || controller.applying;
	}

	const nativeApply = controller.root.querySelector(
		`.wc-block-product-filters__overlay-footer ${NATIVE_APPLY_SELECTOR}`
	);

	if (nativeApply) {
		nativeApply.disabled = controller.applying;
	}
}

function updateController(controller, context) {
	if (!context || !Array.isArray(context.activeFilters)) {
		return false;
	}

	controller.context = context;
	controller.dirty =
		controller.priceTimers.size > 0 ||
		!areFiltersEqual(context.activeFilters, controller.appliedFilters);
	controller.runApplyInScope = withScope(function* () {
		yield* applyDraft(controller);
	});

	updateButtons(controller);

	return true;
}

function clearPriceTimer(controller, axis) {
	const entry = controller.priceTimers.get(axis);

	if (entry) {
		window.clearTimeout(entry.timer);
		controller.priceTimers.delete(axis);
	}
}

function clearPriceTimers(controller) {
	controller.priceTimers.forEach((entry) => window.clearTimeout(entry.timer));
	controller.priceTimers.clear();
}

function restoreAppliedFilters(controller, context, closeDrawer = false) {
	clearPriceTimers(controller);

	const targetContext = context || controller.context;

	if (targetContext && Array.isArray(targetContext.activeFilters)) {
		targetContext.activeFilters = cloneFilters(controller.appliedFilters) || [];
		controller.context = targetContext;

		if (closeDrawer) {
			targetContext.isOverlayOpened = false;
		}
	}

	if (controller.appliedPriceInputs) {
		['min', 'max'].forEach((axis) => {
			const word = axis === 'min' ? 'minimum' : 'maximum';
			const input = controller.root.querySelector(
				`input[type="text"][aria-label="Filter products by ${word} price"]`
			);

			if (input && Object.hasOwn(controller.appliedPriceInputs, axis)) {
				input.value = controller.appliedPriceInputs[axis];
			}
		});
	}

	controller.dirty = false;
	controller.drawerOpen = false;
	updateButtons(controller);
}

function currentFiltersDiffer(controller, context) {
	return (
		controller.priceTimers.size > 0 ||
		!areFiltersEqual(context.activeFilters, controller.appliedFilters)
	);
}

function* applyDraft(controller) {
	if (controller.applying) {
		return;
	}

	const context = getContextSafely();

	if (!context || !Array.isArray(context.activeFilters)) {
		throw new Error('The WooCommerce filter context is unavailable during Apply.');
	}

	controller.context = context;
	controller.applying = true;
	updateButtons(controller);

	try {
		controller.priceTimers.forEach((entry) => {
			window.clearTimeout(entry.timer);
			entry.apply();
		});
		controller.priceTimers.clear();

		const updatedContext = getContextSafely();

		if (!updatedContext || !Array.isArray(updatedContext.activeFilters)) {
			throw new Error('The WooCommerce filter context was lost while applying price values.');
		}

		controller.context = updatedContext;
		controller.dirty = currentFiltersDiffer(controller, updatedContext);

		if (controller.dirty) {
			const startingUrl = window.location.href;

			yield* controller.nativeNavigate();

			if (window.location.href === startingUrl && controller.root.isConnected) {
				controller.appliedFilters = cloneFilters(updatedContext.activeFilters) || [];
				controller.appliedPriceInputs = getPriceInputValues(controller.root);
				controller.dirty = false;
			}
		}
	} finally {
		controller.applying = false;
		updateButtons(controller);
	}
}

function makePriceDebounce(controller, axis, event) {
	const input = event?.target;

	if (!(input instanceof HTMLInputElement)) {
		logUnavailable(`the native ${axis} price input did not provide an input element.`);
		return;
	}

	clearPriceTimer(controller, axis);

	const value = normalizePriceInput(input.value);
	const applyValue = withScope(() => {
		(axis === 'min' ? controller.nativeSetMin : controller.nativeSetMax)({
			target: { value },
		});

		const context = getContextSafely();

		if (context) {
			updateController(controller, context);
		}
	});
	const entry = {
		apply: applyValue,
		timer: null,
	};

	entry.timer = window.setTimeout(() => {
		if (controller.priceTimers.get(axis) !== entry) {
			return;
		}

		controller.priceTimers.delete(axis);
		entry.apply();
	}, PRICE_DEBOUNCE_MS);

	controller.priceTimers.set(axis, entry);

	const context = getContextSafely();

	if (context) {
		updateController(controller, context);
	}
}

function makeController(root, nativeNavigate) {
	const contextMarkup = root.getAttribute('data-wp-context');
	let rootContext;

	try {
		rootContext = JSON.parse(contextMarkup || '{}');
	} catch (error) {
		logUnavailable('the native filter root context could not be parsed.');
		return null;
	}

	if (!Array.isArray(rootContext.activeFilters)) {
		logUnavailable('the native filter root does not expose its applied filters.');
		return null;
	}

	const content = root.querySelector('.wc-block-product-filters__overlay-content');
	const openButton = root.querySelector('.wc-block-product-filters__open-overlay');
	const nativeApply = root.querySelector(NATIVE_APPLY_SELECTOR);

	if (!content || !openButton || !nativeApply) {
		logUnavailable('the expected native filter content, drawer trigger, or Apply button is missing.');
		return null;
	}

	const controller = {
		appliedFilters: cloneFilters(rootContext.activeFilters) || [],
		appliedPriceInputs: getPriceInputValues(root),
		applying: false,
		context: null,
		dirty: false,
		drawerOpen: false,
		desktopButton: null,
		isDesktop: false,
		nativeNavigate,
		nativeSetMax: null,
		nativeSetMin: null,
		priceTimers: new Map(),
		root,
		runApplyInScope: null,
	};

	controllers.set(root, controller);
	controllerSet.add(controller);

	return controller;
}

function addDesktopApplyButton(controller) {
	const button = document.createElement('button');

	button.type = 'button';
	button.className = `wc-block-product-filters__apply wp-element-button ${DESKTOP_APPLY_CLASS}`;
	button.textContent = 'Apply Filters';
	button.disabled = true;
	button.setAttribute('aria-label', 'Apply Filters');
	button.addEventListener('click', () => {
		if (button.disabled || controller.applying) {
			return;
		}

		if (typeof controller.runApplyInScope !== 'function') {
			logUnavailable('no active WooCommerce filter action scope is available for the desktop Apply button.');
			return;
		}

		controller.runApplyInScope().catch((error) => {
			console.error('COLOURS deferred catalog filters could not apply the pending selections.', error);
		});
	});

	controller.desktopButton = button;
	controller.root.querySelector('.wc-block-product-filters__overlay-content').append(button);
}

function syncResponsiveButton(controller) {
	const wasDesktop = controller.isDesktop;
	const isDesktop = getDesktopButtonVisibility(controller);

	if (null === isDesktop) {
		controller.desktopButton.hidden = true;
		logUnavailable('the native drawer trigger is unavailable for responsive detection.');
		return;
	}

	controller.isDesktop = isDesktop;

	if (!wasDesktop && isDesktop && controller.drawerOpen && controller.dirty) {
		restoreAppliedFilters(controller, controller.context, true);
	}

	updateButtons(controller);
}

function initializeRoots(nativeNavigate) {
	document.querySelectorAll(ROOT_SELECTOR).forEach((root) => {
		if (controllers.has(root)) {
			return;
		}

		const controller = makeController(root, nativeNavigate);

		if (controller) {
			addDesktopApplyButton(controller);
			syncResponsiveButton(controller);
		}
	});

	controllerSet.forEach((controller) => {
		if (!controller.root.isConnected) {
			clearPriceTimers(controller);
			controllerSet.delete(controller);
			controllers.delete(controller.root);
		}
	});
}

function installDeferredFiltering() {
	const roots = Array.from(document.querySelectorAll(ROOT_SELECTOR));

	if (0 === roots.length) {
		logUnavailable('the native Product Filters block was not found on the Shop page.');
		return;
	}

	const filterStore = store(STORE_NAME);
	const actions = filterStore.actions;
	const hasPriceControls = roots.some(
		(root) =>
			root.querySelector('.wp-block-woocommerce-product-filter-price-slider') ||
			root.querySelector('input[type="range"]') ||
			root.querySelector('input[type="text"][aria-label="Filter products by minimum price"]') ||
			root.querySelector('input[type="text"][aria-label="Filter products by maximum price"]')
	);
	const hasActiveFilters = roots.some((root) =>
		root.querySelector('.wp-block-woocommerce-product-filter-active')
	);
	const requiredActions = ['navigate', 'openOverlay', 'closeOverlay'];

	if (hasPriceControls) {
		requiredActions.push(
			'setMin',
			'setMax',
			'debounceSetMinPrice',
			'debounceSetMaxPrice'
		);
	}

	if (hasActiveFilters) {
		requiredActions.push('removeAll', 'remove');
	}

	const nativeActions = {};

	for (const name of requiredActions) {
		nativeActions[name] = getRawMethod(actions, name);

		if (!nativeActions[name]) {
			logUnavailable(`the WooCommerce action "${name}" is not registered.`);
			return;
		}
	}

	initializeRoots(nativeActions.navigate);

	if (0 === controllerSet.size) {
		return;
	}

	for (const controller of controllerSet) {
		controller.nativeSetMin = nativeActions.setMin || null;
		controller.nativeSetMax = nativeActions.setMax || null;
	}

	try {
		const actionOverrides = {
			navigate: function* (...args) {
				const controller = getControllerForCurrentAction();

				if (!controller) {
					yield* nativeActions.navigate(...args);
					return;
				}

				const context = getContextSafely();

				if (context) {
					updateController(controller, context);
				}
			},
			openOverlay(...args) {
				const controller = getControllerForCurrentAction();

				if (controller) {
					const context = getContextSafely();

					if (context) {
						controller.drawerOpen = true;
						updateController(controller, context);
					}
				}

				return nativeActions.openOverlay(...args);
			},
			closeOverlay(...args) {
				const controller = getControllerForCurrentAction();

				if (!controller) {
					return nativeActions.closeOverlay(...args);
				}

				if (controller.applying) {
					return;
				}

				const context = getContextSafely();

				if (!context) {
					return nativeActions.closeOverlay(...args);
				}

				const element = getElement()?.ref;
				const isApplyButton =
					element instanceof Element &&
					element.matches(NATIVE_APPLY_SELECTOR) &&
					controller.root.contains(element);

				controller.context = context;

				if (!isApplyButton) {
					restoreAppliedFilters(controller, context);
					return nativeActions.closeOverlay(...args);
				}

				const scopedApply = withScope(function* () {
					yield* applyDraft(controller);
				});
				const scopedClose = withScope(() => {
					nativeActions.closeOverlay(...args);
				});

				return scopedApply()
					.then(() => {
						scopedClose();
						controller.drawerOpen = false;
					})
					.catch((error) => {
						console.error('COLOURS deferred catalog filters could not apply the pending selections.', error);
					});
			},
		};

		if (hasPriceControls) {
			Object.assign(actionOverrides, {
				setMin(...args) {
					const controller = getControllerForCurrentAction();

					if (controller) {
						clearPriceTimer(controller, 'min');
					}

					const result = nativeActions.setMin.apply(this, args);

					if (controller) {
						const context = getContextSafely();

						if (context) {
							updateController(controller, context);
						}
					}

					return result;
				},
				setMax(...args) {
					const controller = getControllerForCurrentAction();

					if (controller) {
						clearPriceTimer(controller, 'max');
					}

					const result = nativeActions.setMax.apply(this, args);

					if (controller) {
						const context = getContextSafely();

						if (context) {
							updateController(controller, context);
						}
					}

					return result;
				},
				debounceSetMinPrice(event) {
					const controller = getControllerForCurrentAction();

					if (!controller) {
						return nativeActions.debounceSetMinPrice(event);
					}

					makePriceDebounce(controller, 'min', event);
				},
				debounceSetMaxPrice(event) {
					const controller = getControllerForCurrentAction();

					if (!controller) {
						return nativeActions.debounceSetMaxPrice(event);
					}

					makePriceDebounce(controller, 'max', event);
				},
			});
		}

		if (hasActiveFilters) {
			Object.assign(actionOverrides, {
				removeAll(...args) {
					const controller = getControllerForCurrentAction();

					if (controller) {
						clearPriceTimers(controller);
					}

					const result = nativeActions.removeAll.apply(this, args);

					if (controller) {
						const context = getContextSafely();

						if (context) {
							updateController(controller, context);
						}
					}

					return result;
				},
				remove(...args) {
					const controller = getControllerForCurrentAction();

					if (controller && getContextSafely()?.item?.type === 'price') {
						clearPriceTimers(controller);
					}

					return nativeActions.remove.apply(this, args);
				},
			});
		}

		store(STORE_NAME, {
			actions: actionOverrides,
		});
	} catch (error) {
		logUnavailable('the WooCommerce filter store could not be extended.');
		console.error(error);
		return;
	}

	window.addEventListener('resize', () => {
		controllerSet.forEach(syncResponsiveButton);
	}, { passive: true });

	window.addEventListener('popstate', () => {
		controllerSet.forEach((controller) => {
			if (!controller.applying) {
				restoreAppliedFilters(controller, controller.context, true);
			}
		});
	});

	window.addEventListener('pagehide', () => {
		controllerSet.forEach((controller) => {
			if (!controller.applying) {
				restoreAppliedFilters(controller, controller.context, true);
			} else {
				clearPriceTimers(controller);
			}
		});
	});

	window.addEventListener('pageshow', () => {
		controllerSet.forEach((controller) => {
			controller.applying = false;
			restoreAppliedFilters(controller, controller.context, true);
			syncResponsiveButton(controller);
		});
	});
}

if ('complete' === document.readyState) {
	installDeferredFiltering();
} else {
	document.addEventListener('DOMContentLoaded', installDeferredFiltering, { once: true });
}
