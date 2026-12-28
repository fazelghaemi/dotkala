(function () {
	'use strict';

	var config = window.dotkalaAdmin || {};
	var root = document.querySelector('.dk-admin');
	if (!root) {
		return;
	}

	var main = root.querySelector('.dk-admin-main');
	var search = root.querySelector('#dk-admin-search');
	var routeMap = config.routes || {};
	var canonicalRoutes = config.canonicalRoutes || [];
	var loadedAssets = {};
	var executedInline = {};
	var formDirty = false;
	var currentRoute = window.location.href;

	Array.prototype.forEach.call(document.querySelectorAll('script'), function (script) {
		if (!script.src && script.textContent.trim()) {
			executedInline[script.id || script.textContent] = true;
		}
	});

	function addNotice(message, type) {
		var notice = document.createElement('div');
		notice.className = 'notice notice-' + (type || 'error') + ' inline dk-admin-ajax-notice';
		var text = document.createElement('p');
		text.textContent = message;
		notice.appendChild(text);
		main.insertBefore(notice, main.firstChild);
	}

	function moduleRouteForPage(page) {
		for (var i = 0; i < canonicalRoutes.length; i++) {
			if (routeMap[canonicalRoutes[i]] === page) {
				return canonicalRoutes[i];
			}
		}
		var routes = Object.keys(routeMap);
		for (var i = 0; i < routes.length; i++) {
			if (routes[i].indexOf('dotkala-') === 0 && routeMap[routes[i]] === page) {
				return routes[i];
			}
		}
		if (Object.prototype.hasOwnProperty.call(routeMap, page)) {
			return page;
		}
		for (var i = 0; i < routes.length; i++) {
			if (routeMap[routes[i]] === page) {
				return routes[i];
			}
		}
		return '';
	}

	function centralUrl(href) {
		var url = new URL(href, window.location.href);
		if (url.origin !== window.location.origin) {
			return null;
		}
		var page = url.searchParams.get('page');
		if (page === 'dotkala-settings') {
			var currentModule = url.searchParams.get('module');
			if (currentModule && routeMap[currentModule]) {
				var canonicalRoute = moduleRouteForPage(routeMap[currentModule]);
				if (canonicalRoute) {
					url.searchParams.set('module', canonicalRoute);
				}
			}
			return url;
		}
		var route = page && moduleRouteForPage(page);
		if (!route) {
			return null;
		}
		url.searchParams.set('page', 'dotkala-settings');
		url.searchParams.set('module', route);
		return url;
	}

	function loadStyles(doc) {
		Array.prototype.forEach.call(doc.querySelectorAll('link[rel="stylesheet"][href]'), function (source) {
			if (loadedAssets[source.href]) {
				return;
			}
			var existing = Array.prototype.some.call(document.querySelectorAll('link[rel="stylesheet"][href]'), function (link) {
				return link.href === source.href;
			});
			loadedAssets[source.href] = true;
			if (!existing) {
				document.head.appendChild(source.cloneNode(true));
			}
		});
	}

	function loadScripts(doc) {
		var scripts = Array.prototype.slice.call(doc.querySelectorAll('script:not([type]), script[type="text/javascript"], script[type="application/javascript"]'));
		var pageContent = doc.querySelector('.dk-admin-main');
		return scripts.reduce(function (chain, source) {
			return chain.then(function () {
				if (source.src) {
					var exists = Array.prototype.some.call(document.querySelectorAll('script[src]'), function (script) {
						return script.src === source.src;
					});
					if (exists || loadedAssets[source.src]) {
						return;
					}
					loadedAssets[source.src] = true;
					return new Promise(function (resolve, reject) {
						var script = document.createElement('script');
						script.src = source.src;
						script.async = false;
						script.onload = resolve;
						script.onerror = reject;
						document.body.appendChild(script);
					});
				}
				var key = source.id || source.textContent;
				var isPageScript = pageContent && pageContent.contains(source);
				if (!source.textContent.trim() || (!isPageScript && executedInline[key])) {
					return;
				}
				if (!isPageScript) {
					executedInline[key] = true;
				}
				var inline = document.createElement('script');
				inline.textContent = source.textContent;
				document.body.appendChild(inline);
				inline.remove();
			});
		}, Promise.resolve());
	}

	function setActiveLink(url) {
		var active = url.searchParams.get('module') || url.searchParams.get('section') || '';
		var panel = url.searchParams.get('panel') || '';
		var moduleTab = url.searchParams.get('tab') || '';
		Array.prototype.forEach.call(root.querySelectorAll('.dk-admin-link'), function (link) {
			var linkUrl = new URL(link.href, window.location.href);
			var key = linkUrl.searchParams.get('module') || linkUrl.searchParams.get('section') || '';
			var selected = key === active && (linkUrl.searchParams.get('tab')||'')===moduleTab && (!linkUrl.searchParams.has('panel') || linkUrl.searchParams.get('panel') === panel || (!panel && linkUrl.searchParams.get('panel') === (active === 'shop' ? 'catalog' : 'general')));
			link.classList.toggle('is-active', selected);
			if(selected){link.setAttribute('aria-current','page');var group=link.closest('.dk-admin-nav-group');if(group)group.open=true;}else link.removeAttribute('aria-current');
		});
		refreshPanelFields();refreshSaveButton();
	}
	function refreshPanelFields(){var selected=main.querySelector('[data-dk-settings-panel][aria-pressed=true]');var searching=search&&search.value.trim();main.querySelectorAll('[data-dk-field-panel]').forEach(function(field){field.classList.toggle('dk-panel-hidden',!searching&&!!selected&&field.dataset.dkFieldPanel!==selected.dataset.dkSettingsPanel);});}
	function saveTarget(){return Array.from(main.querySelectorAll('button[type=submit],input[type=submit]')).find(function(button){return button.getClientRects().length&&!button.disabled&&!/حذف|ریست|پاک|درون|برون|delete|reset|import|export/i.test(button.textContent||button.value);});}
	function refreshSaveButton(){var save=root.querySelector('[data-dk-admin-save]');if(save)save.disabled=!saveTarget();}
	root.addEventListener('click',function(event){var save=event.target.closest('[data-dk-admin-save]');if(save){var target=saveTarget();if(target)target.click();return;}var tab=event.target.closest('[data-dk-settings-panel]');if(!tab)return;main.querySelectorAll('[data-dk-settings-panel]').forEach(function(button){button.setAttribute('aria-pressed',String(button===tab));});var url=new URL(location.href);url.searchParams.set('panel',tab.dataset.dkSettingsPanel);history.replaceState({},'',url.href);setActiveLink(url);});

	function filterSettings() {
		if (!search) {
			return;
		}
		var query = search.value.trim().toLocaleLowerCase();
		Array.prototype.forEach.call(root.querySelectorAll('.dk-admin-link, .dk-admin-field'), function (item) {
			var matches = query === '' || item.textContent.toLocaleLowerCase().indexOf(query) !== -1;
			if (item.classList.contains('dk-admin-field')) {
				item.classList.toggle('dk-search-hidden', !matches);
			} else {
				item.hidden = !matches;
			}
		});
		root.querySelectorAll('.dk-admin-nav-group').forEach(function(group){if(query){var matches=Array.from(group.querySelectorAll('.dk-admin-link')).some(function(link){return !link.hidden;});group.hidden=!matches;group.open=matches;}else group.hidden=false;});
		refreshPanelFields();
	}

	function refreshConditionalFields() {
		main.querySelectorAll('[data-setting-master]').forEach(function(field){var toggle=main.querySelector('[name="dotkala['+field.dataset.settingMaster+']"]');field.classList.toggle('dk-master-hidden',!toggle||!toggle.checked);});
		Array.prototype.forEach.call(main.querySelectorAll('[data-setting-condition]'), function (field) {
			var condition;
			try {
				condition = JSON.parse(field.getAttribute('data-setting-condition'));
			} catch (error) {
				field.hidden = true;
				return;
			}
			var control = main.querySelector('[name="dotkala[' + condition[0] + ']"]');
			var value = control && control.type === 'checkbox' ? (control.checked ? '1' : '') : (control ? control.value : '');
			var expected = Array.isArray(condition[1]) ? condition[1].map(String) : [String(condition[1])];
			field.hidden = !control || expected.indexOf(value) === -1;
		});
	}

	function navigate(href, pushState) {
		if (pushState && formDirty && !window.confirm(config.unsavedChanges || 'You have unsaved changes. Leave without saving?')) {
			return Promise.resolve(false);
		}
		var url = new URL(href, window.location.href);
		main.setAttribute('aria-busy', 'true');
		return fetch(url.href, {
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (response) {
			if (!response.ok || response.url.indexOf('wp-login.php') !== -1) {
				throw new Error(config.loadingError || 'Unable to load settings.');
			}
			return response.text();
		}).then(function (html) {
			var doc = new DOMParser().parseFromString(html, 'text/html');
			var nextRoot = doc.querySelector('.dk-admin');
			var nextMain = nextRoot && nextRoot.querySelector('.dk-admin-main');
			if (!nextMain) {
				throw new Error(config.loadingError || 'Unable to load settings.');
			}
			loadStyles(doc);
			formDirty = false;
			main.innerHTML = nextMain.innerHTML;
			filterSettings();
			refreshConditionalFields();
			if (pushState) {
				window.history.pushState({}, '', url.href);
			}
			currentRoute = url.href;
			setActiveLink(url);
			return loadScripts(doc).then(function () { return true; });
		}).catch(function () {
			addNotice(config.loadingError || 'Unable to load settings.');
			return false;
		}).then(function (loaded) {
			main.removeAttribute('aria-busy');
			return loaded;
		});
	}

	function showBusy(message) {
		var notice = document.createElement('div');
		notice.className = 'notice notice-info inline dk-admin-ajax-notice';
		notice.setAttribute('role', 'status');
		var text = document.createElement('p');
		text.textContent = message;
		notice.appendChild(text);
		main.insertBefore(notice, main.firstChild);
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a[href]');
		if (!link || !root.contains(link) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target) {
			return;
		}
		var url = centralUrl(link.href);
		if (!url) {
			return;
		}
		event.preventDefault();
		navigate(url.href, true);
	});

	main.addEventListener('input', function (event) {
		if(event.target.matches('[data-dk-color-picker]')){var color=main.querySelector('#'+event.target.dataset.dkColorPicker);if(color){color.value=event.target.value;color.dispatchEvent(new Event('input',{bubbles:true}));}}
		if (event.target.matches('input, textarea, select')) {
			formDirty = true;
		}
	});

	main.addEventListener('change', function (event) {
		if (event.target.matches('input, textarea, select')) {
			formDirty = true;
			refreshConditionalFields();
		}
	});

	window.addEventListener('beforeunload', function (event) {
		if (!formDirty) {
			return;
		}
		event.preventDefault();
		event.returnValue = '';
	});

	if (search) {
		search.addEventListener('input', filterSettings);
		document.addEventListener('keydown', function (event) {
			if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
				event.preventDefault();
				search.focus();
				search.select();
			} else if (event.key === 'Escape' && document.activeElement === search) {
				search.value = '';
				filterSettings();
				search.blur();
			}
		});
	}

	document.addEventListener('click', function (event) {
		var addRepeater = event.target.closest('.dk-admin-repeater-add');
		var removeRepeater = event.target.closest('.dk-admin-repeater-remove');
		if (addRepeater) {
			var repeater = addRepeater.closest('.dk-admin-repeater');
			var template = repeater && repeater.querySelector('[data-repeater-template]');
			var items = repeater && repeater.querySelector('.dk-admin-repeater-items');
			if (template && items) {
				var index = parseInt(repeater.getAttribute('data-next-index'), 10) || 0;
				repeater.setAttribute('data-next-index', String(index + 1));
				var row = template.content.cloneNode(true);
				Array.prototype.forEach.call(row.querySelectorAll('[id], [name], [data-media-target]'), function (element) {
					['id', 'name', 'data-media-target'].forEach(function (attribute) {
						var value = element.getAttribute(attribute);
						if (value) {
							element.setAttribute(attribute, value.replace(/__INDEX__/g, String(index)));
						}
					});
				});
				items.appendChild(row);
				formDirty = true;
			}
			return;
		}
		if (removeRepeater) {
			var repeaterRow = removeRepeater.closest('.dk-admin-repeater-row');
			if (repeaterRow) {
				repeaterRow.remove();
				formDirty = true;
			}
			return;
		}

		var selectButton = event.target.closest('.dk-admin-media-select');
		var removeButton = event.target.closest('.dk-admin-media-remove');
		if (!selectButton && !removeButton) {
			return;
		}
		var targetId = (selectButton || removeButton).getAttribute('data-media-target');
		var input = targetId && document.getElementById(targetId);
		var field = input && (input.closest('.dk-admin-repeater-control') || input.closest('.dk-admin-field'));
		var preview = field && field.querySelector('.dk-admin-media-preview');
		if (!input || !field || !preview) {
			return;
		}
		if (removeButton) {
			input.value = '';
			preview.replaceChildren();
			removeButton.disabled = true;
			formDirty = true;
			return;
		}
		if (!window.wp || !window.wp.media) {
			addNotice(config.mediaError || 'The media library is unavailable.', 'error');
			return;
		}
		var frame = window.wp.media({
			title: config.chooseImage || 'Choose image',
			button: { text: config.useImage || 'Use image' },
			library: { type: 'image' },
			multiple: false
		});
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			if (!attachment || !attachment.id || !attachment.url) {
				addNotice(config.mediaError || 'The selected image is invalid.', 'error');
				return;
			}
			input.value = attachment.id;
			preview.replaceChildren();
			var image = document.createElement('img');
			image.src = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
			image.alt = '';
			preview.appendChild(image);
			var remove = field.querySelector('.dk-admin-media-remove');
			if (remove) {
				remove.disabled = false;
			}
			formDirty = true;
		});
		frame.open();
	});

	document.addEventListener('submit', function (event) {
		var form = event.target;
		var method = form.method.toLowerCase();
		if (!main.contains(form) || (method !== 'post' && method !== 'get') || form.target || form.hasAttribute('data-no-ajax')) {
			return;
		}
		var actionUrl = new URL(form.getAttribute('action') || window.location.href, window.location.href);
		if (actionUrl.origin !== window.location.origin) {
			return;
		}
		if (method === 'get') {
			var query = new FormData(form);
			var queryNames = {};
			query.forEach(function (value, name) {
				queryNames[name] = true;
			});
			Object.keys(queryNames).forEach(function (name) {
				actionUrl.searchParams.delete(name);
			});
			query.forEach(function (value, name) {
				if (typeof value === 'string') {
					actionUrl.searchParams.append(name, value);
				}
			});
			var getUrl = centralUrl(actionUrl.href);
			if (!getUrl) {
				return;
			}
			event.preventDefault();
			navigate(getUrl.href, true);
			return;
		}
		event.preventDefault();
		main.querySelectorAll('.dk-admin-ajax-notice').forEach(function (notice) { notice.remove(); });
		showBusy(config.saving || 'Saving settings…');
		main.setAttribute('aria-busy', 'true');
		var submitter = event.submitter;
		var data = new FormData(form);
		if (submitter && submitter.name) {
			data.append(submitter.name, submitter.value);
		}
		fetch(actionUrl.href, {
			method: 'POST',
			body: data,
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		}).then(function (response) {
			if (response.url.indexOf('wp-login.php') !== -1) {
				throw new Error(config.saveError || 'Unable to save settings.');
			}
			if (!response.ok) {
				return response.text().then(function (body) {
					var payload;
					try {
						payload = JSON.parse(body);
					} catch (error) {
						payload = null;
					}
					var message = payload && payload.data && payload.data.message;
					throw new Error(message || config.saveError || 'Unable to save settings.');
				});
			}
			var disposition = response.headers.get('Content-Disposition') || '';
			if (disposition.toLowerCase().indexOf('attachment') !== -1) {
				return response.blob().then(function (blob) {
					var match = disposition.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i);
					var filename = match ? decodeURIComponent(match[1].replace(/["']/g, '')) : 'dotkala-export';
					var downloadUrl = URL.createObjectURL(blob);
					var download = document.createElement('a');
					download.href = downloadUrl;
					download.download = filename;
					document.body.appendChild(download);
					download.click();
					download.remove();
					URL.revokeObjectURL(downloadUrl);
					return { download: true };
				});
			}
			return response.text().then(function (body) {
				try {
					var payload = JSON.parse(body);
					if (payload && payload.success === false) {
						var message = payload.data && payload.data.message;
						throw new Error(message || config.saveError || 'Unable to save settings.');
					}
				} catch (error) {
					if (error instanceof SyntaxError) {
						return { body: body };
					}
					throw error;
				}
				return { body: body };
			});
		}).then(function (result) {
			if (result.body && (result.body.trim() === '-1' || result.body.trim() === '0')) {
				throw new Error(config.saveError || 'Unable to save settings.');
			}
			if (result.download) {
				main.querySelectorAll('.dk-admin-ajax-notice').forEach(function (notice) { notice.remove(); });
				addNotice(config.downloadReady || 'Your download is ready.', 'success');
				return true;
			}
			formDirty = false;
			return navigate(window.location.href, false);
		}).then(function (loaded) {
			if (!loaded) {
				throw new Error(config.saveError || 'Unable to save settings.');
			}
			addNotice(config.saved || 'Settings saved.', 'success');
		}).catch(function (error) {
			main.querySelectorAll('.dk-admin-ajax-notice').forEach(function (notice) { notice.remove(); });
			addNotice(error && error.message ? error.message : (config.saveError || 'Unable to save settings.'));
		}).then(function () {
			main.removeAttribute('aria-busy');
		});
	});

	window.addEventListener('popstate', function () {
		if (formDirty && !window.confirm(config.unsavedChanges || 'You have unsaved changes. Leave without saving?')) {
			window.history.pushState({}, '', currentRoute);
			return;
		}
		navigate(window.location.href, false);
	});

	refreshConditionalFields();
	var initialUrl = centralUrl(window.location.href);
	if (initialUrl && initialUrl.href !== window.location.href) {
		window.history.replaceState({}, '', initialUrl.href);
	}
	setActiveLink(initialUrl || new URL(window.location.href));
}());
