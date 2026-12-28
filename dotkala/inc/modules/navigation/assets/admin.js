(() => {
  const list = document.getElementById('sn-items');
  const template = document.getElementById('sn-item-template');
  const add = document.getElementById('sn-add');
  if (!list || !template || !add) return;
  let next = [...list.querySelectorAll('.sn-item')].reduce((n, row) => Math.max(n, Number(row.dataset.index) + 1), 0);
  add.addEventListener('click', () => {
    if (list.querySelectorAll('.sn-item').length >= 8) return;
    const html = template.innerHTML.replaceAll('__INDEX__', String(next++));
    list.insertAdjacentHTML('beforeend', html);
    updateAction(list.lastElementChild);
    list.lastElementChild.querySelector('.sn-label').focus();
    updateLimit();
  });
  list.addEventListener('click', event => {
    const remove = event.target.closest('.sn-remove');
    if (!remove) return;
    remove.closest('.sn-item').remove();
    updateLimit();
  });
  list.addEventListener('input', event => {
    if (!event.target.classList.contains('sn-label')) return;
    event.target.closest('.sn-item').querySelector('.sn-item-title').textContent = event.target.value || 'آیتم جدید';
  });
  function updateAction(row) {
    const action = row.querySelector('.sn-action').value;
    row.querySelectorAll('[data-sn-field]').forEach(field => {
      field.hidden = field.dataset.snField !== action;
      const control = field.querySelector('input,select');
      if (control) control.required = !field.hidden && control.type !== 'checkbox';
    });
  }
  list.addEventListener('change', event => { if (event.target.classList.contains('sn-action')) updateAction(event.target.closest('.sn-item')); });
  list.querySelectorAll('.sn-item').forEach(updateAction);
  const iconDialog = document.getElementById('sn-icon-picker');
  const iconSearch = iconDialog.querySelector('.sn-icon-filter');
  const iconCategory = iconDialog.querySelector('.sn-icon-category');
  const iconOptions = [...iconDialog.querySelectorAll('.sn-icon-option')];
  let iconField = null;
  let iconTrigger = null;
  function filterIcons() {
    const query = iconSearch.value.trim().toLocaleLowerCase();
    const category = iconCategory.value;
    let visible = 0;
    iconOptions.forEach(option => {
      option.hidden = Boolean((category && option.dataset.category !== category) || (query && !option.dataset.search.toLocaleLowerCase().includes(query)));
      if (!option.hidden) visible++;
    });
    iconDialog.querySelector('.sn-icon-empty').hidden = visible > 0;
  }
  list.addEventListener('click', event => {
    const button = event.target.closest('.sn-icon-open');
    if (!button) return;
    iconField = button.closest('.sn-icon-field');
    iconTrigger = button;
    const selected = iconField.querySelector('.sn-icon-value').value;
    iconOptions.forEach(option => {
      const active = option.dataset.key === selected;
      option.classList.toggle('is-selected', active);
      option.setAttribute('aria-pressed', String(active));
    });
    iconSearch.value = '';
    iconCategory.value = '';
    filterIcons();
    iconDialog.showModal();
    iconSearch.focus();
  });
  iconDialog.querySelector('.sn-icon-close').addEventListener('click', () => iconDialog.close());
  iconDialog.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      event.preventDefault();
      event.stopPropagation();
      iconDialog.close();
    }
  });
  iconDialog.addEventListener('click', event => {
    const option = event.target.closest('.sn-icon-option');
    if (!option || !iconField) return;
    iconField.querySelector('.sn-icon-value').value = option.dataset.key;
    iconField.querySelector('.sn-icon-current').innerHTML = option.querySelector('.sn-icon-glyph').innerHTML;
    iconDialog.close();
  });
  iconDialog.addEventListener('close', () => iconTrigger?.focus());
  iconSearch.addEventListener('input', filterIcons);
  iconCategory.addEventListener('change', filterIcons);
  list.addEventListener('click', event => {
    const button = event.target.closest('.sn-media');
    if (!button || !window.wp?.media) return;
    const field = button.closest('label').querySelector('.sn-image-url');
    const picker = wp.media({title:'انتخاب تصویر آیکن', button:{text:'استفاده از تصویر'}, multiple:false, library:{type:'image'}});
    picker.on('select', () => { field.value = picker.state().get('selection').first().get('url'); });
    picker.open();
  });
  let dragged = null;
  list.addEventListener('dragstart', event => {
    if (event.target.closest('input,select,button')) { event.preventDefault(); return; }
    dragged = event.target.closest('.sn-item');
    if (!dragged) return;
    dragged.classList.add('is-dragging');
    event.dataTransfer.effectAllowed = 'move';
  });
  list.addEventListener('dragover', event => {
    if (!dragged) return;
    const row = event.target.closest('.sn-item');
    if (!row || row === dragged) return;
    event.preventDefault();
    const mid = row.getBoundingClientRect().top + row.getBoundingClientRect().height / 2;
    list.insertBefore(dragged, event.clientY < mid ? row : row.nextSibling);
  });
  list.addEventListener('dragend', () => { dragged?.classList.remove('is-dragging'); dragged = null; });
  function updateLimit() { add.disabled = list.querySelectorAll('.sn-item').length >= 8; }
  updateLimit();
  const preview = document.querySelector('.sn-preview-bar .seenav');
  if (preview) {
    document.querySelectorAll('input[name="seenav[accent]"],input[name="seenav[surface]"],input[name="seenav[text]"],input[name="seenav[radius]"],input[name="seenav[width]"],input[name="seenav[offset]"],input[name="seenav[icon_size]"]').forEach(input => input.addEventListener('input', () => {
      const key = input.name.match(/\[([^\]]+)\]/)[1];
      const vars = {accent:'--sn-accent',surface:'--sn-surface',text:'--sn-text',radius:'--sn-radius',width:'--sn-width',offset:'--sn-offset',icon_size:'--sn-icon'};
      preview.style.setProperty(vars[key], input.value + (input.type === 'number' ? 'px' : ''));
    }));
    document.querySelectorAll('input[name="seenav[preset]"]').forEach(input => input.addEventListener('change', () => {
      preview.className = preview.className.replace(/seenav--(?:floating|solid|pill|dock|split|line|glass|outline|compact|island|minimal|elevated|gradient|dark|soft|neon|framed|ribbon|liquidglass)/, 'seenav--' + input.value);
    }));
    document.querySelector('select[name="seenav[active]"]')?.addEventListener('change', event => {
      preview.className = preview.className.replace(/seenav--active-(?:bubble|tile|line|none)/, 'seenav--active-' + event.target.value);
    });
    document.querySelector('input[name="seenav[show_labels]"]')?.addEventListener('change', event => preview.classList.toggle('seenav--no-labels', !event.target.checked));
    document.querySelector('select[name="seenav[motion]"]')?.addEventListener('change', event => {
      preview.className = preview.className.replace(/seenav--motion-(?:none|fade|rise|pop|sway)/, 'seenav--motion-' + event.target.value);
    });
    document.querySelector('input[name="seenav[motion_speed]"]')?.addEventListener('input', event => {
      preview.style.setProperty('--sn-motion-duration', Math.min(600, Math.max(150, Number(event.target.value) || 320)) + 'ms');
    });
  }
})();
