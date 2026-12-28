/**
 * Dotkala WooCommerce behaviours: quick view, wishlist, compare, AJAX filters.
 */
(function () {
	'use strict';

	var D = window.Dotkala;

	if (!D) {
		return;
	}

	var strings = D.strings || {};
	var qs = D.qs;
	var qsa = D.qsa;
	var on = D.on;

	function productCount(count) {
		if (count === 1) {
			return strings.oneProduct || '1 product';
		}

		return (strings.products || '%s products').replace('%s', count);
	}

	/* ---------------------------------------------------------------
	 * Quick view
	 * --------------------------------------------------------------- */
	on(document, 'click', function (event) {
		var button = event.target.closest('button.dk-quick-view[data-product-id]');

		if (!button) {
			return;
		}

		event.preventDefault();

		var id = parseInt(button.getAttribute('data-product-id'), 10);

		if (!id) {
			return;
		}

		var requestController = new AbortController();
		D.openModal('<div class="dk-loader">' + (strings.loading || 'Loading…') + '</div>', {
			onClose: function () { requestController.abort(); }
		});

		fetch(D.restUrl('products/' + id + '/quick-view'), { credentials: 'same-origin', signal: requestController.signal })
			.then(function (response) {
				return response.json().then(function (payload) {
					return { ok: response.ok, payload: payload };
				});
			})
			.then(function (result) {
				if (requestController.signal.aborted) return;
				if (!result.ok) {
					throw new Error(result.payload.message || strings.error || 'Something went wrong.');
				}

				D.openModal(result.payload.html);

				var scope = qs('.dk-modal');

				if (window.jQuery) {
					var $ = window.jQuery;

					qsa('.variations_form', scope).forEach(function (form) {
						if ($.fn.wc_variation_form) {
							$(form).wc_variation_form();
						}
					});

					$(document.body).trigger('wc_fragments_refreshed');
				}

				D.enhanceQuantities(scope);
				initSwatches(scope);
			})
			.catch(function (error) {
				if (requestController.signal.aborted || error.name === 'AbortError') return;
				D.closeModal();
				D.notify(error.message || strings.error || 'Something went wrong.', 'error');
			});
	});

	/* ---------------------------------------------------------------
	 * Wishlist and compare toggles
	 * --------------------------------------------------------------- */
	on(document, 'click', function (event) {
		var wishlist = event.target.closest('.dk-wishlist');

		if (wishlist) {
			event.preventDefault();
			var wishlistId = parseInt(wishlist.getAttribute('data-product-id'), 10);
			var added = D.toggleList('wishlist', wishlistId);

			if (added !== false) {
				D.notify(added ? (strings.wishlistDone || 'Added to wishlist') : (strings.remove || 'Removed'));
			}
			return;
		}

		var compare = event.target.closest('.dk-compare');

		if (compare) {
			event.preventDefault();
			var compareId = parseInt(compare.getAttribute('data-product-id'), 10);
			var compareAdded = D.toggleList('compare', compareId);

			if (compareAdded !== false) {
				D.notify(compareAdded ? (strings.compareDone || 'Added to compare') : (strings.remove || 'Removed'));
			}
			return;
		}

		var removeCompare = event.target.closest('.dk-compare__remove');

		if (removeCompare) {
			event.preventDefault();
			var removeId = parseInt(removeCompare.getAttribute('data-product-id'), 10);
			D.toggleList('compare', removeId);
		}
	});

	/* ---------------------------------------------------------------
	 * Wishlist page
	 * --------------------------------------------------------------- */
	var wishlistRoot = qs('[data-dk-wishlist-page]');

	function renderWishlist() {
		if (!wishlistRoot) {
			return;
		}

		var ids = D.lists.wishlist.slice();

		if (!ids.length) {
			wishlistRoot.innerHTML =
				'<div class="dk-empty-state"><p>' + (strings.emptyWishlist || 'Your wishlist is empty.') + '</p>' +
				'<a class="button" href="' + (D.data.shop || '/') + '">' + (strings.addToCart || 'Browse products') + '</a></div>';
			return;
		}

		wishlistRoot.innerHTML = '<p class="dk-loader">' + (strings.loading || 'Loading…') + '</p>';

		fetch(D.restUrl('products') + '?ids=' + ids.join(','), { credentials: 'same-origin' })
			.then(function (response) {
				return response.json();
			})
			.then(function (payload) {
				if (payload.html) {
					wishlistRoot.innerHTML = payload.html;
				} else {
					wishlistRoot.innerHTML = '<div class="dk-empty-state"><p>' + (strings.emptyWishlist || 'Your wishlist is empty.') + '</p></div>';
				}

				D.applyView();
				D.syncListButtons('wishlist');
				D.enhanceQuantities(wishlistRoot);
			})
			.catch(function () {
				wishlistRoot.innerHTML = '<div class="dk-empty-state"><p>' + (strings.error || 'Something went wrong.') + '</p></div>';
			});
	}

	/* ---------------------------------------------------------------
	 * Compare page
	 * --------------------------------------------------------------- */
	var compareRoot = qs('[data-dk-compare-page]');

	function renderCompare() {
		if (!compareRoot) {
			return;
		}

		var ids = D.lists.compare.slice();

		if (!ids.length) {
			compareRoot.innerHTML = '<div class="dk-empty-state"><p>' + (strings.emptyCompare || 'Add products to compare them side by side.') + '</p></div>';
			return;
		}

		compareRoot.innerHTML = '<p class="dk-loader">' + (strings.loading || 'Loading…') + '</p>';

		fetch(D.restUrl('compare') + '?ids=' + ids.join(','), { credentials: 'same-origin' })
			.then(function (response) {
				return response.json();
			})
			.then(function (payload) {
				compareRoot.innerHTML = payload.html || '<div class="dk-empty-state"></div>';
			})
			.catch(function () {
				compareRoot.innerHTML = '<div class="dk-empty-state"><p>' + (strings.error || 'Something went wrong.') + '</p></div>';
			});
	}

	on(document, 'dk:list-changed', function (event) {
		var name = event.detail && event.detail.name;

		if (name === 'wishlist' && wishlistRoot) {
			renderWishlist();
		}

		if (name === 'compare' && compareRoot) {
			renderCompare();
		}
	});

	renderWishlist();
	renderCompare();

	/* ---------------------------------------------------------------
	 * Shop filters and pagination
	 * --------------------------------------------------------------- */
	var shop = qs('[data-dk-shop]');
	var results = qs('[data-dk-shop-results]');
	var filterForm = qs('[data-dk-filters]');
	var orderSelect = qs('[data-dk-orderby]');
	var archiveContext = D.settings.shopContext || {};
	var shopRequest = null;
	var state = {
		orderby: orderSelect ? orderSelect.value : 'menu_order'
	};

	function buildParams(page) {
		var params = new URLSearchParams();
		params.set('page', page || 1);
		params.set('orderby', state.orderby || 'menu_order');
		if (archiveContext.taxonomy && archiveContext.term) {
			params.set('context_taxonomy', archiveContext.taxonomy);
			params.set('context_term', archiveContext.term);
		}
		if (archiveContext.search) params.set('search', archiveContext.search);

		if (!filterForm) {
			return params;
		}

		var categories = [];
		var attributes = {};
		var formData = new FormData(filterForm);

		formData.forEach(function (value, key) {
			if (value === '' || value === null) {
				return;
			}

			if (key === 'dk_categories[]') {
				categories.push(value);
			} else if (key === 'min_price' || key === 'max_price') {
				params.set(key, value);
			} else if (key === 'on_sale' || key === 'in_stock') {
				params.set(key, '1');
			} else {
				var match = key.match(/^attrs\[([^\]]+)\](\[\])?$/);
				if (match) {
					attributes[match[1]] = attributes[match[1]] || [];
					attributes[match[1]].push(value);
				}
			}
		});

		if (categories.length) {
			params.set('dk_categories', categories.join(','));
		}

		Object.keys(attributes).forEach(function (taxonomy) {
			params.set('attrs[' + taxonomy + ']', attributes[taxonomy].join(','));
		});

		return params;
	}

	function restoreShopControls() {
		var params = new URL(window.location.href).searchParams;
		state.orderby = params.get('orderby') || 'menu_order';
		if (orderSelect) orderSelect.value = state.orderby;
		if (!filterForm) return;
		Array.from(filterForm.elements).forEach(function (control) {
			if (control.name === 'min_price' || control.name === 'max_price') control.value = params.get(control.name) || '';
			if (control.type !== 'checkbox') return;
			var key = control.name === 'dk_categories[]' ? 'dk_categories' : control.name.replace(/\[\]$/, '');
			var values = (params.get(key) || '').split(',');
			control.checked = values.indexOf(control.value) !== -1 || params.getAll(control.name).indexOf(control.value) !== -1;
		});
	}
	function updateShopUrl(params) {
		var url = new URL(window.location.href);
		Array.from(url.searchParams.keys()).forEach(function (key) {
			if (['dk_categories', 'dk_categories[]', 'min_price', 'max_price', 'on_sale', 'in_stock', 'orderby', 'paged'].indexOf(key) !== -1 || key.indexOf('attrs[') === 0) url.searchParams.delete(key);
		});
		params.forEach(function (value, key) {
			if (key === 'page') { if (Number(value) > 1) url.searchParams.set('paged', value); }
			else if (key !== 'search' && key !== 'context_taxonomy' && key !== 'context_term') url.searchParams.set(key, value);
		});
		if (url.href !== window.location.href) window.history.pushState({ dotkalaShop: true }, '', url);
	}
	function fetchShop(page, scroll, preserveHistory) {
		if (!results) {
			return;
		}

		results.classList.add('is-loading');
		if (shopRequest) shopRequest.abort();
		var request = new AbortController();
		shopRequest = request;
		var params = buildParams(page);

		fetch(D.restUrl('shop') + '?' + params.toString(), { credentials: 'same-origin', signal: request.signal })
			.then(function (response) {
				if (!response.ok) throw new Error('Shop request failed');
				return response.json();
			})
			.then(function (payload) {
				if (shopRequest !== request) return;
				results.innerHTML = (payload.html || '') + (payload.pagination || '');

				var counter = qs('[data-dk-found]');
				if (counter) {
					counter.textContent = productCount(payload.found || 0);
				}

				D.applyView();
				results.classList.remove('is-loading');
				if (!preserveHistory) updateShopUrl(params);

				if (scroll) {
					results.scrollIntoView({ behavior: 'smooth', block: 'start' });
				}
			})
			.catch(function (error) {
				if (error.name === 'AbortError' || shopRequest !== request) return;
				results.classList.remove('is-loading');
				D.notify(strings.error || 'Something went wrong.', 'error');
			});
	}

	if (shop && results) {
		on(filterForm, 'submit', function (event) {
			event.preventDefault();
			fetchShop(1, true);
			closeFilters();
		});

		on(filterForm, 'reset', function (event) {
			event.preventDefault();
			Array.from(filterForm.elements).forEach(function (control) {
				if (control.type === 'checkbox') control.checked = false;
				if (control.name === 'min_price' || control.name === 'max_price') control.value = '';
			});
			fetchShop(1, true);
		});
		on(window, 'popstate', function () {
			restoreShopControls();
			fetchShop(Number(new URL(window.location.href).searchParams.get('paged')) || 1, false, true);
		});

		on(orderSelect, 'change', function () {
			state.orderby = orderSelect.value;
			fetchShop(1);
		});

		on(document, 'click', function (event) {
			var link = event.target.closest('.dk-shop-pagination a');

			if (!link) {
				return;
			}

			event.preventDefault();

			var url;
			try {
				url = new URL(link.href, window.location.href);
			} catch (error) {
				return;
			}

			var page = parseInt(url.searchParams.get('paged') || '1', 10);
			fetchShop(page, true);
		});
	}

	/* ---------------------------------------------------------------
	 * Mobile filter drawer
	 * --------------------------------------------------------------- */
	var filtersPanel = qs('[data-dk-filters-panel]');
	var filtersToggle = qs('[data-dk-open-filters]');
	var filtersBackdrop = null;

	function openFilters() {
		if (!filtersPanel) {
			return;
		}

		filtersPanel.classList.add('is-open');
		document.body.classList.add('dk-no-scroll');

		if (!filtersBackdrop) {
			filtersBackdrop = document.createElement('div');
			filtersBackdrop.className = 'dk-filters-backdrop';
			on(filtersBackdrop, 'click', closeFilters);
			document.body.appendChild(filtersBackdrop);
		}

		window.requestAnimationFrame(function () {
			filtersBackdrop.classList.add('is-visible');
		});

		if (filtersToggle) {
			filtersToggle.setAttribute('aria-expanded', 'true');
		}
	}

	function closeFilters() {
		if (!filtersPanel) {
			return;
		}

		filtersPanel.classList.remove('is-open');

		if (filtersBackdrop) {
			filtersBackdrop.classList.remove('is-visible');
		}

		if (!qs('.dk-drawer.is-open')) {
			document.body.classList.remove('dk-no-scroll');
		}

		if (filtersToggle) {
			filtersToggle.setAttribute('aria-expanded', 'false');
		}
	}

	on(filtersToggle, 'click', function (event) {
		event.preventDefault();
		openFilters();
	});

	on(document, 'click', function (event) {
		if (event.target.closest('[data-dk-close-filters]')) {
			event.preventDefault();
			closeFilters();
		}
	});

	/* ---------------------------------------------------------------
	 * Variation swatches
	 * --------------------------------------------------------------- */
	function initSwatches(scope) {
		qsa('.dk-swatches', scope || document).forEach(function (wrap) {
			if (wrap.dataset.dkReady) {
				return;
			}

			wrap.dataset.dkReady = '1';

			var select = qs('select', wrap);
			var buttons = qsa('.dk-swatch', wrap);

			if (!select) {
				return;
			}

			function syncFromSelect() {
				buttons.forEach(function (button) {
					var active = button.getAttribute('data-value') === select.value;
					button.classList.toggle('is-active', active);
					button.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
			}

			buttons.forEach(function (button) {
				on(button, 'click', function (event) {
					event.preventDefault();
					var value = button.getAttribute('data-value');

					select.value = select.value === value ? '' : value;
					syncFromSelect();

					if (window.jQuery) {
						window.jQuery(select).trigger('change');
					} else {
						select.dispatchEvent(new Event('change', { bubbles: true }));
					}
				});
			});

			on(select, 'change', syncFromSelect);
			syncFromSelect();
		});
	}

	initSwatches();
	document.addEventListener('dk:content-updated', function () {
		initSwatches();
	});
	on(document, 'click', function () {
		initSwatches();
	});

	// The Cart block can update its lines without a full page request.
	function syncSavedCartActions() {
		var active = qs('.dk-saved-cart [data-dk-active-cart]');
		var data = window.wp && window.wp.data;
		var blocks = window.wc && window.wc.wcBlocksData;
		var cartKey = blocks && blocks.CART_STORE_KEY;
		if (!active || !qs('.wp-block-woocommerce-cart') || !data || !cartKey) {
			return;
		}
		var cart = data.select(cartKey);
		var section = active.closest('.dk-saved-cart');
		var hasSavedItems = !!qs('.dk-saved-cart__quantity', section);
		var rows = qsa('[data-dk-cart-key]', active);
		function update() {
			if (!cart.hasFinishedResolution('getCartData')) {
				return;
			}
			var items = cart.getCartData().items;
			var visible = false;
			rows.forEach(function (row) {
				var key = row.dataset.dkCartKey;
				row.hidden = !items.some(function (item) { return item.key === key; });
				qs('button', row).disabled = cart.hasPendingItemsOperations();
				visible = visible || !row.hidden;
			});
			active.hidden = !visible;
			section.hidden = !visible && !hasSavedItems;
		}
		data.subscribe(update, cartKey);
		update();
	}

	if (document.readyState === 'loading') {
		on(document, 'DOMContentLoaded', syncSavedCartActions);
	} else {
		syncSavedCartActions();
	}

	/* ---------------------------------------------------------------
	 * Sticky add to cart
	 * --------------------------------------------------------------- */
	var stickyBar = qs('[data-dk-sticky-atc]');
	var cartForm = qs('#dk-product-form form.cart');

	if (stickyBar && cartForm && 'IntersectionObserver' in window) {
		stickyBar.hidden = false;

		var observer = new IntersectionObserver(
			function (entries) {
				var entry = entries[0];
				var visible = !entry.isIntersecting && window.scrollY > 300;
				stickyBar.classList.toggle('is-visible', visible);
			},
			{ threshold: 0 }
		);

		observer.observe(cartForm);

		on(stickyBar, 'click', function (event) {
			if (event.target.closest('a[href^="#"]')) {
				event.preventDefault();
				cartForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
		});
	}
})();
