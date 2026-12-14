/**
 * Rado Product Manager admin UI.
 * @brand Rado
 */
(function ($) {
    'use strict';

    const __ = window.wp.i18n.__;

    const api = (action, data, options) => {
        const payload = data instanceof FormData ? data : Object.assign({}, data || {});
        if (data instanceof FormData) {
            payload.append('action', 'owpm_' + action);
            payload.append('nonce', OWPM_DATA.nonce);
        } else {
            payload.action = 'owpm_' + action;
            payload.nonce = OWPM_DATA.nonce;
        }
        return $.ajax(Object.assign({
            url: OWPM_DATA.ajaxUrl,
            method: 'POST',
            data: payload,
            dataType: 'json',
            cache: false,
            timeout: 60000
        }, data instanceof FormData ? { processData: false, contentType: false } : {}, options || {})).then((response) => {
            if (!response || !response.success) {
                const message = response && response.data && response.data.message ? response.data.message : OWPM_DATA.i18n.error;
                return $.Deferred().reject({ message }).promise();
            }
            return response.data;
        });
    };

    const esc = (value) => $('<div>').text(value === null || value === undefined ? '' : String(value)).html().replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    const fa = (value) => new Intl.NumberFormat('fa-IR').format(Number(value || 0));
    const retryableAjax = (error) => {
        const status = Number(error && error.status ? error.status : 0);
        return status === 0 || [408, 409, 425, 429, 500, 502, 503, 504, 520, 522, 524].includes(status);
    };
    const retryDelay = (attempt) => Math.min(8000, 700 * Math.pow(2, Math.max(0, Number(attempt || 0))));
    const errorMessage = (error) => {
        if (error && error.message) return error.message;
        if (error && error.responseJSON && error.responseJSON.data && error.responseJSON.data.message) return error.responseJSON.data.message;
        const status = Number(error && error.status ? error.status : 0);
        if (status === 403) return __( 'درخواست توسط فایروال/Cloud مسدود شد (HTTP 403). مسیر admin-ajax.php را از Challenge مستثنا کنید.', 'rado' );
        if (status === 429) return __( 'تعداد درخواست‌ها توسط سرور یا Cloud محدود شده است (HTTP 429). چند لحظه بعد دوباره تلاش کنید.', 'rado' );
        if ([502, 503, 504, 520, 522, 524].includes(status)) return __( 'ارتباط موقت با سرور/Cloud قطع شده است. Job ذخیره شده و قابل ادامه است.', 'rado' );
        if (status) return __( 'پاسخ نامعتبر از سرور دریافت شد.', 'rado' ) + ' (HTTP ' + status + ')';
        return OWPM_DATA.i18n.error;
    };

    function stockSelect(row) {
        let html = '<select class="owpm-input" data-field="stock_status">';
        Object.keys(OWPM_DATA.stockLabels).forEach((key) => {
            html += '<option value="' + esc(key) + '"' + (row.stock_status === key ? ' selected' : '') + '>' + esc(OWPM_DATA.stockLabels[key]) + '</option>';
        });
        return html + '</select>';
    }

    const columnKeys = ['id', 'image', 'product', 'sku', 'type', 'regular_price', 'sale_price', 'stock_quantity', 'stock_status', 'variations'];
    let visibleColumns = Array.isArray(OWPM_DATA.visibleColumns) ? OWPM_DATA.visibleColumns : columnKeys.slice();
    const columnAttrs = (key) => ' data-column="' + key + '"' + (visibleColumns.includes(key) ? '' : ' hidden');
    const visibleCellCount = () => visibleColumns.filter(key => !['image', 'sku'].includes(key)).length;
    function applyColumnVisibility() {
        $('.owpm-table-card [data-column]').each(function () { $(this).prop('hidden', !visibleColumns.includes($(this).data('column'))); });
        $('#owpm-products-body td[colspan]').attr('colspan', visibleCellCount());
        const widths = {id:75,product:340,type:90,regular_price:150,sale_price:150,stock_quantity:110,stock_status:145,variations:140};
        const minimum = visibleColumns.reduce((sum,key) => sum + (widths[key] || 0), 0);
        $('.owpm-products-table, .owpm-variation-box table').css('min-width', minimum + 'px');
    }
    function initColumns() {
        if (!$('.owpm-column-picker').length) return;
        $('.owpm-column-toggle').each(function () { $(this).prop('checked', visibleColumns.includes(this.value)); });
        applyColumnVisibility();
        let timer, saving = false, pending = false;
        const save = () => {
            if (saving) { pending = true; return; }
            saving = true; pending = false;
            $('#owpm-column-feedback').text(__( 'در حال ذخیره نمایش ستون‌ها…', 'rado' ));
            api('save_columns', {columns:visibleColumns.slice()}).done(() => $('#owpm-column-feedback').text(__( 'نمایش ستون‌ها برای حساب شما ذخیره شد.', 'rado' )))
                .fail(() => $('#owpm-column-feedback').html('ذخیره انجام نشد. <button type="button" class="button owpm-retry-columns">تلاش دوباره</button>'))
                .always(() => { saving = false; if (pending) save(); });
        };
        $('.owpm-column-toggle').on('change', function () {
            visibleColumns = ['product'];
            $('.owpm-column-toggle:checked').each(function () { if (!visibleColumns.includes(this.value)) visibleColumns.push(this.value); });
            applyColumnVisibility(); clearTimeout(timer); timer = setTimeout(save,250);
        });
        $(document).on('click','.owpm-retry-columns',save);
    }

    function productRow(row, variation) {
        const variable = row.type === 'variable';
        const name = row.editable_name
            ? '<input class="owpm-input owpm-name-input" data-field="name" value="' + esc(row.name) + '">'
            : '<strong class="owpm-variation-name">' + esc(row.name) + '</strong>';
        const price = variable ? '<span class="owpm-muted">' + esc(__( 'از تنوع‌ها', 'rado' )) + '</span>' : '<div class="owpm-price-edit"><input class="owpm-input owpm-number" inputmode="decimal" data-field="regular_price" data-original="' + esc(row.regular_price) + '" value="' + esc(row.regular_price) + '"><small class="owpm-price-before" hidden></small></div>';
        const sale = variable ? '<span class="owpm-muted">—</span>' : '<div class="owpm-price-edit"><input class="owpm-input owpm-number" inputmode="decimal" data-field="sale_price" data-original="' + esc(row.sale_price) + '" value="' + esc(row.sale_price) + '"><small class="owpm-price-before" hidden></small></div>';
        const stock = variable ? '<span class="owpm-muted">' + esc(__( 'از تنوع‌ها', 'rado' )) + '</span>' : (row.manage_stock ? '<input class="owpm-input owpm-stock-number" inputmode="numeric" data-field="stock_quantity" value="' + esc(row.stock_quantity) + '">' : '<span class="owpm-stock-disabled" title="' + esc(__( 'مدیریت تعداد موجودی در ووکامرس خاموش است', 'rado' )) + '">' + esc(__( 'غیرفعال', 'rado' )) + '</span>');
        const action = variable
            ? '<button type="button" class="button owpm-toggle-variations" data-parent="' + row.id + '">' + esc(__( 'نمایش', 'rado' )) + ' ' + fa(row.variation_count) + ' ' + esc(__( 'تنوع', 'rado' )) + '</button>'
            : '<span class="owpm-muted">—</span>';
        return '<tr class="owpm-product-row' + (variation ? ' is-variation' : '') + '" data-id="' + row.id + '" data-parent="' + row.parent_id + '">' +
            '<td class="owpm-col-id"' + columnAttrs('id') + '>' + fa(row.id) + '</td>' +
            '<td' + columnAttrs('product') + '><div class="owpm-product-identity"><img' + columnAttrs('image') + ' class="owpm-product-thumb" src="' + esc(row.image_url || '') + '" width="56" height="56" alt="" loading="lazy" decoding="async"><div class="owpm-product-text">' + name + '<code' + columnAttrs('sku') + ' class="owpm-product-sku">' + esc(row.sku || __( 'بدون SKU', 'rado' )) + '</code><div class="owpm-row-state" aria-live="polite"></div></div></div></td>' +
            '<td' + columnAttrs('type') + '><span class="owpm-type-tag">' + esc(row.type_label) + '</span></td>' +
            '<td' + columnAttrs('regular_price') + '>' + price + '</td><td' + columnAttrs('sale_price') + '>' + sale + '</td><td' + columnAttrs('stock_quantity') + '>' + stock + '</td>' +
            '<td' + columnAttrs('stock_status') + '>' + (variable ? '<span class="owpm-muted">—</span>' : stockSelect(row)) + '</td>' +
            '<td' + columnAttrs('variations') + '>' + action + '</td></tr>';
    }

    function initProducts() {
        const body = $('#owpm-products-body');
        if (!body.length) return;
        let currentPage = 1;
        let loadRequest = 0;
        let filteredTotal = 0;
        let activeFilters = null;
        let bulkPreviewState = null;
        let runBulkApply = null;

        const readFilters = () => ({
            search: $('#owpm-search').val(),
            type: $('#owpm-type').val(),
            price_status: $('#owpm-price-status').val(),
            stock_status: $('#owpm-stock').val(),
            category: $('#owpm-category').val(),
            brand: $('#owpm-brand').val() || '0',
            brand_taxonomy: OWPM_DATA.brandTaxonomy || '',
            status: $('#owpm-status').val()
        });

        const load = (page) => {
            const requestId = ++loadRequest;
            activeFilters = null;
            currentPage = page || 1;
            const requestedFilters = readFilters();
            body.html('<tr><td colspan="8"><div class="owpm-loading">' + esc(OWPM_DATA.i18n.loading) + '</div></td></tr>');
            $('#owpm-table-feedback').text('');
            api('load_products', Object.assign({}, requestedFilters, {
                page: currentPage,
                per_page: 25
            })).done((data) => {
                if (requestId !== loadRequest) return;
                body.empty();
                if (!data.rows.length) {
                    body.html('<tr><td colspan="8"><div class="owpm-empty">' + esc(OWPM_DATA.i18n.noResults) + '</div></td></tr>');
                } else {
                    data.rows.forEach((row) => body.append(productRow(row, false)));
                }
                applyColumnVisibility();
                filteredTotal = Number(data.total || 0);
                activeFilters = requestedFilters;
                $('#owpm-products-count').text(fa(data.total) + ' ' + __( 'محصول', 'rado' ));
                renderPagination(data);
            }).fail((error) => { if (requestId !== loadRequest) return; body.html('<tr><td colspan="8"><div class="owpm-error">' + esc(errorMessage(error)) + '</div></td></tr>'); applyColumnVisibility(); });
        };

        const renderPagination = (data) => {
            const box = $('#owpm-products-pagination').empty();
            if (data.pages <= 1) return;
            $('<button type="button" class="button">' + esc(__( 'قبلی', 'rado' )) + '</button>').prop('disabled', data.page <= 1).on('click', () => load(data.page - 1)).appendTo(box);
            $('<span>').text(__( 'صفحه', 'rado' ) + ' ' + fa(data.page) + ' ' + __( 'از', 'rado' ) + ' ' + fa(data.pages)).appendTo(box);
            $('<button type="button" class="button">' + esc(__( 'بعدی', 'rado' )) + '</button>').prop('disabled', data.page >= data.pages).on('click', () => load(data.page + 1)).appendTo(box);
        };

        $('#owpm-filter-products').on('click', () => load(1));
        $('#owpm-brand').on('change', function () {
            if (body.find('.is-dirty').length && !window.confirm('تغییرات ذخیره‌نشده کنار گذاشته شوند و محصولات برند انتخاب‌شده نمایش داده شوند؟')) {
                $(this).val(activeFilters ? activeFilters.brand : '0'); return;
            }
            load(1);
        });
        $('#owpm-search').on('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); load(1); } });

        body.on('input change', '.owpm-input', function () {
            const row = $(this).closest('.owpm-product-row');
            row.addClass('is-dirty');
            row.find('.owpm-row-state').removeClass('is-error is-success').text(__( 'تغییر ذخیره نشده', 'rado' ));
            $('#owpm-save-all').prop('disabled', false).text(__( 'ذخیره همه تغییرات', 'rado' ));
        });

        $('#owpm-save-all').on('click', function () {
            if (bulkPreviewState && typeof runBulkApply === 'function') {
                runBulkApply();
                return;
            }
            const button = $(this);
            const rows = $('.owpm-product-row.is-dirty');
            if (!rows.length) return;
            const items = [];
            rows.each(function () {
                const row = $(this);
                const fields = {};
                row.find('[data-field]').each(function () { fields[$(this).data('field')] = $(this).val(); });
                items.push({ product_id: row.data('id'), fields });
                row.find('.owpm-row-state').removeClass('is-error is-success').text(OWPM_DATA.i18n.saving);
            });
            button.prop('disabled', true).text(__( 'در حال ذخیره همه تغییرات…', 'rado' ));
            $('#owpm-table-feedback').text(__( 'شروع ذخیره', 'rado' ) + ' ' + fa(items.length) + ' ' + __( 'ردیف…', 'rado' ));

            const chunks = [];
            for (let i = 0; i < items.length; i += 100) chunks.push(items.slice(i, i + 100));
            const savedAll = [];
            const errorsAll = {};
            let done = 0;

            const runChunk = (index) => {
                if (index >= chunks.length) {
                    rows.each(function () {
                        const row = $(this); const id = String(row.data('id'));
                        if (savedAll.includes(id)) {
                            row.removeClass('is-dirty');
                            row.find('.owpm-price-before').prop('hidden', true).empty();
                            row.find('[data-original]').each(function () { $(this).data('original', $(this).val()).attr('data-original', $(this).val()); });
                            row.find('.owpm-row-state').removeClass('is-error').addClass('is-success').text(OWPM_DATA.i18n.saved);
                        } else if (errorsAll[id]) {
                            row.find('.owpm-row-state').removeClass('is-success').addClass('is-error').text(errorsAll[id]);
                        }
                    });
                    const remaining = $('.owpm-product-row.is-dirty').length;
                    $('#owpm-table-feedback').text(__( 'ذخیره انجام شد:', 'rado' ) + ' ' + fa(savedAll.length) + ' ' + __( 'موفق', 'rado' ) + (Object.keys(errorsAll).length ? '، ' + fa(Object.keys(errorsAll).length) + ' ' + __( 'خطا', 'rado' ) : '') + '.');
                    button.prop('disabled', remaining === 0).text(remaining ? __( 'ذخیره تغییرات باقی‌مانده', 'rado' ) : __( 'همه تغییرات ذخیره شد', 'rado' ));
                    return;
                }
                api('save_products', { items: chunks[index] }).done((data) => {
                    (data.saved || []).forEach((id) => savedAll.push(String(id)));
                    Object.assign(errorsAll, data.errors || {});
                    done += chunks[index].length;
                    $('#owpm-table-feedback').text(__( 'در حال ذخیره…', 'rado' ) + ' ' + fa(Math.min(done, items.length)) + ' ' + __( 'از', 'rado' ) + ' ' + fa(items.length));
                    setTimeout(() => runChunk(index + 1), 30);
                }).fail((error) => {
                    $('#owpm-table-feedback').text(errorMessage(error));
                    button.prop('disabled', false).text(__( 'ذخیره همه تغییرات', 'rado' ));
                });
            };
            runChunk(0);
        });

        const normalizeNumber = (value) => {
            const map = {'۰':'0','۱':'1','۲':'2','۳':'3','۴':'4','۵':'5','۶':'6','۷':'7','۸':'8','۹':'9','٠':'0','١':'1','٢':'2','٣':'3','٤':'4','٥':'5','٦':'6','٧':'7','٨':'8','٩':'9'};
            return String(value ?? '').replace(/[۰-۹٠-٩]/g, (d) => map[d]).replace(/[٬,\s]/g, '').replace('٫', '.');
        };

        const money = (value) => {
            const num = Number(normalizeNumber(value));
            return Number.isFinite(num) ? new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 6 }).format(num) : String(value ?? '');
        };

        const updatePriceBefore = (input) => {
            const el = $(input);
            const original = String(el.data('original') ?? '');
            const current = String(el.val() ?? '');
            const hint = el.siblings('.owpm-price-before');
            if (normalizeNumber(original) !== normalizeNumber(current)) {
                hint.prop('hidden', false).html(esc(__( 'قبل:', 'rado' )) + ' <del>' + esc(original === '' ? '—' : money(original)) + '</del>');
            } else {
                hint.prop('hidden', true).empty();
            }
        };

        body.on('input change', '[data-field="regular_price"], [data-field="sale_price"]', function () {
            updatePriceBefore(this);
        });

        const createVariationHolder = (parentRow, parentId) => {
            let holder = body.find('.owpm-variation-holder[data-parent="' + parentId + '"]');
            if (!holder.length) {
                holder = $('<tr class="owpm-variation-holder" data-parent="' + parentId + '"><td colspan="' + visibleCellCount() + '"><div class="owpm-variation-box"><table><tbody></tbody></table><div class="owpm-variation-more"></div></div></td></tr>');
                parentRow.after(holder);
            }
            return holder;
        };

        const loadAllVariations = (parentRow) => {
            const parentId = Number(parentRow.data('id'));
            const button = parentRow.find('.owpm-toggle-variations');
            const holder = createVariationHolder(parentRow, parentId).show();
            const tbody = holder.find('tbody');
            const loadedIds = {};
            tbody.find('.owpm-product-row').each(function () { loadedIds[String($(this).data('id'))] = true; });
            button.prop('disabled', true).text(__( 'در حال دریافت همه تنوع‌ها…', 'rado' ));
            holder.find('.owpm-variation-more').html('<span class="owpm-loading-inline">' + esc(__( 'در حال دریافت تنوع‌ها…', 'rado' )) + '</span>');

            const fetchPage = (page) => api('load_variations', { parent_id: parentId, page }).then((data) => {
                (data.rows || []).forEach((item) => {
                    if (!loadedIds[String(item.id)]) {
                        tbody.append(productRow(item, true));
                        loadedIds[String(item.id)] = true;
                    }
                });
                if (page < Number(data.pages || 1)) return fetchPage(page + 1);
                holder.find('.owpm-variation-more').empty();
                button.prop('disabled', false).text(__( 'بستن تنوع‌ها', 'rado' ));
                return holder;
            });
            return fetchPage(1).fail((error) => {
                holder.find('.owpm-variation-more').html('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>');
                button.prop('disabled', false).text(__( 'تلاش دوباره', 'rado' ));
            });
        };

        const calculateAdjustedPrice = (price, operation, mode, amount, roundTo) => {
            const current = Number(normalizeNumber(price));
            if (!Number.isFinite(current)) return null;
            const delta = mode === 'percent' ? current * amount / 100 : amount;
            let next = operation === 'increase' ? current + delta : current - delta;
            next = Math.max(0, next);
            if (roundTo > 0) next = Math.round(next / roundTo) * roundTo;
            return Math.round(next * 1000000) / 1000000;
        };

        const previewRow = (row, settings) => {
            const regularInput = row.find('[data-field="regular_price"]');
            const saleInput = row.find('[data-field="sale_price"]');
            if (!regularInput.length) return { changed: false, error: false };

            const regularOriginal = String(regularInput.data('original') ?? regularInput.val() ?? '');
            const saleOriginal = String(saleInput.data('original') ?? saleInput.val() ?? '');
            let regularNext = regularOriginal;
            let saleNext = saleOriginal;
            if ((settings.target === 'regular_price' || settings.target === 'both') && normalizeNumber(regularOriginal) !== '') {
                regularNext = String(calculateAdjustedPrice(regularOriginal, settings.operation, settings.mode, settings.amount, settings.roundTo));
            }
            if ((settings.target === 'sale_price' || settings.target === 'both') && normalizeNumber(saleOriginal) !== '') {
                saleNext = String(calculateAdjustedPrice(saleOriginal, settings.operation, settings.mode, settings.amount, settings.roundTo));
            }

            if (normalizeNumber(saleNext) !== '' && normalizeNumber(regularNext) !== '' && Number(normalizeNumber(saleNext)) >= Number(normalizeNumber(regularNext))) {
                row.find('.owpm-row-state').removeClass('is-success').addClass('is-error').text(__( 'این ردیف اعمال نمی‌شود: قیمت ویژه باید کمتر از قیمت اصلی باشد.', 'rado' ));
                return { changed: false, error: true };
            }

            const changed = normalizeNumber(regularOriginal) !== normalizeNumber(regularNext) || normalizeNumber(saleOriginal) !== normalizeNumber(saleNext);
            if (!changed) {
                row.find('.owpm-row-state').removeClass('is-error is-success').text(__( 'بدون تغییر', 'rado' ));
                return { changed: false, error: false };
            }
            regularInput.val(regularNext);
            saleInput.val(saleNext);
            updatePriceBefore(regularInput);
            updatePriceBefore(saleInput);
            row.addClass('is-dirty is-bulk-preview');
            row.find('.owpm-row-state').removeClass('is-error').addClass('is-success').text(__( 'پیش‌نمایش — هنوز ذخیره نشده', 'rado' ));
            return { changed: true, error: false };
        };

        const loadPreviewVariations = () => {
            const queue = body.find('tr.owpm-product-row').filter(function () {
                return $(this).find('.owpm-toggle-variations').length > 0;
            }).toArray();
            const worker = () => {
                const element = queue.shift();
                if (!element) return Promise.resolve();
                return Promise.resolve(loadAllVariations($(element))).then(worker);
            };
            return Promise.all([worker(), worker()]);
        };

        const setPreviewLocked = (locked) => {
            $('.owpm-filters :input, .owpm-bulk-price-fields :input, .owpm-bulk-stock-fields :input').prop('disabled', locked);
            $('#owpm-products-pagination button').prop('disabled', locked);
            body.find('.owpm-input').prop('disabled', locked);
        };

        const clearBulkPreview = (reloadTable) => {
            bulkPreviewState = null;
            setPreviewLocked(false);
            $('#owpm-cancel-bulk-preview').prop('hidden', true).prop('disabled', false);
            $('#owpm-apply-bulk-price').prop('disabled', false).text(__( 'محاسبه و نمایش پیش‌نمایش', 'rado' ));
            $('#owpm-save-all').prop('disabled', true).text(__( 'ذخیره همه تغییرات', 'rado' ));
            $('#owpm-bulk-report').empty().prop('hidden', true);
            if (reloadTable) load(currentPage);
        };

        $('#owpm-apply-bulk-price').on('click', function () {
            const button = $(this);
            const feedback = $('#owpm-bulk-price-feedback');
            const amountRaw = String($('#owpm-price-amount').val() || '').trim();
            const amount = Number(normalizeNumber(amountRaw));
            if ($('.owpm-product-row.is-dirty').length) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'قبل از تغییر گروهی، تغییرات ذخیره‌نشده فعلی را ذخیره یا صفحه را دوباره بارگذاری کنید.', 'rado' ));
                return;
            }
            if (!activeFilters || JSON.stringify(readFilters()) !== JSON.stringify(activeFilters)) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'فیلترها تغییر کرده‌اند؛ ابتدا دکمه «نمایش محصولات» را بزنید تا دامنه دقیق عملیات مشخص شود.', 'rado' ));
                return;
            }
            if (!Number.isFinite(amount) || amount <= 0) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'مقدار افزایش یا کاهش باید عددی بزرگ‌تر از صفر باشد.', 'rado' ));
                $('#owpm-price-amount').trigger('focus');
                return;
            }
            const operation = $('#owpm-price-operation').val();
            const mode = $('#owpm-price-mode').val();
            const target = $('#owpm-price-target').val();
            const roundTo = Number($('#owpm-price-round').val() || 0);
            if (mode === 'percent' && operation === 'decrease' && amount > 100) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'کاهش درصدی نمی‌تواند بیشتر از ۱۰۰ درصد باشد.', 'rado' ));
                return;
            }
            if (!filteredTotal) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'هیچ محصولی مطابق فیلترهای فعلی وجود ندارد.', 'rado' ));
                return;
            }

            const runId = 'run-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 14);
            const request = Object.assign({}, activeFilters, {
                operation,
                mode,
                amount: amountRaw,
                target,
                round_to: roundTo,
                run_id: runId
            });
            button.prop('disabled', true).text(__( 'در حال آماده‌سازی پیش‌نمایش…', 'rado' ));
            feedback.removeClass('is-error is-success').text(__( 'دامنه محصولات مرحله‌ای ساخته می‌شود؛ هیچ قیمتی هنوز ذخیره نمی‌شود…', 'rado' ));

            const finishPreview = (validated) => {
                if (!Number(validated.total || 0)) {
                    button.prop('disabled', false).text(__( 'محاسبه و نمایش پیش‌نمایش', 'rado' ));
                    feedback.addClass('is-error').text(__( 'هیچ محصول یا تنوع دارای قیمت در دامنه فعلی پیدا نشد.', 'rado' ));
                    return;
                }
                request.job_id = Number(validated.job_id || request.job_id || 0);
                feedback.text(__( 'Dry Run کل گروه تمام شد؛ در حال نمایش قیمت‌های قبل و بعد صفحه جاری…', 'rado' ));
                loadPreviewVariations().then(() => {
                    const settings = { operation, mode, amount, target, roundTo };
                    let previewed = 0;
                    let previewErrors = 0;
                    body.find('.owpm-product-row').each(function () {
                        const result = previewRow($(this), settings);
                        if (result.changed) previewed += 1;
                        if (result.error) previewErrors += 1;
                    });
                    bulkPreviewState = {
                        request,
                        jobId: request.job_id,
                        total: Number(validated.product_total || filteredTotal),
                        targetTotal: Number(validated.total || 0),
                        ready: Number(validated.ready || 0),
                        errors: Number(validated.errors || 0),
                        unchanged: Number(validated.unchanged || 0)
                    };
                    setPreviewLocked(true);
                    button.text(__( 'Dry Run کامل شد', 'rado' ));
                    $('#owpm-cancel-bulk-preview').prop('hidden', false);
                    const readyCount = Number(validated.ready || 0);
                    $('#owpm-save-all').prop('disabled', readyCount === 0).text(readyCount > 0 ? (__( 'تأیید و اعمال', 'rado' ) + ' ' + fa(readyCount) + ' ' + __( 'تغییر معتبر', 'rado' )) : __( 'تغییر معتبری برای اعمال نیست', 'rado' ));
                    feedback.removeClass('is-error').addClass(readyCount > 0 ? 'is-success' : 'is-error').html(
                        '<strong>' + esc(__( 'Dry Run کل گروه کامل شد؛ هنوز هیچ قیمتی ذخیره نشده است.', 'rado' )) + '</strong> ' +
                        fa(validated.checked || validated.total) + ' ' + esc(__( 'هدف بررسی شد', 'rado' )) + '؛ ' +
                        fa(readyCount) + ' ' + esc(__( 'قابل اعمال', 'rado' )) + '، ' +
                        fa(validated.unchanged || 0) + ' ' + esc(__( 'بدون تغییر', 'rado' )) + '، ' +
                        fa(validated.errors || 0) + ' ' + esc(__( 'خطا', 'rado' )) + '. ' +
                        esc(__( 'نمونه‌های صفحه جاری داخل جدول با مقدار «قبل» نمایش داده شده‌اند و گزارش کامل پایین همین بخش قابل بررسی است.', 'rado' ))
                    );
                    loadReport(request.job_id, '#owpm-bulk-report', 1, '');
                }).catch((error) => {
                    button.prop('disabled', false).text(__( 'محاسبه و نمایش پیش‌نمایش', 'rado' ));
                    feedback.removeClass('is-success').addClass('is-error').text(__( 'ساخت پیش‌نمایش صفحه جاری کامل نشد:', 'rado' ) + ' ' + errorMessage(error));
                });
            };

            const validateLoop = (jobId, attempt) => {
                attempt = attempt || 0;
                const payload = Object.assign({}, request, { job_id: jobId });
                api('validate_bulk_price', payload).done((validated) => {
                    request.job_id = Number(validated.job_id || jobId || 0);
                    const progress = Number(validated.progress || 0);
                    feedback.removeClass('is-error is-success').html('<div class="owpm-bulk-progress"><strong>' + esc(__( 'Dry Run کل گروه؛ بدون ذخیره قیمت', 'rado' )) + '</strong><span>' + fa(validated.checked || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(validated.total || 0) + ' ' + esc(__( 'محصول/تنوع بررسی شد', 'rado' )) + ' — ' + fa(progress) + '٪</span></div>');
                    if (validated.validated) finishPreview(validated);
                    else setTimeout(() => validateLoop(request.job_id, 0), 20);
                }).fail((error) => {
                    if (attempt < 5 && retryableAjax(error)) {
                        feedback.html('<div class="owpm-loading-inline">' + esc(__( 'ارتباط موقتاً قطع شد؛ ادامه امن Dry Run…', 'rado' )) + ' (' + fa(attempt + 1) + '/5)</div>');
                        setTimeout(() => validateLoop(request.job_id || jobId, attempt + 1), retryDelay(attempt));
                    } else {
                        button.prop('disabled', false).text(__( 'محاسبه و نمایش پیش‌نمایش', 'rado' ));
                        feedback.removeClass('is-success').addClass('is-error').text(errorMessage(error));
                    }
                });
            };

            const prepareLoop = (jobId, attempt) => {
                attempt = attempt || 0;
                const payload = Object.assign({}, request, jobId ? { job_id: jobId } : {});
                api('prepare_bulk_price', payload).done((prepared) => {
                    request.job_id = Number(prepared.job_id || jobId || 0);
                    const progress = Number(prepared.progress || 0);
                    feedback.removeClass('is-error is-success').html('<div class="owpm-bulk-progress"><strong>' + esc(__( 'در حال ساخت دامنه امن تغییر قیمت', 'rado' )) + '</strong><span>' + fa(prepared.prepared_products || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(prepared.total || filteredTotal) + ' ' + esc(__( 'محصول بررسی شد', 'rado' )) + ' — ' + fa(progress) + '٪</span></div>');
                    if (prepared.prepared) validateLoop(request.job_id, 0);
                    else setTimeout(() => prepareLoop(request.job_id, 0), 20);
                }).fail((error) => {
                    if (attempt < 5 && retryableAjax(error)) {
                        feedback.html('<div class="owpm-loading-inline">' + esc(__( 'ارتباط موقتاً قطع شد؛ ادامه خودکار آماده‌سازی Keyset…', 'rado' )) + ' (' + fa(attempt + 1) + '/5)</div>');
                        setTimeout(() => prepareLoop(request.job_id || jobId, attempt + 1), retryDelay(attempt));
                    } else {
                        button.prop('disabled', false).text(__( 'محاسبه و نمایش پیش‌نمایش', 'rado' ));
                        feedback.removeClass('is-success').addClass('is-error').text(errorMessage(error));
                    }
                });
            };
            prepareLoop(0, 0);
        });

        runBulkApply = () => {
            if (!bulkPreviewState) return;
            const feedback = $('#owpm-bulk-price-feedback');
            const state = bulkPreviewState;
            if (!window.confirm(__( 'Dry Run کامل شده است. با تأیید شما فقط تغییرات معتبر ذخیره می‌شوند. قابل اعمال:', 'rado' ) + ' ' + fa(state.ready) + ' — ' + __( 'خطا:', 'rado' ) + ' ' + fa(state.errors) + ' — ' + __( 'بدون تغییر:', 'rado' ) + ' ' + fa(state.unchanged))) return;

            const saveButton = $('#owpm-save-all').prop('disabled', true);
            $('#owpm-cancel-bulk-preview').prop('disabled', true);
            const errorItems = [];

            const finish = (failedMessage, lastData) => {
                if (failedMessage) {
                    saveButton.text(__( 'ادامه از تاریخچه عملیات', 'rado' ));
                    feedback.removeClass('is-success').addClass('is-error').html('<strong>' + esc(__( 'ارتباط عملیات متوقف شد، اما Job ذخیره است.', 'rado' )) + '</strong> ' + esc(failedMessage) + '<br>' + esc(__( 'از بخش تاریخچه عملیات می‌توانید بدون اجرای دوباره قیمت‌های قبلی، همین Job را ادامه دهید.', 'rado' )));
                    return;
                }
                const data = lastData || {};
                const errorHtml = errorItems.length ? '<div class="owpm-bulk-errors">' + errorItems.map(esc).join('<br>') + '</div>' : '';
                feedback.toggleClass('is-error', Number(data.failed || 0) > 0).toggleClass('is-success', Number(data.failed || 0) === 0)
                    .html('<strong>' + esc(__( 'تغییر گروهی کامل شد.', 'rado' )) + '</strong> ' + fa(data.changed || 0) + ' ' + esc(__( 'قیمت ذخیره شد', 'rado' )) + (Number(data.skipped || 0) ? '، ' + fa(data.skipped) + ' ' + esc(__( 'مورد بدون تغییر/رد شد', 'rado' )) : '') + (Number(data.failed || 0) ? '، ' + fa(data.failed) + ' ' + esc(__( 'خطا', 'rado' )) : '') + '.' + errorHtml);
                clearBulkPreview(false);
                load(currentPage);
            };

            const runBatch = (attempt) => {
                attempt = attempt || 0;
                api('bulk_price', Object.assign({}, state.request, { job_id: state.jobId, confirmed: 1 })).done((data) => {
                    (data.errors || []).forEach((message) => { if (errorItems.length < 20) errorItems.push(message); });
                    const processed = Number(data.processed_total || 0);
                    saveButton.text(__( 'در حال اعمال…', 'rado' ) + ' ' + fa(processed) + ' ' + __( 'از', 'rado' ) + ' ' + fa(state.targetTotal));
                    feedback.removeClass('is-error is-success').html('<div class="owpm-bulk-progress"><strong>' + esc(__( 'در حال ذخیره Job تغییر قیمت', 'rado' )) + '</strong><span>' + fa(processed) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(state.targetTotal) + ' ' + esc(__( 'محصول یا تنوع نهایی شد؛ Job قابل ادامه است.', 'rado' )) + '</span></div>');
                    if (data.done) finish('', data);
                    else setTimeout(() => runBatch(0), 20);
                }).fail((error) => {
                    if (attempt < 5 && retryableAjax(error)) {
                        feedback.html('<div class="owpm-loading-inline">' + esc(__( 'ارتباط موقتاً قطع شد؛ تلاش مجدد امن برای Job…', 'rado' )) + ' (' + fa(attempt + 1) + '/5)</div>');
                        setTimeout(() => runBatch(attempt + 1), retryDelay(attempt));
                    } else finish(errorMessage(error));
                });
            };
            runBatch(0);
        };

        $('#owpm-cancel-bulk-preview').on('click', function () {
            const jobId = bulkPreviewState ? Number(bulkPreviewState.jobId || 0) : 0;
            const finishCancel = () => {
                $('#owpm-bulk-price-feedback').removeClass('is-error is-success').text(__( 'پیش‌نمایش لغو شد؛ هیچ قیمتی ذخیره نشده است.', 'rado' ));
                clearBulkPreview(true);
            };
            if (jobId) api('cancel_bulk_price', { job_id: jobId }).always(finishCancel);
            else finishCancel();
        });


        let bulkStockState = null;

        const clearBulkStockPreview = (reloadTable) => {
            bulkStockState = null;
            setPreviewLocked(false);
            $('#owpm-apply-bulk-stock').prop('disabled', false).text(__( 'بررسی و نمایش پیش‌نمایش', 'rado' ));
            $('#owpm-confirm-bulk-stock, #owpm-cancel-bulk-stock').prop('hidden', true).prop('disabled', false);
            $('#owpm-bulk-stock-report').empty().prop('hidden', true);
            if (reloadTable) load(currentPage);
        };

        $('#owpm-apply-bulk-stock').on('click', function () {
            const button = $(this);
            const feedback = $('#owpm-bulk-stock-feedback');
            if ($('.owpm-product-row.is-dirty').length || bulkPreviewState) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'ابتدا تغییرات ذخیره‌نشده یا پیش‌نمایش قیمت را تکمیل/لغو کنید.', 'rado' ));
                return;
            }
            if (!activeFilters || JSON.stringify(readFilters()) !== JSON.stringify(activeFilters)) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'فیلترها تغییر کرده‌اند؛ ابتدا «نمایش محصولات» را بزنید تا دامنه عملیات مشخص شود.', 'rado' ));
                return;
            }
            if (!filteredTotal) {
                feedback.removeClass('is-success').addClass('is-error').text(__( 'هیچ محصولی مطابق فیلترهای فعلی وجود ندارد.', 'rado' ));
                return;
            }
            const targetStatus = $('#owpm-stock-operation').val();
            const runId = 'stock-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 14);
            const request = Object.assign({}, activeFilters, { target_status: targetStatus, run_id: runId });
            button.prop('disabled', true).text(__( 'در حال آماده‌سازی…', 'rado' ));
            feedback.removeClass('is-error is-success').text(__( 'دامنه محصولات مرحله‌ای ساخته می‌شود؛ هنوز وضعیت موجودی هیچ محصولی تغییر نمی‌کند…', 'rado' ));

            const finishPreview = (validated) => {
                request.job_id = Number(validated.job_id || request.job_id || 0);
                bulkStockState = {
                    request,
                    jobId: request.job_id,
                    total: Number(validated.total || 0),
                    productTotal: Number(validated.product_total || filteredTotal),
                    ready: Number(validated.ready || 0),
                    errors: Number(validated.errors || 0),
                    unchanged: Number(validated.unchanged || 0)
                };
                setPreviewLocked(true);
                button.text(__( 'Dry Run کامل شد', 'rado' ));
                $('#owpm-cancel-bulk-stock').prop('hidden', false);
                $('#owpm-confirm-bulk-stock').prop('hidden', false).prop('disabled', bulkStockState.ready === 0)
                    .text(bulkStockState.ready > 0 ? (__( 'تأیید و اعمال', 'rado' ) + ' ' + fa(bulkStockState.ready) + ' ' + __( 'تغییر موجودی', 'rado' )) : __( 'تغییر معتبری برای اعمال نیست', 'rado' ));
                feedback.removeClass('is-error').addClass(bulkStockState.ready > 0 ? 'is-success' : 'is-error').html(
                    '<strong>' + esc(__( 'Dry Run موجودی کامل شد؛ هنوز چیزی ذخیره نشده است.', 'rado' )) + '</strong> ' +
                    fa(validated.checked || validated.total || 0) + ' ' + esc(__( 'هدف بررسی شد', 'rado' )) + '؛ ' +
                    fa(bulkStockState.ready) + ' ' + esc(__( 'قابل اعمال', 'rado' )) + '، ' +
                    fa(bulkStockState.unchanged) + ' ' + esc(__( 'بدون تغییر', 'rado' )) + '، ' +
                    fa(bulkStockState.errors) + ' ' + esc(__( 'خطا', 'rado' )) + '. ' +
                    esc(__( 'تعداد موجودی عددی تغییر نمی‌کند.', 'rado' ))
                );
                loadReport(request.job_id, '#owpm-bulk-stock-report', 1, '');
            };

            const validateLoop = (jobId, attempt) => {
                attempt = attempt || 0;
                const payload = Object.assign({}, request, { job_id: jobId });
                api('validate_bulk_stock', payload).done((validated) => {
                    request.job_id = Number(validated.job_id || jobId || 0);
                    feedback.html('<div class="owpm-bulk-progress"><strong>' + esc(__( 'Dry Run وضعیت موجودی', 'rado' )) + '</strong><span>' + fa(validated.checked || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(validated.total || 0) + ' — ' + fa(validated.progress || 0) + '٪</span></div>');
                    if (validated.validated) finishPreview(validated);
                    else setTimeout(() => validateLoop(request.job_id, 0), 25);
                }).fail((error) => {
                    if (attempt < 5 && retryableAjax(error)) setTimeout(() => validateLoop(request.job_id || jobId, attempt + 1), retryDelay(attempt));
                    else { button.prop('disabled', false).text(__( 'بررسی و نمایش پیش‌نمایش', 'rado' )); feedback.removeClass('is-success').addClass('is-error').text(errorMessage(error)); }
                });
            };

            const prepareLoop = (jobId, attempt) => {
                attempt = attempt || 0;
                const payload = Object.assign({}, request, jobId ? { job_id: jobId } : {});
                api('prepare_bulk_stock', payload).done((prepared) => {
                    request.job_id = Number(prepared.job_id || jobId || 0);
                    feedback.html('<div class="owpm-bulk-progress"><strong>' + esc(__( 'در حال ساخت دامنه تغییر موجودی', 'rado' )) + '</strong><span>' + fa(prepared.prepared_products || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(prepared.total || filteredTotal) + ' — ' + fa(prepared.progress || 0) + '٪</span></div>');
                    if (prepared.prepared) validateLoop(request.job_id, 0);
                    else setTimeout(() => prepareLoop(request.job_id, 0), 25);
                }).fail((error) => {
                    if (attempt < 5 && retryableAjax(error)) setTimeout(() => prepareLoop(request.job_id || jobId, attempt + 1), retryDelay(attempt));
                    else { button.prop('disabled', false).text(__( 'بررسی و نمایش پیش‌نمایش', 'rado' )); feedback.removeClass('is-success').addClass('is-error').text(errorMessage(error)); }
                });
            };
            prepareLoop(0, 0);
        });

        $('#owpm-confirm-bulk-stock').on('click', function () {
            if (!bulkStockState) return;
            const state = bulkStockState;
            const feedback = $('#owpm-bulk-stock-feedback');
            const button = $(this);
            const label = state.request.target_status === 'instock' ? __( 'موجود', 'rado' ) : __( 'ناموجود', 'rado' );
            if (!window.confirm(__( 'وضعیت موجودی تمام موارد قابل اعمال به این مقدار تغییر کند؟', 'rado' ) + ' «' + label + '» — ' + fa(state.ready) + ' ' + __( 'مورد', 'rado' ))) return;
            button.prop('disabled', true);
            $('#owpm-cancel-bulk-stock').prop('disabled', true);
            const errors = [];
            const runBatch = (attempt) => {
                attempt = attempt || 0;
                api('bulk_stock', Object.assign({}, state.request, { job_id: state.jobId, confirmed: 1 })).done((data) => {
                    (data.errors || []).forEach((message) => { if (errors.length < 20) errors.push(message); });
                    button.text(__( 'در حال اعمال…', 'rado' ) + ' ' + fa(data.processed_total || 0) + ' / ' + fa(data.total || state.total));
                    feedback.html('<div class="owpm-bulk-progress"><strong>' + esc(__( 'در حال ذخیره وضعیت موجودی', 'rado' )) + '</strong><span>' + fa(data.processed_total || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(data.total || state.total) + ' — ' + fa(data.progress || 0) + '٪</span></div>');
                    if (data.done) {
                        const errorHtml = errors.length ? '<div class="owpm-bulk-errors">' + errors.map(esc).join('<br>') + '</div>' : '';
                        feedback.toggleClass('is-error', Number(data.failed || 0) > 0).toggleClass('is-success', Number(data.failed || 0) === 0)
                            .html('<strong>' + esc(__( 'تغییر گروهی موجودی کامل شد.', 'rado' )) + '</strong> ' + fa(data.changed || 0) + ' ' + esc(__( 'مورد بروزرسانی شد', 'rado' )) + (Number(data.skipped || 0) ? '، ' + fa(data.skipped) + ' ' + esc(__( 'بدون تغییر', 'rado' )) : '') + (Number(data.failed || 0) ? '، ' + fa(data.failed) + ' ' + esc(__( 'خطا', 'rado' )) : '') + '.' + errorHtml);
                        clearBulkStockPreview(false);
                        load(currentPage);
                    } else setTimeout(() => runBatch(0), 25);
                }).fail((error) => {
                    if (attempt < 5 && retryableAjax(error)) setTimeout(() => runBatch(attempt + 1), retryDelay(attempt));
                    else {
                        button.text(__( 'ادامه از تاریخچه عملیات', 'rado' ));
                        feedback.removeClass('is-success').addClass('is-error').text(__( 'ارتباط متوقف شد؛ Job ذخیره شده و از تاریخچه عملیات قابل ادامه است. ', 'rado' ) + errorMessage(error));
                    }
                });
            };
            runBatch(0);
        });

        $('#owpm-cancel-bulk-stock').on('click', function () {
            const jobId = bulkStockState ? Number(bulkStockState.jobId || 0) : 0;
            const finishCancel = () => {
                $('#owpm-bulk-stock-feedback').removeClass('is-error is-success').text(__( 'پیش‌نمایش موجودی لغو شد؛ هیچ تغییری ذخیره نشده است.', 'rado' ));
                clearBulkStockPreview(false);
            };
            if (jobId) api('cancel_bulk_stock', { job_id: jobId }).always(finishCancel); else finishCancel();
        });

        body.on('click', '.owpm-toggle-variations', function () {
            const button = $(this);
            const parentRow = button.closest('tr');
            const parentId = button.data('parent');
            const existing = body.find('.owpm-variation-holder[data-parent="' + parentId + '"]');
            if (existing.length) {
                existing.toggle();
                button.text(existing.is(':visible') ? __( 'بستن تنوع‌ها', 'rado' ) : __( 'نمایش تنوع‌ها', 'rado' ));
                return;
            }
            loadAllVariations(parentRow);
        });

        load(1);
    }

    function progressMarkup(job, text) {
        const percent = Math.min(100, Math.max(0, Number(job.progress) || 0));
        const analyzing = job.type === 'import' && ['analyzing', 'analyzed'].includes(job.status);
        return '<div class="owpm-job-head"><strong>' + esc(text || job.status_label) + '</strong><span>' + fa(percent) + '٪</span></div>' +
            '<div class="owpm-progress" role="progressbar" aria-label="' + esc(text || job.status_label || '') + '" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + percent + '"><span style="width:' + percent + '%"></span></div>' +
            '<div class="owpm-job-stats"><span>' + esc(analyzing ? __( 'قابل بروزرسانی:', 'rado' ) : __( 'بروزرسانی‌شده:', 'rado' )) + ' <b>' + fa(analyzing ? job.ready : (job.succeeded ?? job.applied)) + '</b></span><span>' + esc(__( 'خطا:', 'rado' )) + ' <b>' + fa(job.errors ?? job.failed) + '</b></span><span>' + esc(__( 'بدون تغییر:', 'rado' )) + ' <b>' + fa(job.unchanged ?? job.skipped) + '</b></span></div>';
    }

    function setImportStep(step) {
        $('.owpm-import-steps li').each(function (index) {
            $(this).toggleClass('is-active', index === step).toggleClass('is-done', index < step);
            if (index === step) $(this).attr('aria-current', 'step'); else $(this).removeAttr('aria-current');
        });
    }

    function loadReport(jobId, target, page, status) {
        const box = $(target).prop('hidden', false).addClass('owpm-report');
        box.attr('aria-busy', 'true');
        api('job_details', { job_id: jobId, page: page || 1, item_status: status || '' }).done((data) => {
            box.data('job', jobId).html(detailsHtml(data));
        }).fail((error) => box.append('<p class="owpm-error">' + esc(errorMessage(error)) + '</p>'))
            .always(() => box.attr('aria-busy', 'false'));
    }

    function initCsv() {
        const exportForm = $('#owpm-export-form');
        if (exportForm.length) {
            exportForm.on('submit', function (event) {
                event.preventDefault();
                const button = exportForm.find('[type="submit"]').prop('disabled', true);
				const progress = $('#owpm-export-progress').prop('hidden', false).html('<div class="owpm-loading">' + esc(__( 'در حال آماده‌سازی خروجی…', 'rado' )) + '</div>');
				const data = {};
				exportForm.serializeArray().forEach((item) => {
					if (item.name === 'fields[]') {
						data.fields = data.fields || [];
						data.fields.push(item.value);
					} else data[item.name] = item.value;
				});
				api('start_export', data).done((result) => {
                    const run = (job) => {
                        const fileType = /\.xlsx$/i.test(job.file_name || '') ? 'Excel' : 'CSV';
                        progress.html(progressMarkup(job, __( 'در حال ساخت فایل', 'rado' ) + ' ' + fileType));
                        if (job.status === 'completed') {
                            progress.append('<a class="button button-primary button-hero" href="' + esc(job.download_url) + '">' + esc(__( 'دریافت فایل', 'rado' )) + ' ' + fileType + '</a>');
                            button.prop('disabled', false);
                            return;
                        }
                        api('process_export', { job_id: job.id }).done((next) => setTimeout(() => run(next.job), 80)).fail((error) => { progress.append('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>'); button.prop('disabled', false); });
                    };
                    run(result.job);
                }).fail((error) => { progress.html('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>'); button.prop('disabled', false); });
            });
        }

        const file = $('#owpm-import-file');
        const upload = $('.owpm-upload');
        let importBusy = false;
        const selectFile = () => {
            const selected = file[0] && file[0].files[0];
            const valid = selected && /\.(xlsx|csv)$/i.test(selected.name) && selected.size <= 50 * 1024 * 1024;
            file[0] && file[0].setCustomValidity(selected && !valid ? __( 'فقط XLSX یا CSV تا ۵۰ مگابایت مجاز است.', 'rado' ) : '');
            $('#owpm-selected-file').text(selected ? selected.name + ' · ' + fa(Math.ceil(selected.size / 1024)) + ' KB' : '').toggleClass('owpm-error', !!selected && !valid);
            $('#owpm-import-preview').empty().prop('hidden', true);
            upload.toggleClass('has-file', !!valid);
        };
        file.on('change', selectFile);
        upload.on('dragenter dragover', function (event) { event.preventDefault(); if (!importBusy) upload.addClass('is-dragover'); });
        upload.on('dragleave dragend', () => upload.removeClass('is-dragover'));
        upload.on('drop', function (event) {
            event.preventDefault(); upload.removeClass('is-dragover');
            if (importBusy || file.prop('disabled')) return;
            const files = event.originalEvent.dataTransfer.files;
            if (files.length !== 1) { $('#owpm-selected-file').text(__( 'هر بار یک فایل انتخاب کنید.', 'rado' )).addClass('owpm-error'); return; }
            file[0].files = files; selectFile();
        });
        $('#owpm-import-form').on('submit', function (event) {
            event.preventDefault();
            if (importBusy || !this.reportValidity()) return;
            const form = $(this);
            const data = new FormData(this);
            const button = form.find('[type="submit"]');
            importBusy = true;
            button.prop('disabled', true); file.prop('disabled', true);
            $('#owpm-import-preview').empty().prop('hidden', true);
            const progress = $('#owpm-import-progress').prop('hidden', false);
            setImportStep(0);
            progress.html('<div class="owpm-loading">' + esc(__( 'در حال آپلود فایل…', 'rado' )) + '</div>');
            api('start_import', data, { xhr: function () {
                const xhr = $.ajaxSettings.xhr();
                if (xhr.upload) xhr.upload.addEventListener('progress', function (e) {
                    if (e.lengthComputable) progress.html(progressMarkup({ progress: Math.round(e.loaded / e.total * 100) }, e.loaded === e.total ? __( 'آپلود انجام شد؛ در حال خواندن فایل…', 'rado' ) : __( 'در حال آپلود فایل…', 'rado' )));
                });
                return xhr;
            } }).done((result) => analyzeLoop(result.job, progress, button, '#owpm-import-preview'))
                .fail((error) => { progress.html('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>'); button.prop('disabled', false); file.prop('disabled', false); })
                .always(() => { importBusy = false; });
        });

        $(document).on('click', '.owpm-confirm-import', function () {
            if (!window.confirm(OWPM_DATA.i18n.confirmImport)) return;
            const report = $(this).closest('.owpm-report');
            const jobId = report.data('job');
            const progress = $('<div class="owpm-job-box" aria-live="polite"></div>').insertBefore(report);
            report.find('button, select').prop('disabled', true);
            $('#owpm-import-form :input').prop('disabled', true);
            applyLoop({ id: jobId, status: 'analyzed' }, progress, report);
        });
        $(document).on('click', '.owpm-report-page', function () {
            const report = $(this).closest('.owpm-report');
            loadReport(report.data('job'), report, $(this).data('page'), report.find('.owpm-report-filter').val());
        });
        $(document).on('change', '.owpm-report-filter', function () {
            const report = $(this).closest('.owpm-report');
            loadReport(report.data('job'), report, 1, $(this).val());
        });
    }

    function analyzeLoop(job, progress, button, target) {
        setImportStep(job.status === 'analyzed' ? 2 : 1);
        progress.html(progressMarkup(job, job.status === 'analyzed' ? __( 'بررسی فایل تمام شد؛ هنوز تغییری اعمال نشده است.', 'rado' ) : __( 'در حال بررسی ردیف‌های فایل…', 'rado' )));
        if (job.status === 'analyzed') {
            button && button.prop('disabled', false);
            $('#owpm-import-file').prop('disabled', false);
            loadReport(job.id, target || $('<div>').insertAfter(progress));
            return;
        }
        api('analyze_import', { job_id: job.id }).done((data) => setTimeout(() => analyzeLoop(data.job, progress, button, target), 60)).fail((error) => {
            progress.append('<div class="owpm-error">' + esc(errorMessage(error)) + ' ' + esc(__( 'از تاریخچه عملیات می‌توانید ادامه دهید.', 'rado' )) + '</div>');
            button && button.prop('disabled', false); $('#owpm-import-file').prop('disabled', false);
        });
    }

    function applyLoop(job, progress, target) {
        setImportStep(job.status === 'completed' ? 3 : 2);
        progress.html(progressMarkup(job, job.status === 'completed' ? __( 'پردازش تمام شد؛ نتیجه هر ردیف را بررسی کنید.', 'rado' ) : __( 'در حال اعمال تغییرات تأییدشده…', 'rado' )));
        if (job.status === 'completed') {
            $('#owpm-import-form :input').prop('disabled', false);
            loadReport(job.id, target || $('<div>').insertAfter(progress));
            return;
        }
        api('apply_import', { job_id: job.id }).done((data) => setTimeout(() => applyLoop(data.job, progress, target), 70)).fail((error) => {
            progress.append('<div class="owpm-error">' + esc(errorMessage(error)) + ' ' + esc(__( 'برای ادامه همین عملیات از تاریخچه استفاده کنید.', 'rado' )) + '</div>');
            $('#owpm-import-form :input').prop('disabled', false);
        });
    }

    function rollbackLoop(jobId, row) {
        const actionCell = row.find('.owpm-actions').html('<span class="owpm-spinner">' + esc(__( 'در حال بازگردانی…', 'rado' )) + '</span>');
        const run = () => api('rollback', { job_id: jobId }).done((data) => {
            if (data.job.status === 'rolled_back') {
                row.find('.owpm-status').attr('class', 'owpm-status owpm-status-rolled_back').text(data.job.status_label);
                actionCell.html('<button class="button owpm-job-details" type="button">' + esc(__( 'جزئیات', 'rado' )) + '</button>');
            } else setTimeout(run, 80);
        }).fail((error) => actionCell.html('<span class="owpm-error">' + esc(errorMessage(error)) + '</span>'));
        run();
    }

    function detailsHtml(data) {
        const job = data.job;
        const bulkReview = ['bulk_price', 'bulk_stock'].includes(job.type) && job.status === 'review';
        const analyzed = job.status === 'analyzed' || bulkReview;
        const labels = { queued: __( 'در انتظار Dry Run', 'rado' ), ready: __( 'قابل اعمال', 'rado' ), processing: __( 'در حال پردازش', 'rado' ), applied: __( 'بروزرسانی شد', 'rado' ), error: __( 'خطا', 'rado' ), skipped: __( 'بدون تغییر', 'rado' ), rolled_back: __( 'بازگردانی شد', 'rado' ), rollback_error: __( 'خطای بازگردانی', 'rado' ) };
        const pg = data.pagination || { page: 1, pages: 1, total: data.items.length, status: '' };
        let html = '<h3>' + esc(bulkReview ? __( 'پیش‌نمایش Dry Run کل گروه', 'rado' ) : (analyzed ? __( 'پیش‌نمایش تغییرات', 'rado' ) : __( 'گزارش عملیات', 'rado' ))) + '</h3>';
        html += '<p class="owpm-checked-count"><b>' + fa(job.checked) + '</b> ' + esc(__( 'محصول / ردیف بررسی شد', 'rado' )) + '</p>';
        html += '<div class="owpm-summary-cards"><span><b>' + fa(analyzed ? job.ready : job.applied) + '</b> ' + esc(analyzed ? __( 'قابل بروزرسانی', 'rado' ) : __( 'بروزرسانی شد', 'rado' )) + '</span><span><b>' + fa(job.unchanged) + '</b> ' + esc(__( 'بدون تغییر', 'rado' )) + '</span><span><b>' + fa(job.errors) + '</b> ' + esc(__( 'خطا', 'rado' )) + '</span></div>';
        html += '<label class="owpm-report-filter-label">' + esc(__( 'نمایش ردیف‌ها:', 'rado' )) + ' <select class="owpm-report-filter"><option value="">' + esc(__( 'همه نتایج', 'rado' )) + '</option>';
        Object.keys(labels).forEach((status) => { html += '<option value="' + status + '"' + (pg.status === status ? ' selected' : '') + '>' + esc(labels[status]) + '</option>'; });
        html += '</select></label><div class="owpm-table-scroll"><table class="widefat striped"><thead><tr><th>' + esc(__( 'ردیف فایل', 'rado' )) + '</th><th>' + esc(__( 'محصول', 'rado' )) + '</th><th>' + esc(__( 'وضعیت و جزئیات', 'rado' )) + '</th></tr></thead><tbody>';
        data.items.forEach((item) => {
            const formatReportValue = (field, value) => { if (field === 'stock_status') return OWPM_DATA.stockLabels[value] || value || '—'; return value === '' ? __( 'خالی', 'rado' ) : (value ?? '—'); };
            const changes = Object.keys(item.new || {}).filter((key) => !key.startsWith('_rado_')).map((field) => '<span class="owpm-change"><b>' + esc(OWPM_DATA.fieldLabels[field] || field) + '</b>: <del>' + esc(formatReportValue(field, item.old[field])) + '</del> ← <strong>' + esc(formatReportValue(field, item.new[field])) + '</strong></span>').join('');
            html += '<tr><td>' + fa(item.row_number) + '</td><td>' + esc(item.product) + (item.product_id ? '<small class="owpm-report-id">#' + fa(item.product_id) + '</small>' : '') + '</td><td><span class="owpm-item-' + esc(item.status) + '">' + esc(labels[item.status] || item.status) + '</span>' + (item.message ? '<p class="owpm-row-message">' + esc(item.message) + '</p>' : '') + changes + '</td></tr>';
        });
        if (!data.items.length) html += '<tr><td colspan="3">' + esc(__( 'ردیفی با این وضعیت وجود ندارد.', 'rado' )) + '</td></tr>';
        html += '</tbody></table></div><div class="owpm-report-pagination">';
        html += '<button type="button" class="button owpm-report-page" data-page="' + (pg.page - 1) + '"' + (pg.page <= 1 ? ' disabled' : '') + '>' + esc(__( 'قبلی', 'rado' )) + '</button><span>' + fa(pg.page) + ' / ' + fa(pg.pages) + ' · ' + fa(pg.total) + ' ' + esc(__( 'ردیف', 'rado' )) + '</span><button type="button" class="button owpm-report-page" data-page="' + (pg.page + 1) + '"' + (pg.page >= pg.pages ? ' disabled' : '') + '>' + esc(__( 'بعدی', 'rado' )) + '</button></div>';
        if (job.type === 'import' && analyzed && job.ready > 0) html += '<div class="owpm-confirm-panel"><p>' + esc(__( 'فقط ردیف‌های قابل بروزرسانی اعمال می‌شوند. مقادیر بالا را بررسی و سپس تأیید کنید.', 'rado' )) + '</p><button type="button" class="button button-primary button-hero owpm-confirm-import">' + esc(__( 'تأیید نهایی و اعمال', 'rado' )) + ' ' + fa(job.ready) + ' ' + esc(__( 'تغییر', 'rado' )) + '</button></div>';
        if (analyzed && !job.ready) html += '<p class="owpm-safety-note">' + esc(__( 'هیچ ردیف قابل بروزرسانی وجود ندارد. جزئیات ردیف‌های بدون تغییر و خطادار را بررسی کنید.', 'rado' )) + '</p>';
        return html;
    }

    function initHistory() {
        const table = $('.owpm-history-table');
        table.on('click', '.owpm-job-details', function () {
            const row = $(this).closest('tr');
            const detail = row.next('.owpm-detail-row');
            if (!detail.prop('hidden')) { detail.prop('hidden', true); return; }
            detail.prop('hidden', false).find('.owpm-detail-content').html('<div class="owpm-loading">' + esc(OWPM_DATA.i18n.loading) + '</div>');
            loadReport(row.data('job-id'), detail.find('.owpm-detail-content'));
        });
        table.on('click', '.owpm-rollback', function () {
            if (!window.confirm(OWPM_DATA.i18n.confirmRollback)) return;
            const row = $(this).closest('tr');
            rollbackLoop(row.data('job-id'), row);
        });
        table.on('click', '.owpm-resume-job', function () {
            const row = $(this).closest('tr');
            const status = $(this).data('status');
            const type = $(this).data('type') || 'import';
            const jobId = row.data('job-id');
            const detail = row.next('.owpm-detail-row').prop('hidden', false);
            const box = detail.find('.owpm-detail-content');
            if (type === 'bulk_price' || type === 'bulk_stock') {
                const isStock = type === 'bulk_stock';
                const applyAction = isStock ? 'bulk_stock' : 'bulk_price';
                const validateAction = isStock ? 'validate_bulk_stock' : 'validate_bulk_price';
                const prepareAction = isStock ? 'prepare_bulk_stock' : 'prepare_bulk_price';
                let progress = $('<div class="owpm-job-box"></div>').insertBefore(box);
                const setRowStatus = (nextStatus, label) => row.find('.owpm-status').attr('class', 'owpm-status owpm-status-' + nextStatus).text(label || nextStatus);
                api('job_details', { job_id: jobId }).done((details) => {
                    const req = Object.assign({}, details.job.bulk_request || {}, { job_id: jobId });

                    const showReview = () => api('job_details', { job_id: jobId }).done((reviewData) => {
                        progress.remove();
                        box.addClass('owpm-report').data('job', jobId).html(detailsHtml(reviewData));
                        if (Number(reviewData.job.ready || 0) > 0) {
                            box.append('<div class="owpm-confirm-panel"><p>' + esc(__( 'Dry Run کامل است. فقط موارد «قابل اعمال» ذخیره می‌شوند.', 'rado' )) + '</p><button type="button" class="button button-primary button-hero owpm-history-confirm-bulk">' + esc(__( 'تأیید و اعمال', 'rado' )) + ' ' + fa(reviewData.job.ready) + ' ' + esc(__( 'تغییر معتبر', 'rado' )) + '</button></div>');
                        }
                        setRowStatus('review', reviewData.job.status_label);
                    }).fail((error) => progress.html('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>'));

                    const runApply = (attempt) => {
                        attempt = attempt || 0;
                        api(applyAction, Object.assign({}, req, { confirmed: 1 })).done((data) => {
                            progress.html('<div class="owpm-bulk-progress"><strong>' + esc(__( isStock ? 'در حال ادامه Job تغییر موجودی' : 'در حال ادامه Job تغییر قیمت', 'rado' )) + '</strong><span>' + fa(data.processed_total || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(data.total || 0) + ' — ' + fa(data.progress || 0) + '٪</span></div>');
                            setRowStatus(data.done ? 'completed' : 'applying', data.done ? __( 'تکمیل‌شده', 'rado' ) : __( 'در حال بروزرسانی', 'rado' ));
                            if (data.done) {
                                row.find('.owpm-resume-job').remove();
                                progress.remove();
                                loadReport(jobId, box);
                            } else setTimeout(() => runApply(0), 40);
                        }).fail((error) => {
                            if (attempt < 5 && retryableAjax(error)) setTimeout(() => runApply(attempt + 1), retryDelay(attempt));
                            else progress.append('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>');
                        });
                    };

                    const runValidate = (attempt) => {
                        attempt = attempt || 0;
                        api(validateAction, req).done((data) => {
                            progress.html('<div class="owpm-bulk-progress"><strong>' + esc(__( 'در حال Dry Run کل گروه', 'rado' )) + '</strong><span>' + fa(data.checked || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(data.total || 0) + ' — ' + fa(data.progress || 0) + '٪</span></div>');
                            setRowStatus(data.validated ? 'review' : 'validating', data.validated ? __( 'آماده بررسی و تأیید', 'rado' ) : __( 'در حال Dry Run کل گروه', 'rado' ));
                            if (data.validated) showReview();
                            else setTimeout(() => runValidate(0), 40);
                        }).fail((error) => {
                            if (attempt < 5 && retryableAjax(error)) setTimeout(() => runValidate(attempt + 1), retryDelay(attempt));
                            else progress.append('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>');
                        });
                    };

                    const runPrepare = (attempt) => {
                        attempt = attempt || 0;
                        api(prepareAction, req).done((data) => {
                            progress.html('<div class="owpm-bulk-progress"><strong>' + esc(__( isStock ? 'در حال تکمیل دامنه تغییر موجودی' : 'در حال تکمیل دامنه تغییر قیمت', 'rado' )) + '</strong><span>' + fa(data.prepared_products || 0) + ' ' + esc(__( 'از', 'rado' )) + ' ' + fa(data.total || 0) + ' — ' + fa(data.progress || 0) + '٪</span></div>');
                            if (data.prepared) runValidate(0); else setTimeout(() => runPrepare(0), 40);
                        }).fail((error) => {
                            if (attempt < 5 && retryableAjax(error)) setTimeout(() => runPrepare(attempt + 1), retryDelay(attempt));
                            else progress.append('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>');
                        });
                    };

                    box.off('click.owpmBulkHistory').on('click.owpmBulkHistory', '.owpm-history-confirm-bulk', function () {
                        if (!window.confirm(__( 'Dry Run را بررسی کرده‌اید؟ تغییرات معتبر ذخیره شوند؟', 'rado' ))) return;
                        $(this).prop('disabled', true);
                        box.removeClass('owpm-report').empty();
                        progress = $('<div class="owpm-job-box"></div>').insertBefore(box);
                        runApply(0);
                    });

                    if (status === 'applying') runApply(0);
                    else if (status === 'preparing') runPrepare(0);
                    else if (status === 'prepared' || status === 'validating') runValidate(0);
                    else if (status === 'review') showReview();
                }).fail((error) => box.html('<div class="owpm-error">' + esc(errorMessage(error)) + '</div>'));
                return;
            }
            if (status === 'analyzing') analyzeLoop({ id: jobId, status }, box);
            else if (status === 'analyzed') loadReport(jobId, box);
            else if (status === 'applying') applyLoop({ id: jobId, status }, $('<div class="owpm-job-box"></div>').insertBefore(box), box);
        });
    }

    $(function () {
        initColumns();
        initProducts();
        initCsv();
        initHistory();
    });
})(jQuery);
