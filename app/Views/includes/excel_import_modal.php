<?php
/** Shared Excel import modal. Set $excelKind ('products'|'services'|'sales') before including. */
$excelKind = $excelKind ?? 'products';
$excelTitles = [
    'products' => 'Import products from Excel',
    'services' => 'Import services from Excel',
    'sales'    => 'Import sales history from Excel',
];
?>
<div class="modal fade" id="excelImportModal" tabindex="-1" aria-labelledby="excelImportTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="excelImportTitle"><?= $excelTitles[$excelKind] ?? $excelTitles['products'] ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if ($excelKind === 'sales'): ?>
                    <p class="text-muted" style="font-size:.85rem;">
                        Required columns: <strong>item_name, item_type, sold_at, quantity, unit_price</strong>.
                        Optional: total, source_ref. Column order does not matter and common header names are accepted —
                        Preview shows how your file was read. Historical imports do not deduct stock unless you tick the option below.
                    </p>
                <?php elseif ($excelKind === 'products'): ?>
                    <p class="text-muted" style="font-size:.85rem;">
                        Required columns: <strong>name, price</strong>. Optional: category, stock_qty, status.
                        Column order does not matter — Preview shows how your file was read.
                    </p>
                <?php else: ?>
                    <p class="text-muted" style="font-size:.85rem;">
                        Required columns: <strong>name, price</strong>. Optional: charged_per, description, status.
                        Column order does not matter — Preview shows how your file was read.
                    </p>
                <?php endif; ?>

                <div class="row g-3 mb-3">
                    <?php if ($excelKind === 'sales'): ?>
                        <div class="col-12 col-md-6">
                            <label for="excelMissingItem" class="field-label">Missing items</label>
                            <select id="excelMissingItem" class="form-select ui-input">
                                <option value="create" selected>Create from file (name + price)</option>
                                <option value="reject">Reject row</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="excelDuplicateAction" class="field-label">Duplicate source_ref</label>
                            <select id="excelDuplicateAction" class="form-select ui-input">
                                <option value="skip" selected>Skip already-imported rows</option>
                                <option value="error">Treat as error</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="excelDeductStock">
                                <label class="form-check-label" for="excelDeductStock">Deduct stock from products (off is recommended for old records)</label>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="col-12 col-md-6">
                            <label for="excelDuplicateAction" class="field-label">Existing item names</label>
                            <select id="excelDuplicateAction" class="form-select ui-input">
                                <option value="update" selected>Update existing</option>
                                <option value="skip">Skip existing</option>
                                <option value="create">Create duplicates</option>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="excelAtomic">
                            <label class="form-check-label" for="excelAtomic">All-or-nothing (abort everything if any row fails)</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="excelFile" class="field-label">Excel file (.xlsx/.xls/.csv, max 5 MB)</label>
                        <input type="file" id="excelFile" class="form-control ui-input" accept=".xlsx,.xls,.csv">
                    </div>
                </div>

                <div id="excelImportMsg" class="alert d-none" role="status" aria-live="polite" style="font-size:.85rem;"></div>
                <div id="excelImportResult" class="d-none">
                    <div id="excelImportSummary" class="fw-semibold mb-2" style="font-size:.88rem;"></div>
                    <div id="excelImportDetected" class="text-muted mb-2" style="font-size:.8rem;"></div>
                    <div id="excelImportPreviewList" class="mb-2" style="font-size:.85rem;"></div>
                    <div class="table-responsive" style="max-height:240px;overflow-y:auto;">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th style="width:70px;">Row</th><th style="width:130px;">Field</th><th>Problem</th></tr></thead>
                            <tbody id="excelImportErrors"></tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-pill d-none mt-2" id="excelErrorReportBtn">Download error report (.csv)</button>
                </div>
                <div class="text-muted mt-2" style="font-size:.8rem;">Import becomes available after a successful Preview of the current file and options.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-pill" id="excelTemplateBtn">Download template</button>
                <button type="button" class="btn btn-pill" id="excelPreviewBtn">Preview</button>
                <button type="button" class="btn btn-pill active" id="excelImportBtn" disabled>Import</button>
                <button type="button" class="btn btn-pill" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var kind = <?= json_encode($excelKind) ?>;
    var role = (window.APP_USER && window.APP_USER.role) || '';
    if (role !== 'owner' && role !== 'admin') {
        document.querySelectorAll('[data-excel-for="' + kind + '"]').forEach(function (el) { el.classList.add('d-none'); });
        return;
    }

    var els = {
        file: document.getElementById('excelFile'),
        msg: document.getElementById('excelImportMsg'),
        result: document.getElementById('excelImportResult'),
        summary: document.getElementById('excelImportSummary'),
        detected: document.getElementById('excelImportDetected'),
        errors: document.getElementById('excelImportErrors'),
        previewBtn: document.getElementById('excelPreviewBtn'),
        importBtn: document.getElementById('excelImportBtn'),
        templateBtn: document.getElementById('excelTemplateBtn'),
        atomic: document.getElementById('excelAtomic'),
        duplicate: document.getElementById('excelDuplicateAction'),
        missing: document.getElementById('excelMissingItem'),
        deduct: document.getElementById('excelDeductStock'),
        previewList: document.getElementById('excelImportPreviewList'),
        reportBtn: document.getElementById('excelErrorReportBtn')
    };
    if (!els.file || !window.Api) return;

    var previewKey = null;
    var lastFailed = 0;
    var lastErrors = [];

    function showMsg(text, isError) {
        els.msg.textContent = text;
        els.msg.className = 'alert ' + (isError ? 'alert-danger' : 'alert-success');
    }
    function hideMsg() { els.msg.classList.add('d-none'); }

    function optionsKey() {
        return [els.file.files[0] ? els.file.files[0].name + '|' + els.file.files[0].size : '',
            els.duplicate ? els.duplicate.value : '',
            els.missing ? els.missing.value : '',
            els.deduct ? els.deduct.checked : '',
            els.atomic.checked].join('|');
    }

    function invalidatePreview() {
        previewKey = null;
        lastErrors = [];
        els.importBtn.disabled = true;
        els.result.classList.add('d-none');
        if (els.reportBtn) els.reportBtn.classList.add('d-none');
        hideMsg();
    }

    function renderResult(data) {
        var s = data.summary || {};
        var parts = [];
        function add(label, key) { if (s[key] !== undefined) parts.push(label + ': ' + s[key]); }
        add('Rows', 'total_rows'); add('Valid', 'valid_rows'); add('Failed', 'failed_rows');
        add('Created', 'created_rows'); add('Updated', 'updated_rows'); add('Skipped', 'skipped_rows');
        add('Sales imported', 'sales_imported'); add('Items created', 'items_created');
        els.summary.textContent = (data.preview ? 'Preview — ' : '') + parts.join(' · ') +
            (s.errors_truncated ? ' (error list truncated)' : '');
        if (data.detected_columns) {
            var bits = Object.keys(data.detected_columns).map(function (field) {
                return data.detected_columns[field] + ' → ' + field;
            });
            els.detected.textContent = bits.length ? 'Read as: ' + bits.join(', ') : '';
        }
        var errs = data.errors || [];
        els.errors.innerHTML = errs.map(function (e) {
            return '<tr><td>' + escapeHtml(e.row) + '</td><td>' + escapeHtml(e.field || '') + '</td><td>' +
                escapeHtml(e.message || '') + (e.value ? ' <span class="text-muted">(' + escapeHtml(e.value) + ')</span>' : '') + '</td></tr>';
        }).join('');
        lastErrors = errs;
        if (els.reportBtn) els.reportBtn.classList.toggle('d-none', !errs.length);
        var items = data.preview_items || [];
        if (els.previewList) {
            els.previewList.innerHTML = items.length
                ? '<strong>Preview:</strong><ul class="mb-0 ps-3">' + items.map(function (it) {
                    return '<li>Row ' + escapeHtml(it.row) + ': ' + escapeHtml(it.action) + (it.name ? ' — ' + escapeHtml(it.name) : '') + '</li>';
                  }).join('') + '</ul>'
                : '';
        }
        els.result.classList.toggle('d-none', !(parts.length || errs.length || items.length));
        lastFailed = Number(s.failed_rows || 0);
    }

    function buildFormData(mode) {
        var fd = new FormData();
        fd.append('file', els.file.files[0]);
        fd.append('mode', mode);
        if (els.duplicate) fd.append('duplicate_action', els.duplicate.value);
        if (els.missing && kind === 'sales') fd.append('missing_item_action', els.missing.value);
        if (els.deduct && kind === 'sales') fd.append('deduct_stock', els.deduct.checked ? '1' : '0');
        fd.append('atomic', els.atomic.checked ? '1' : '0');

        return fd;
    }

    function setBusy(busy) {
        [els.previewBtn, els.importBtn].forEach(function (btn) {
            if (busy) {
                if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Working\u2026';
            } else if (btn.dataset.origHtml) {
                btn.innerHTML = btn.dataset.origHtml;
            }
            btn.disabled = busy || (btn === els.importBtn && previewKey === null);
        });
    }

    if (els.reportBtn) els.reportBtn.addEventListener('click', function () {
        function cell(v) {
            var s = String(v == null ? '' : v);
            return '"' + s.replace(/"/g, '""') + '"';
        }
        var lines = ['Row,Field,Problem,Value'].concat(lastErrors.map(function (e) {
            return [e.row, e.field || '', e.message || '', e.value || ''].map(cell).join(',');
        }));
        var blob = new Blob([lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = 'import-errors.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    });

    els.file.addEventListener('change', invalidatePreview);
    [els.duplicate, els.missing, els.deduct, els.atomic].forEach(function (el) {
        if (el) el.addEventListener('change', invalidatePreview);
    });

    els.templateBtn.addEventListener('click', function () {
        Api.download(kind + '/template', {}, 'template-' + kind + '.xlsx').catch(function (err) {
            showMsg(err.message || 'Template download failed.', true);
        });
    });

    els.previewBtn.addEventListener('click', function () {
        if (!els.file.files.length) { showMsg('Choose an .xlsx file first.', true); return; }
        setBusy(true);
        hideMsg();
        Api.upload(kind + '/import', buildFormData('preview')).then(function (data) {
            renderResult(data);
            previewKey = optionsKey();
            els.importBtn.disabled = false;
            if (lastFailed > 0) {
                showMsg(lastFailed + ' row(s) need fixing — valid rows can still be imported, or fix the file and preview again.', true);
            } else {
                showMsg('Preview OK. Ready to import.', false);
            }
        }).catch(function (err) {
            if (err.data && err.data.summary) renderResult(err.data);
            showMsg(err.message || 'Preview failed.', true);
        }).then(function () { setBusy(false); });
    });

    els.importBtn.addEventListener('click', function () {
        if (previewKey === null || previewKey !== optionsKey()) {
            showMsg('Run Preview on the current file and options first.', true);
            return;
        }
        function doImport() {
            setBusy(true);
            hideMsg();
            Api.upload(kind + '/import', buildFormData('import')).then(function (data) {
                renderResult(data);
                previewKey = null;
                els.importBtn.disabled = true;
                showMsg('Import finished: ' + (data.summary && data.summary.failed_rows ? data.summary.failed_rows + ' row(s) failed (see list).' : 'all rows imported.'), false);
                window.dispatchEvent(new CustomEvent('excel-imported', { detail: { kind: kind } }));
            }).catch(function (err) {
                if (err.data && err.data.summary) renderResult(err.data);
                showMsg(err.message || 'Import failed.', true);
            }).then(function () { setBusy(false); });
        }
        if (lastFailed > 0 && !els.atomic.checked && typeof window.appConfirm === 'function') {
            window.appConfirm(lastFailed + ' row(s) failed preview and will be skipped. Import the valid rows anyway?', {
                title: 'Import with skipped rows', confirmText: 'Import valid rows', cancelText: 'Back'
            }).then(function (ok) { if (ok) doImport(); });
        } else {
            doImport();
        }
    });
})();
</script>
