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
		return data.icons && data.icons[name] ? data.icons[name] : '';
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
		var server = (data[name] || []).map(Number).filter(Boolean);

		// Signed-in lists live in user meta; a stale device cookie must not
		// resurrect items the shopper already removed.
		if (data.isLoggedIn || server.length) {
			return server;
		}

		return getCookie('dotkala_' + name).split(',').map(Number).filter(Boolean);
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
	function notify(message, type, action, options) {
		options = options || {};
		var container = qs('.dk-toasts');

		if (!container) {
			container = document.createElement('div');
			container.className = 'dk-toasts';
			container.setAttribute('role', 'status');
			container.setAttribute('aria-live', 'polite');
			document.body.appendChild(container);
		}

		var wooOptions = options.woo ? (settings.wooNotice || {}) : null;
		var mobile = window.matchMedia && window.matchMedia('(max-width: 782px)').matches;
		var position = wooOptions ? (mobile ? wooOptions.mobilePosition : wooOptions.desktopPosition) : 'bottom-center';
		var validPositions = ['bottom-right', 'bottom-left', 'bottom-center', 'top-right', 'top-left', 'top-center', 'center'];
		if (validPositions.indexOf(position) === -1) {
			position = 'bottom-center';
		}
		container.className = 'dk-toasts dk-toasts--' + position;

		var toast = document.createElement('div');
		var entrance = wooOptions ? wooOptions.transitionIn : '';
		var validEntrances = ['slide', 'fade', 'fade-top', 'fade-bottom', 'fade-right', 'fade-left', 'bounce-top', 'bounce-bottom', 'flip'];
		if (validEntrances.indexOf(entrance) === -1) {
			entrance = 'slide';
		}
		toast.className = 'dk-toast' + (type === 'error' ? ' dk-toast--error' : '') + (wooOptions ? ' dk-toast--woo dk-toast--in-' + entrance : '');
		if (wooOptions && wooOptions.drag) {
			toast.classList.add('dk-toast--draggable');
		}
		if (wooOptions && wooOptions.closeOnClick) {
			toast.classList.add('dk-toast--clickable');
		}
		toast.textContent = message;
		if (action && action.href && action.label) {
			var link = document.createElement('a');
			link.className = 'dk-toast__action';
			link.href = action.href;
			link.textContent = action.label;
			toast.appendChild(link);
		}
		var configuredTimeout = wooOptions ? Number(mobile ? wooOptions.mobileTimeout : wooOptions.desktopTimeout) : 0;
		var timeout = wooOptions ? (isFinite(configuredTimeout) ? Math.max(0, configuredTimeout) * 1000 : 4000) : 2600;
		var progress = null;
		if (wooOptions && wooOptions.progressBar && timeout > 0) {
			progress = document.createElement('span');
			progress.className = 'dk-toast__progress';
			progress.setAttribute('aria-hidden', 'true');
			toast.appendChild(progress);
		}
		if (wooOptions && wooOptions.closeButton) {
			var closeButton = document.createElement('button');
			closeButton.className = 'dk-toast__close';
			closeButton.type = 'button';
			closeButton.setAttribute('aria-label', strings.close || 'Close');
			closeButton.textContent = '\u00d7';
			toast.appendChild(closeButton);
		}
		container.appendChild(toast);

		var timer = null;
		var remaining = timeout;
		var startedAt = 0;
		function dismiss() {
			if (toast.classList.contains('is-leaving')) {
				return;
			}
			window.clearTimeout(timer);
			var exit = wooOptions ? wooOptions.transitionOut : '';
			var validExits = ['fade', 'fade-top', 'fade-bottom', 'fade-right', 'fade-left', 'flip'];
			if (validExits.indexOf(exit) === -1) {
				exit = 'fade';
			}
			toast.classList.add('is-leaving');
			if (wooOptions) {
				toast.classList.add('dk-toast--out-' + exit);
			}
			window.setTimeout(function () {
				toast.remove();
			}, 300);
		}
		toast.dkDismiss = dismiss;
		function startTimer() {
			if (remaining <= 0 || timer !== null) {
				return;
			}
			startedAt = Date.now();
			if (progress) {
				progress.style.transitionDuration = remaining + 'ms';
				window.requestAnimationFrame(function () {
					progress.style.transform = 'scaleX(0)';
				});
			}
			timer = window.setTimeout(dismiss, remaining);
		}
		function pauseTimer() {
			if (timer === null) {
				return;
			}
			window.clearTimeout(timer);
			timer = null;
			remaining = Math.max(0, remaining - (Date.now() - startedAt));
			if (progress) {
				progress.style.transitionDuration = '0ms';
				progress.style.transform = 'scaleX(' + (remaining / timeout) + ')';
			}
		}
		if (timeout > 0) {
			startTimer();
		}
		if (wooOptions && wooOptions.pauseOnHover) {
			on(toast, 'mouseenter', pauseTimer);
			on(toast, 'mouseleave', startTimer);
			on(toast, 'focusin', pauseTimer);
			on(toast, 'focusout', function (event) {
				if (!toast.contains(event.relatedTarget)) {
					startTimer();
				}
			});
		}
		if (wooOptions && wooOptions.closeButton) {
			on(toast.querySelector('.dk-toast__close'), 'click', dismiss);
		}
		if (wooOptions && wooOptions.closeOnClick) {
			on(toast, 'click', function (event) {
				if (!event.target.closest('a, button')) {
					dismiss();
				}
			});
		}
		if (wooOptions && wooOptions.drag) {
			var dragStart = null;
			on(toast, 'pointerdown', function (event) {
				dragStart = event.clientX;
			});
			on(toast, 'pointerup', function (event) {
				if (dragStart !== null && Math.abs(event.clientX - dragStart) > 60) {
					dismiss();
				}
				dragStart = null;
			});
			on(toast, 'pointercancel', function () {
				dragStart = null;
			});
		}
		if (wooOptions && wooOptions.closeOnEscape && !document.documentElement.hasAttribute('data-dk-notice-escape')) {
			document.documentElement.setAttribute('data-dk-notice-escape', 'true');
			on(document, 'keydown', function (event) {
				if (event.key === 'Escape') {
					var latestNotice = qs('.dk-toast--woo:not(.is-leaving)', container);
					if (latestNotice && typeof latestNotice.dkDismiss === 'function') {
						latestNotice.dkDismiss();
					}
				}
			});
		}
	}

	function replaceWooNotices(scope) {
		if (!settings.wooNoticesToast || !scope || !scope.querySelectorAll) {
			return;
		}
		qsa('.woocommerce-message, .woocommerce-error, .woocommerce-info', scope).forEach(function (notice) {
			if (notice.getAttribute('data-dk-toasted') === 'true') {
				return;
			}
			notice.setAttribute('data-dk-toasted', 'true');
			var type = notice.classList.contains('woocommerce-error') ? 'error' : 'success';
			var action = qs('a[href]', notice);
			var actionData = null;
			if (action) {
				var actionUrl;
				try {
					actionUrl = new URL(action.href, window.location.href);
				} catch (error) {
					actionUrl = null;
				}
				if (actionUrl && actionUrl.origin === window.location.origin) {
					actionData = { href: actionUrl.href, label: action.textContent.trim() };
				}
			}
			notify(notice.textContent.trim(), type, actionData, { woo: true });
			notice.remove();
		});
	}

	if (settings.wooNoticesToast) {
		replaceWooNotices(document);
		var noticeObserver = new MutationObserver(function (mutations) {
			mutations.forEach(function (mutation) {
				Array.prototype.forEach.call(mutation.addedNodes, function (node) {
					if (node.nodeType === 1) {
						if (node.matches('.woocommerce-message, .woocommerce-error, .woocommerce-info')) {
							replaceWooNotices(node.parentNode || document);
						} else {
							replaceWooNotices(node);
						}
					}
				});
			});
		});
		noticeObserver.observe(document.body, { childList: true, subtree: true });
	}

	var announcementBar = qs('[data-dk-topbar]');
	if (announcementBar) {
		function showAnnouncementBar() {
			announcementBar.classList.remove('is-pending');
			announcementBar.classList.add('is-visible');
			announcementBar.setAttribute('aria-hidden', 'false');
			updateAnnouncementMarquee();
		}
		function updateAnnouncementMarquee() {
			qsa('[data-dk-marquee]', announcementBar).forEach(function (message) {
				message.classList.toggle('is-overflowing', message.scrollWidth > message.clientWidth + 4);
			});
		}
		qsa('[data-dk-topbar-slider]', announcementBar).forEach(function (slider) {
			var slides = qsa('.dk-topbar__slide, .dk-topbar__text-slide', slider);
			if (slides.length < 2) {
				return;
			}
			if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				return;
			}
			var delay = Math.max(800, parseInt(slider.getAttribute('data-slide-delay'), 10) || 3000);
			var current = 0;
			var isText = slider.classList.contains('dk-topbar__text-slider');
			var track = qs(isText ? '.dk-topbar__text-slides' : '.dk-topbar__slides', slider);
			var paused = false;
			if (!track) {
				return;
			}
			window.setInterval(function () {
				if (paused) {
					return;
				}
				current = (current + 1) % slides.length;
				slides.forEach(function (slide, index) {
					var active = index === current;
					slide.setAttribute('aria-hidden', active ? 'false' : 'true');
					qsa('a[href]', slide).forEach(function (link) {
						if (active) {
							link.removeAttribute('tabindex');
						} else {
							link.setAttribute('tabindex', '-1');
						}
					});
				});
				if (isText) {
					track.style.transform = 'translateY(-' + (current * slides[0].getBoundingClientRect().height) + 'px)';
				} else if (slider.classList.contains('dk-topbar__slider--fade')) {
					slides.forEach(function (slide, index) {
						slide.classList.toggle('is-active', index === current);
					});
				} else {
					track.style.transform = 'translateX(-' + (current * 100) + '%)';
				}
			}, delay);
			on(slider, 'mouseenter', function () { paused = true; });
			on(slider, 'mouseleave', function () { paused = false; });
			on(slider, 'focusin', function () { paused = true; });
			on(slider, 'focusout', function (event) {
				if (!slider.contains(event.relatedTarget)) {
					paused = false;
				}
			});
		});
		var announcementDelay = parseInt(announcementBar.getAttribute('data-display-delay'), 10) || 0;
		if (announcementDelay > 0) {
			window.setTimeout(showAnnouncementBar, announcementDelay);
		} else {
			showAnnouncementBar();
		}
		on(window, 'resize', updateAnnouncementMarquee);
		on(announcementBar.querySelector('[data-dk-topbar-close]'), 'click', function () {
			if (announcementBar.getAttribute('data-remember-close') === '1') {
				var rememberHours = Math.max(1, Math.min(720, parseInt(announcementBar.getAttribute('data-close-hours'), 10) || 24));
				document.cookie = 'dotkala_topbar_closed=1; path=/; max-age=' + (rememberHours * 60 * 60) + '; SameSite=Lax';
			}
			announcementBar.setAttribute('aria-hidden', 'true');
			announcementBar.classList.add('is-dismissed');
			if (document.body.classList.contains('dk-topbar-sticky')) {
				document.body.classList.add('dk-topbar-dismissed');
			}
			window.setTimeout(function () {
				announcementBar.remove();
			}, 300);
		});
	}

	var pagePreloader = qs('[data-dk-preloader]');
	if (pagePreloader) {
		var hidePreloader = function () {
			pagePreloader.classList.add('is-hidden');
			window.setTimeout(function () {
				pagePreloader.remove();
			}, 250);
		};
		if (document.readyState === 'complete') {
			hidePreloader();
		} else {
			on(window, 'load', hidePreloader, { once: true });
			window.setTimeout(hidePreloader, 5000);
		}
	}

	/* ---------------------------------------------------------------
	 * Drawers
	 * --------------------------------------------------------------- */
	var dialogStack = [];

	function beginDialog(element) {
		if (!dialogStack.some(function (frame) { return frame.element === element; })) {
			dialogStack.push({ element: element, returnFocus: document.activeElement });
		}
		document.body.classList.add('dk-no-scroll');
	}

	function endDialog(element) {
		var index = dialogStack.findIndex(function (frame) { return frame.element === element; });
		if (index < 0) return;
		var wasTop = index === dialogStack.length - 1;
		var frame = dialogStack.splice(index, 1)[0];
		if (!dialogStack.length && !qs('.dk-shop-sidebar.is-open')) document.body.classList.remove('dk-no-scroll');
		if (wasTop && frame.returnFocus && frame.returnFocus.isConnected) frame.returnFocus.focus();
	}

	function openDrawer(drawer) {
		if (!drawer) {
			return;
		}

		beginDialog(drawer);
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
		if (!drawer || !drawer.classList.contains('is-open')) {
			return;
		}

		drawer.classList.remove('is-open');
		drawer.setAttribute('aria-hidden', 'true');

		qsa(drawer.id === 'dk-cart-drawer' ? '[data-dk-cart-toggle]' : '[data-dk-mobile-toggle]').forEach(function (button) {
			button.setAttribute('aria-expanded', 'false');
		});
		endDialog(drawer);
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

		beginDialog(searchOverlay);
		searchOverlay.classList.add('is-open');
		searchOverlay.setAttribute('aria-hidden', 'false');
		qsa('[data-dk-search-toggle]').forEach(function (button) {
			button.setAttribute('aria-expanded', 'true');
		});

		window.setTimeout(function () {
			if (searchInput && searchOverlay.classList.contains('is-open')) {
				searchInput.focus();
			}
		}, 60);
	}

	function closeSearch() {
		if (!searchOverlay || !searchOverlay.classList.contains('is-open')) {
			return;
		}

		searchOverlay.classList.remove('is-open');
		searchOverlay.setAttribute('aria-hidden', 'true');
		qsa('[data-dk-search-toggle]').forEach(function (button) {
			button.setAttribute('aria-expanded', 'false');
		});
		endDialog(searchOverlay);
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
			if (searchController) searchController.abort();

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
						if (searchInput.value.trim() !== term) return;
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
			'<div class="dk-modal__dialog" role="dialog" aria-modal="true" aria-label="' + (strings.productDetails || 'Product details') + '" tabindex="-1">' +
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

	function openModal(html, options) {
		var element = ensureModal();
		var dialog = qs('.dk-modal__dialog', element);
		qs('.dk-modal__content', element).innerHTML = html;

		beginDialog(element);
		element.classList.add('is-open');
		element.setAttribute('aria-hidden', 'false');
		document.body.classList.add('dk-no-scroll');
		dialog.focus();

		element.dkOnClose = options && options.onClose ? options.onClose : null;
	}

	function closeModal() {
		if (!modal || !modal.classList.contains('is-open')) {
			return;
		}

		modal.classList.remove('is-open');
		modal.setAttribute('aria-hidden', 'true');

		if (typeof modal.dkOnClose === 'function') {
			modal.dkOnClose();
			modal.dkOnClose = null;
		}

		endDialog(modal);
	}

	on(document, 'keydown', function (event) {
		var top = dialogStack.length ? dialogStack[dialogStack.length - 1].element : null;
		if (event.key === 'Escape') {
			if (top) {
				event.preventDefault();
				if (top === searchOverlay) closeSearch();
				else if (top === modal) closeModal();
				else closeDrawer(top);
				return;
			}
			qsa('.dk-shop-sidebar.is-open').forEach(function (panel) {
				panel.classList.remove('is-open');
				document.body.classList.remove('dk-no-scroll');
			});
		}

		if (event.key === 'Tab' && top) {
			var panel = qs('[role="dialog"]', top);
			var focusables = qsa('a[href], button, input, select, textarea, [tabindex]', panel)
				.filter(function (el) {
					return el.tabIndex >= 0 && !el.matches(':disabled') && !el.closest('[inert]') && el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden';
				});

			if (!focusables.length) {
				event.preventDefault();
				panel.focus();
				return;
			}

			var first = focusables[0];
			var last = focusables[focusables.length - 1];

			var atPanel = document.activeElement === panel || !panel.contains(document.activeElement);
			if (event.shiftKey && (document.activeElement === first || atPanel)) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && (document.activeElement === last || atPanel)) {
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
			minus.setAttribute('aria-label', strings.decreaseQty || 'Decrease quantity');
			minus.innerHTML = icon('minus');

			var plus = document.createElement('button');
			plus.type = 'button';
			plus.className = 'dk-qty-btn dk-qty-btn--plus';
			plus.setAttribute('aria-label', strings.increaseQty || 'Increase quantity');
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
