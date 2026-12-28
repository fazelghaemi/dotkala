/* Dotkala Sorkhab select adapter. Native selects remain the form data source. */
(function () {
 'use strict';
 var widgets = new WeakMap();
 var opened = null;
 var sequence = 0;

 function enhance(select) {
  if (widgets.has(select)) {
   var existing = widgets.get(select);
   if (!existing.popup.isConnected) document.body.appendChild(existing.popup);
   return;
  }
  if (select.multiple || select.size > 1 || select.classList.contains('select2-hidden-accessible') || !select.closest('.dk-admin-options')) return;
  var id = select.id || ('dkds-select-' + (++sequence));
  if (!select.id) select.id = id;
  var wrapper = document.createElement('div');
  wrapper.className = 'dkds-select-control';
  var trigger = document.createElement('button');
  trigger.type = 'button';
  trigger.id = id + '-control';
  trigger.className = 'dkds-select-trigger';
  trigger.setAttribute('role', 'combobox');
  trigger.setAttribute('aria-haspopup', 'listbox');
  trigger.setAttribute('aria-expanded', 'false');
  trigger.setAttribute('aria-controls', id + '-listbox');
  var value = document.createElement('span');
  value.className = 'dkds-select-value';
  trigger.appendChild(value);
  var svg = document.createElement('span');
  svg.setAttribute('class', 'dkds-select-chevron');
  svg.setAttribute('aria-hidden', 'true');
  if (window.dotkalaDesignSystem && window.dotkalaDesignSystem.chevron) {
   svg.style.backgroundColor = 'currentColor';
   svg.style.mask = 'url("' + window.dotkalaDesignSystem.chevron + '") center / contain no-repeat';
   svg.style.webkitMask = svg.style.mask;
  }
  trigger.appendChild(svg);
  var popup = document.createElement('div');
  popup.className = 'dkds-select-popup';
  popup.hidden = true;
  var search = document.createElement('input');
  search.type = 'search';
  search.className = 'dkds-select-search';
  search.placeholder = 'جست‌وجو در گزینه‌ها';
  search.setAttribute('aria-label', 'جست‌وجو در گزینه‌ها');
  search.setAttribute('aria-controls', id + '-listbox');
  search.autocomplete = 'off';
  var list = document.createElement('ul');
  list.id = id + '-listbox';
  list.className = 'dkds-select-options';
  list.setAttribute('role', 'listbox');
  var empty = document.createElement('div');
  empty.className = 'dkds-select-empty';
  empty.setAttribute('role', 'status');
  empty.textContent = 'گزینه‌ای یافت نشد.';
  empty.hidden = true;
  popup.append(search, list, empty);
  select.before(wrapper);
  wrapper.append(select, trigger);
  document.body.appendChild(popup);
  select.classList.add('dkds-select-native');
  select.setAttribute('aria-hidden', 'true');
  select.tabIndex = -1;
  var entries = [];
  var active = -1;
  var searchable = false;
  var typeahead = '';
  var typingTimer;

  function setActive(index) {
   if (index < 0 || !entries[index] || entries[index].disabled || entries[index].node.hidden) return;
   active = index;
   entries.forEach(function (entry, i) { entry.node.classList.toggle('is-active', i === index); });
   trigger.setAttribute('aria-activedescendant', entries[index].node.id);
   search.setAttribute('aria-activedescendant', entries[index].node.id);
   entries[index].node.scrollIntoView({ block: 'nearest' });
  }
  function available() {
   return entries.map(function (entry, i) { return !entry.disabled && !entry.node.hidden ? i : -1; }).filter(function (i) { return i >= 0; });
  }
  function filter() {
   var term = search.value.trim().toLocaleLowerCase();
   entries.forEach(function (entry) { entry.node.hidden = !!term && entry.label.toLocaleLowerCase().indexOf(term) === -1; });
   active = -1;
   trigger.removeAttribute('aria-activedescendant');
   search.removeAttribute('aria-activedescendant');
   var choices = available();
   empty.hidden = entries.some(function (entry) { return !entry.node.hidden; });
   if (choices.length) setActive(choices[0]);
  }
  function close(refocus) {
   popup.hidden = true;
   trigger.setAttribute('aria-expanded', 'false');
   trigger.removeAttribute('aria-activedescendant');
   search.removeAttribute('aria-activedescendant');
   if (opened === widget) opened = null;
   if (refocus && !wrapper.hidden && !trigger.disabled) trigger.focus();
  }
  function choose(index) {
   if (!entries[index] || entries[index].disabled) return;
   select.selectedIndex = entries[index].index;
   close(true);
   select.dispatchEvent(new Event('input', { bubbles: true }));
   select.dispatchEvent(new Event('change', { bubbles: true }));
   sync();
  }
  function sync() {
   wrapper.hidden = select.hidden;
   trigger.disabled = select.matches(':disabled');
   var label = select.getAttribute('aria-label');
   if (!label && select.labels.length) label = select.labels[0].textContent.trim();
   var row = select.closest('tr');
   if (!label && row && row.querySelector('th')) label = row.querySelector('th').textContent.trim();
   label = label || select.name || 'انتخاب گزینه';
   trigger.setAttribute('aria-label', label);
   list.setAttribute('aria-label', label);
   if (select.hasAttribute('aria-describedby')) trigger.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
   else trigger.removeAttribute('aria-describedby');
   if (select.hasAttribute('aria-invalid')) trigger.setAttribute('aria-invalid', select.getAttribute('aria-invalid'));
   else trigger.removeAttribute('aria-invalid');
   if (select.required) trigger.setAttribute('aria-required', 'true');
   else trigger.removeAttribute('aria-required');
   var selected = select.options[select.selectedIndex];
   value.textContent = selected ? selected.textContent : 'انتخاب گزینه';
   trigger.title = value.textContent;
   searchable = select.options.length >= 8 || select.classList.contains('dkds-catalog-select');
   search.hidden = !searchable;
   list.replaceChildren();
   entries = Array.from(select.options).map(function (option, index) {
    var item = document.createElement('li');
    item.id = id + '-option-' + index;
    item.className = 'dkds-select-option';
    item.setAttribute('role', 'option');
    item.setAttribute('aria-selected', String(option.selected));
    var disabled = option.disabled || (option.parentElement.tagName === 'OPTGROUP' && option.parentElement.disabled);
    item.setAttribute('aria-disabled', String(disabled));
    item.textContent = option.label;
    item.addEventListener('pointerdown', function (event) { event.preventDefault(); });
    item.addEventListener('click', function () { choose(index); });
    item.addEventListener('pointermove', function () { setActive(index); });
    list.appendChild(item);
    return { node: item, index: index, label: option.label, disabled: disabled };
   });
   if (wrapper.hidden || trigger.disabled) close(false);
   if (!popup.hidden) filter();
  }
  function position() {
   var rect = trigger.getBoundingClientRect();
   var width = Math.min(Math.max(rect.width, 180), window.innerWidth - 16);
   var rtl = getComputedStyle(wrapper).direction === 'rtl';
   popup.dir = rtl ? 'rtl' : 'ltr';
   popup.style.width = width + 'px';
   popup.style.left = Math.max(8, Math.min(rtl ? rect.right - width : rect.left, window.innerWidth - width - 8)) + 'px';
   var above = window.innerHeight - rect.bottom < 220 && rect.top > window.innerHeight - rect.bottom;
   var space = Math.max(80, (above ? rect.top : window.innerHeight - rect.bottom) - 16);
   list.style.maxHeight = Math.min(240, Math.max(40, space - (searchable ? 60 : 16))) + 'px';
   popup.style.top = (above ? Math.max(8, rect.top - popup.offsetHeight - 8) : rect.bottom + 8) + 'px';
  }
  function open() {
   if (trigger.disabled || wrapper.hidden) return;
   if (opened && opened !== widget) opened.close(false);
   sync();
   search.value = '';
   popup.hidden = false;
   opened = widget;
   trigger.setAttribute('aria-expanded', 'true');
   position();
   filter();
   position();
   var current = entries.findIndex(function (entry) { return entry.index === select.selectedIndex && !entry.disabled; });
   if (current >= 0) setActive(current);
   if (searchable) search.focus();
  }
  function onKey(event) {
   var isOpen = !popup.hidden;
   var choices = available();
   if (event.key === 'Escape' && isOpen) { event.preventDefault(); event.stopPropagation(); close(true); return; }
   if (event.key === 'Tab') { close(event.target === search); return; }
   if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault();
    if (!isOpen) { open(); return; }
    var next = choices.indexOf(active) + (event.key === 'ArrowDown' ? 1 : -1);
    if (choices.length) setActive(choices[(next + choices.length) % choices.length]);
    return;
   }
   if (event.key === 'Enter' || (event.key === ' ' && event.target === trigger)) {
    event.preventDefault();
    if (isOpen && active >= 0) choose(active); else if (!isOpen) open();
    return;
   }
   if ((event.key === 'Home' || event.key === 'End') && event.target === trigger && isOpen) {
    event.preventDefault(); setActive(choices[event.key === 'Home' ? 0 : choices.length - 1]); return;
   }
   if (event.target === trigger && event.key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
    event.preventDefault();
    clearTimeout(typingTimer);
    typeahead += event.key.toLocaleLowerCase();
    var match = entries.findIndex(function (entry) { return !entry.disabled && entry.label.toLocaleLowerCase().indexOf(typeahead) === 0; });
    if (match >= 0) { if (isOpen) setActive(match); else choose(match); }
    typingTimer = setTimeout(function () { typeahead = ''; }, 600);
   }
  }
  var widget = { close: close, position: position, wrapper: wrapper, popup: popup, trigger: trigger };
  widgets.set(select, widget);
  trigger.addEventListener('click', function () { if (popup.hidden) open(); else close(false); });
  trigger.addEventListener('keydown', onKey);
  search.addEventListener('keydown', onKey);
  search.addEventListener('input', filter);
  function onFocusOut() {
   setTimeout(function () {
    if (!wrapper.contains(document.activeElement) && !popup.contains(document.activeElement)) close(false);
   }, 0);
  }
  wrapper.addEventListener('focusout', onFocusOut);
  popup.addEventListener('focusout', onFocusOut);
  select.addEventListener('change', sync);
  select.addEventListener('invalid', function (event) { event.preventDefault(); trigger.setAttribute('aria-invalid', 'true'); trigger.focus(); });
  if (select.form) select.form.addEventListener('reset', function () { setTimeout(sync, 0); });
  var observer = new MutationObserver(sync);
  observer.observe(select, { childList: true, characterData: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'hidden', 'selected', 'label', 'value', 'required', 'aria-label', 'aria-describedby', 'aria-invalid'] });
  sync();
 }
 function initialize() {
  document.querySelectorAll('.dk-admin').forEach(function (root) {
   root.querySelectorAll('select').forEach(enhance);
   new MutationObserver(function (records) {
    records.forEach(function (record) {
     record.addedNodes.forEach(function (node) {
      if (node.nodeType !== 1) return;
      if (node.matches('select')) enhance(node);
      node.querySelectorAll('select').forEach(enhance);
     });
     record.removedNodes.forEach(function (node) {
      if (node.nodeType !== 1 || node.isConnected) return;
      var selects = node.matches('select') ? [node] : Array.from(node.querySelectorAll('select'));
      selects.forEach(function (select) {
       var widget = widgets.get(select);
       if (widget) { widget.close(false); widget.popup.remove(); }
      });
     });
    });
   }).observe(root, { childList: true, subtree: true });
  });
  document.addEventListener('pointerdown', function (event) {
   if (opened && !opened.wrapper.contains(event.target) && !opened.popup.contains(event.target)) opened.close(false);
  });
  document.addEventListener('click', function (event) {
   var label = event.target.closest('label[for]');
   var select = label && document.getElementById(label.htmlFor);
   var widget = select && widgets.get(select);
   if (widget) { event.preventDefault(); widget.trigger.focus(); }
  });
  window.addEventListener('resize', function () { if (opened) opened.close(false); });
  window.addEventListener('scroll', function (event) {
   if (opened && !opened.popup.contains(event.target)) opened.position();
  }, true);
 }
 if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
 else initialize();
})();
