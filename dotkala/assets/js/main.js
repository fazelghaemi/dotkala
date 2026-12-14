/**
 * Dotkala front-end behaviours: header, drawers, search, newsletter, view mode.
 */
(function () {
	'use strict';

	var data = window.dotkalaData || {};
	var settings = data.settings || {};
	var strings = data.strings || {};
	var root = document.documentElement;

	function qs(selector, context) {
		return (context || document).querySelector(selector);
	}

	function qsa(selector, context) {
		return Array.prototype.slice.call((context || document).querySelectorAll(selector));
	}

	function on(el, event, handler, options) {
		if (el) {
			el.addEventListener(event, handler, options);
		}
	}

	function icon(name) {
		var paths = {
			minus: '<path d="M5 12h14"/>',
			plus: '<path d="M12 5v14M5 12h14"/>',
			close: '<path d="M6 6l12 12M18 6 6 18"/>'
		};

		return '<svg class="dk-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (paths[name] || '') + '</svg>';
	}

	/* ---------------------------------------------------------------
	 * Cookies and visitor lists
	 * --------------------------------------------------------------- */
	function getCookie(name) {
		var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)'));
		return match ? decodeURIComponent(match[1]) : '';
	}

	function setCookie(name, value, days) {
		var maxAge = (days || 365) * 24 * 60 * 60;
		document.cookie = name + '=' + encodeURIComponent(value) + ';path=/;max-age=' + maxAge + ';SameSite=Lax';
	}

	function seedList(name) {
		var cookie = getCookie('dotkala_' + name).split(',').map(Number).filter(Boolean);
		var server = (data[name] || []).map(Number).filter(Boolean);
		var merged = [];
		server.concat(cookie).forEach(function (id) {
			if (merged.indexOf(id) === -1) {
				merged.push(id);
			}
		});
		return merged;
	}

	var lists = {
		wishlist: seedList('wishlist'),
		compare: seedList('compare')
	};

	function saveList(name) {
		setCookie('dotkala_' + name, lists[name].join(','));
		updateCounters();
		syncListButtons(name);

		document.dispatchEvent(new CustomEvent('dk:list-changed', { detail: { name: name } }));

		if (name === 'wishlist' && data.isLoggedIn) {
			fetch(restUrl('wishlist'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': data.nonce
				},
				body: JSON.stringify({ ids: lists[name] })
			}).catch(function () {});
		}
	}

	function updateCounters() {
		['wishlist', 'compare'].forEach(function (name) {
			qsa('.dk-' + name + '-count').forEach(function (el) {
				el.textContent = lists[name].length;
				el.setAttribute('data-count', lists[name].length);
			});
		});
	}

	function syncListButtons(name) {
		qsa('.dk-' + name).forEach(function (button) {
			var id = parseInt(button.getAttribute('data-product-id'), 10);
			var active = lists[name].indexOf(id) !== -1;
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});
	}

	function toggleList(name, id) {
		var index = lists[name].indexOf(id);
		var limit = name === 'compare' ? 4 : 100;

		if (index === -1) {
			if (lists[name].length >= limit && name === 'compare') {
				notify(strings.compareLimit || 'Limit reached', 'error');
				return false;
			}
			lists[name].push(id);
		} else {
			lists[name].splice(index, 1);
		}

		saveList(name);
		return index === -1;
	}

	function restUrl(path) {
		return (data.rest || '/wp-json/dotkala/v1/').replace(/\/$/, '') + '/' + path.replace(/^\//, '');
	}

	/* ---------------------------------------------------------------
	 * Notifications
	 * --------------------------------------------------------------- */
	function notify(message, type) {
		var container = qs('.dk-toasts');

		if (!container) {
			container = document.createElement('div');
			container.className = 'dk-toasts';
			container.setAttribute('role', 'status');
			container.setAttribute('aria-live', 'polite');
			document.body.appendChild(container);
		}

		var toast = document.createElement('div');
		toast.className = 'dk-toast' + (type === 'error' ? ' dk-toast--error' : '');
		toast.textContent = message;
		container.appendChild(toast);

		window.setTimeout(function () {
			toast.classList.add('is-leaving');
			window.setTimeout(function () {
				toast.remove();
			}, 300);
		}, 2600);
	}

	/* ---------------------------------------------------------------
	 * Drawers
	 * --------------------------------------------------------------- */
	var lastFocus = null;

	function openDrawer(drawer) {
		if (!drawer) {
			return;
		}

		lastFocus = document.activeElement;
		drawer.classList.add('is-open');
		drawer.setAttribute('aria-hidden', 'false');
		document.body.classList.add('dk-no-scroll');

		var panel = qs('.dk-drawer__panel', drawer);
		if (panel) {
			panel.focus();
		}

		qsa('[data-dk-cart-toggle]').forEach(function (button) {
			if (drawer.id === 'dk-cart-drawer') {
				button.setAttribute('aria-expanded', 'true');
			}
		});
	}

	function closeDrawer(drawer) {
		if (!drawer) {
			return;
		}

		drawer.classList.remove('is-open');
		drawer.setAttribute('aria-hidden', 'true');

		if (!qs('.dk-drawer.is-open')) {
			document.body.classList.remove('dk-no-scroll');
		}

		qsa('[data-dk-cart-toggle]').forEach(function (button) {
			button.setAttribute('aria-expanded', 'false');
		});

		if (lastFocus && typeof lastFocus.focus === 'function') {
			lastFocus.focus();
		}
	}

	on(document, 'click', function (event) {
		var openCart = event.target.closest('[data-dk-cart-toggle]');
		if (openCart) {
			event.preventDefault();
			openDrawer(qs('#dk-cart-drawer'));
			return;
		}

		var closeCart = event.target.closest('[data-dk-close-cart]');
		if (closeCart) {
			event.preventDefault();
			closeDrawer(qs('#dk-cart-drawer'));
			return;
		}

		var mobileToggle = event.target.closest('[data-dk-mobile-toggle]');
		if (mobileToggle) {
			event.preventDefault();
			openDrawer(qs('#dk-mobile-drawer'));
			mobileToggle.setAttribute('aria-expanded', 'true');
			return;
		}

		var closeMobile = event.target.closest('[data-dk-close-mobile]');
		if (closeMobile) {
			event.preventDefault();
			closeDrawer(qs('#dk-mobile-drawer'));
			qsa('[data-dk-mobile-toggle]').forEach(function (button) {
				button.setAttribute('aria-expanded', 'false');
			});
		}
	});

	/* ---------------------------------------------------------------
	 * Search overlay and live results
	 * --------------------------------------------------------------- */
	var searchOverlay = qs('#dk-search-overlay');
	var searchInput = qs('[data-dk-live-search]');
	var searchResults = qs('[data-dk-search-results]');
	var searchTimer = null;
	var searchController = null;

	function openSearch() {
		if (!searchOverlay) {
			return;
		}

		searchOverlay.classList.add('is-open');
		searchOverlay.setAttribute('aria-hidden', 'false');
		qsa('[data-dk-search-toggle]').forEach(function (button) {
			button.setAttribute('aria-expanded', 'true');
		});

		window.setTimeout(function () {
			if (searchInput) {
				searchInput.focus();
			}
		}, 60);
	}

	function closeSearch() {
		if (!searchOverlay) {
			return;
		}

		searchOverlay.classList.remove('is-open');
		searchOverlay.setAttribute('aria-hidden', 'true');
		qsa('[data-dk-search-toggle]').forEach(function (button) {
			button.setAttribute('aria-expanded', 'false');
		});
	}

	on(document, 'click', function (event) {
		if (event.target.closest('[data-dk-search-toggle]')) {
			event.preventDefault();
			openSearch();
		}

		if (event.target.closest('[data-dk-close-search]')) {
			event.preventDefault();
			closeSearch();
		}
	});

	if (searchInput && searchResults) {
		searchInput.addEventListener('input', function () {
			var term = searchInput.value.trim();
			window.clearTimeout(searchTimer);

			if (term.length < 2) {
				searchResults.innerHTML = '';
				return;
			}

			searchTimer = window.setTimeout(function () {
				if (searchController) {
					searchController.abort();
				}

				searchController = new AbortController();
				searchResults.innerHTML = '<p class="dk-loader">' + (strings.loading || 'Loading…') + '</p>';

				fetch(restUrl('search') + '?q=' + encodeURIComponent(term), {
					credentials: 'same-origin',
					signal: searchController.signal
				})
					.then(function (response) {
						return response.json();
					})
					.then(function (payload) {
						searchResults.innerHTML = payload.html || ('<p class="dk-search-results__empty">' + (strings.noResults || 'No matches found.') + '</p>');
					})
					.catch(function (error) {
						if (error.name !== 'AbortError') {
							searchResults.innerHTML = '';
						}
					});
			}, 260);
		});
	}

	/* ---------------------------------------------------------------
	 * Modal (used by quick view)
	 * --------------------------------------------------------------- */
	var modal = null;

	function ensureModal() {
		if (modal) {
			return modal;
		}

		modal = document.createElement('div');
		modal.className = 'dk-modal';
		modal.setAttribute('aria-hidden', 'true');
		modal.innerHTML =
			'<div class="dk-modal__backdrop" data-dk-close-modal></div>' +
			'<div class="dk-modal__dialog" role="dialog" aria-modal="true" aria-label="Product details" tabindex="-1">' +
			'<button type="button" class="dk-modal__close" data-dk-close-modal aria-label="' + (strings.close || 'Close') + '">' + icon('close') + '</button>' +
			'<div class="dk-modal__content"></div>' +
			'</div>';

		document.body.appendChild(modal);

		on(modal, 'click', function (event) {
			if (event.target.closest('[data-dk-close-modal]')) {
				closeModal();
			}
		});

		return modal;
	}

	var modalFocus = null;

	function openModal(html, options) {
		var element = ensureModal();
		var dialog = qs('.dk-modal__dialog', element);
		qs('.dk-modal__content', element).innerHTML = html;

		modalFocus = document.activeElement;
		element.classList.add('is-open');
		element.setAttribute('aria-hidden', 'false');
		document.body.classList.add('dk-no-scroll');
		dialog.focus();

		element.dkOnClose = options && options.onClose ? options.onClose : null;
	}

	function closeModal() {
		if (!modal) {
			return;
		}

		modal.classList.remove('is-open');
		modal.setAttribute('aria-hidden', 'true');
		document.body.classList.remove('dk-no-scroll');

		if (typeof modal.dkOnClose === 'function') {
			modal.dkOnClose();
			modal.dkOnClose = null;
		}

		if (modalFocus && typeof modalFocus.focus === 'function') {
			modalFocus.focus();
		}
	}

	on(document, 'keydown', function (event) {
		if (event.key === 'Escape') {
			closeSearch();
			closeModal();
			qsa('.dk-drawer.is-open').forEach(closeDrawer);
			qsa('.dk-shop-sidebar.is-open').forEach(function (panel) {
				panel.classList.remove('is-open');
				document.body.classList.remove('dk-no-scroll');
			});
		}

		if (event.key === 'Tab' && modal && modal.classList.contains('is-open')) {
			var focusables = qsa('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])', modal)
				.filter(function (el) {
					return el.offsetParent !== null;
				});

			if (!focusables.length) {
				return;
			}

			var first = focusables[0];
			var last = focusables[focusables.length - 1];

			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});

	/* ---------------------------------------------------------------
	 * Submenu toggles (keyboard and mobile)
	 * --------------------------------------------------------------- */
	qsa('.dk-submenu-toggle').forEach(function (button) {
		on(button, 'click', function (event) {
			event.preventDefault();
			event.stopPropagation();

			var item = button.closest('li');
			if (!item) {
				return;
			}

			var isOpen = item.classList.toggle('is-open');
			button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

			qsa(':scope > li.is-open', item.parentElement).forEach(function (sibling) {
				if (sibling !== item) {
					sibling.classList.remove('is-open');
					var siblingToggle = qs(':scope > .dk-submenu-toggle', sibling);
					if (siblingToggle) {
						siblingToggle.setAttribute('aria-expanded', 'false');
					}
				}
			});
		});
	});

	on(document, 'click', function (event) {
		if (!event.target.closest('.dk-menu')) {
			qsa('.dk-menu li.is-open').forEach(function (item) {
				item.classList.remove('is-open');
			});
		}
	});

	/* ---------------------------------------------------------------
	 * Sticky header, back to top
	 * --------------------------------------------------------------- */
	var header = qs('.dk-header');
	var toTop = qs('[data-dk-to-top]');

	function onScroll() {
		if (header) {
			header.classList.toggle('is-stuck', window.scrollY > 8);
		}

		if (toTop) {
			toTop.classList.toggle('is-visible', window.scrollY > 500);
		}
	}

	on(window, 'scroll', onScroll, { passive: true });
	onScroll();

	on(toTop, 'click', function () {
		window.scrollTo({ top: 0, behavior: 'smooth' });
	});

	/* ---------------------------------------------------------------
	 * Quantity steppers
	 * --------------------------------------------------------------- */
	function enhanceQuantities(scope) {
		qsa('form.cart .quantity input.qty', scope || document).forEach(function (input) {
			if (input.dataset.dkQty) {
				return;
			}

			input.dataset.dkQty = '1';
			var wrapper = input.closest('.quantity');

			if (!wrapper) {
				return;
			}

			var minus = document.createElement('button');
			minus.type = 'button';
			minus.className = 'dk-qty-btn dk-qty-btn--minus';
			minus.setAttribute('aria-label', 'Decrease quantity');
			minus.innerHTML = icon('minus');

			var plus = document.createElement('button');
			plus.type = 'button';
			plus.className = 'dk-qty-btn dk-qty-btn--plus';
			plus.setAttribute('aria-label', 'Increase quantity');
			plus.innerHTML = icon('plus');

			wrapper.insertBefore(minus, input);
			wrapper.appendChild(plus);

			function step(delta) {
				var value = parseFloat(input.value) || 0;
				var min = parseFloat(input.getAttribute('min')) || 1;
				var max = parseFloat(input.getAttribute('max')) || 0;
				var next = Math.max(min, value + delta);

				if (max && next > max) {
					next = max;
				}

				input.value = next;
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}

			on(minus, 'click', function () {
				step(-1);
			});

			on(plus, 'click', function () {
				step(1);
			});
		});
	}

	enhanceQuantities();
	document.addEventListener('dk:content-updated', function (event) {
		enhanceQuantities(event.detail && event.detail.scope ? event.detail.scope : document);
	});

	/* ---------------------------------------------------------------
	 * Newsletter
	 * --------------------------------------------------------------- */
	qsa('[data-dk-newsletter]').forEach(function (form) {
		on(form, 'submit', function (event) {
			event.preventDefault();

			var input = qs('input[type="email"]', form);
			var status = qs('[data-dk-newsletter-status]', form);
			var button = qs('button[type="submit"]', form);

			if (!input || !input.value) {
				return;
			}

			if (button) {
				button.classList.add('is-loading');
			}

			fetch(restUrl('newsletter'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': data.nonce
				},
				body: JSON.stringify({ email: input.value })
			})
				.then(function (response) {
					return response.json().then(function (payload) {
						return { ok: response.ok, payload: payload };
					});
				})
				.then(function (result) {
					if (status) {
						status.textContent = result.ok
							? (result.payload.message || strings.subscribed || 'Subscribed.')
							: (result.payload.message || strings.error || 'Something went wrong.');
						status.classList.toggle('is-error', !result.ok);
					}

					if (result.ok) {
						form.reset();
					}
				})
				.catch(function () {
					if (status) {
						status.textContent = strings.error || 'Something went wrong.';
						status.classList.add('is-error');
					}
				})
				.finally(function () {
					if (button) {
						button.classList.remove('is-loading');
					}
				});
		});
	});

	/* ---------------------------------------------------------------
	 * List view toggle
	 * --------------------------------------------------------------- */
	function applyView() {
		var view = window.localStorage.getItem('dotkala-view') || 'grid';

		qsa('.dk-products').forEach(function (list) {
			list.classList.toggle('is-list', view === 'list');
		});

		qsa('[data-dk-view]').forEach(function (button) {
			var active = button.getAttribute('data-dk-view') === view;
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});
	}

	on(document, 'click', function (event) {
		var button = event.target.closest('[data-dk-view]');
		if (!button) {
			return;
		}

		window.localStorage.setItem('dotkala-view', button.getAttribute('data-dk-view'));
		applyView();
	});

	/* ---------------------------------------------------------------
	 * Theme toggle
	 * --------------------------------------------------------------- */
	function applyTheme(theme) {
		if (theme === 'dark') {
			root.setAttribute('data-theme', 'dark');
		} else {
			root.removeAttribute('data-theme');
		}

		qsa('[data-dk-theme-toggle]').forEach(function (button) {
			button.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
		});
	}

	on(document, 'click', function (event) {
		var button = event.target.closest('[data-dk-theme-toggle]');
		if (!button) {
			return;
		}

		var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
		applyTheme(next);
		setCookie('dotkala_theme', next);
	});

	applyTheme(root.getAttribute('data-theme'));

	/* ---------------------------------------------------------------
	 * Public helpers
	 * --------------------------------------------------------------- */
	window.Dotkala = {
		data: data,
		settings: settings,
		strings: strings,
		lists: lists,
		qs: qs,
		qsa: qsa,
		on: on,
		icon: icon,
		restUrl: restUrl,
		notify: notify,
		toggleList: toggleList,
		saveList: saveList,
		syncListButtons: syncListButtons,
		updateCounters: updateCounters,
		openDrawer: openDrawer,
		closeDrawer: closeDrawer,
		openModal: openModal,
		closeModal: closeModal,
		applyView: applyView,
		enhanceQuantities: enhanceQuantities
	};

	updateCounters();
	syncListButtons('wishlist');
	syncListButtons('compare');
	applyView();

	/* Open the cart drawer after an AJAX add to cart (WooCommerce event). */
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart', function () {
			closeModal();
			openDrawer(qs('#dk-cart-drawer'));
		});
	}
})();
