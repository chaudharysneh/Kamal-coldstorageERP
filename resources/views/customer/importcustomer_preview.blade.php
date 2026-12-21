@extends('layout.app')

@section('title', 'Import Preview')

@push('css')
<style>
    .import-preview-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .import-preview-summary { font-size: 14px; color: #637381; }
    .import-preview-search-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1 1 320px;
        max-width: 420px;
    }
    .import-preview-toolbar-right {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
    .import-preview-tabs { display: flex; gap: 8px; margin-bottom: 14px; }
    .import-tab {
        border: 1px solid #e8e8e8;
        background: #fff;
        color: #637381;
        border-radius: 8px;
        padding: 8px 16px;
        font-weight: 600;
        font-size: 14px;
    }
    .import-tab.active {
        background: #ff9f43;
        border-color: #ff9f43;
        color: #fff;
    }
    .import-preview-table-wrap {
        max-height: calc(100vh - 360px);
        overflow: auto;
        border: 1px solid #e8e8e8;
        border-radius: 8px;
        min-height: 240px;
    }
    .import-preview-table { margin-bottom: 0; font-size: 13px; }
    .import-preview-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #fafafa;
        white-space: nowrap;
    }
    .import-preview-table td,
    .import-preview-table th { vertical-align: middle; }
    .import-preview-table .col-check { width: 42px; text-align: center; }
    .import-preview-table .col-row { width: 56px; white-space: nowrap; }
    .import-preview-table .text-truncate-cell {
        max-width: 220px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .import-action-badge {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 999px;
        font-weight: 600;
        white-space: nowrap;
    }
    .import-action-create { background: #e7f8ef; color: #1e7e34; }
    .import-action-update { background: #fff4e5; color: #b26a00; }
    .import-action-skip { background: #fdecea; color: #c0392b; }
    .import-preview-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid #ececec;
        flex-wrap: wrap;
    }
    .import-preview-pagination {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .import-preview-loading-row td {
        text-align: center;
        padding: 28px;
        color: #637381;
    }
    #importSubmitBtn.is-disabled {
        opacity: 0.65;
        pointer-events: none;
        cursor: not-allowed;
    }
    .import-processing-panel {
        text-align: center;
        padding: 48px 20px;
        color: #637381;
    }
    .import-processing-panel h5 { margin-bottom: 10px; color: #333; }
    .import-processing-count {
        font-size: 24px;
        font-weight: 700;
        color: #ff9f43;
        margin: 12px 0;
    }
</style>
@endpush

@section('content')
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Import Preview</h4>
            <h6 id="importPreviewFileName">{{ $file_name }}</h6>
        </div>
        <div class="page-btn">
            <a href="{{ route('customer.import') }}" class="btn btn-cancel">Back to Upload</a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="import-preview-toolbar">
                <div>
                    <h5 class="mb-1">Review customers before import</h5>
                    <div class="import-preview-summary" id="importPreviewSummary">Preparing preview...</div>
                    <div class="text-muted mt-1" style="font-size:12px;">
                        Customers are stored once and shown in every branch
                        ({{ implode(', ', $branch_labels ?? []) }}).
                        Receivable / payable balances in the file are not imported.
                    </div>
                </div>
                <div class="import-preview-toolbar-right">
                    <div class="import-preview-search-wrap d-none" id="importSearchWrap">
                        <input type="text" class="form-control" id="importSearchInput"
                            placeholder="Search name, phone, email, TIN..." autocomplete="off">
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-clear-search d-none" id="importClearSearchBtn">Clear</button>
                    </div>
                    <label class="mb-0 align-items-center gap-2 d-none" id="importSelectAllWrap">
                        <input type="checkbox" id="importSelectAll" checked>
                        <span id="importSelectAllLabel">Select all new rows</span>
                    </label>
                </div>
            </div>

            <div class="import-preview-tabs d-none" id="importActionTabs">
                <button type="button" class="import-tab active" data-tab="create" id="importTabCreate">Insert New</button>
                <button type="button" class="import-tab" data-tab="update" id="importTabUpdate">Update</button>
            </div>

            <div class="import-processing-panel" id="importProcessingPanel">
                <div class="spinner-border text-warning mb-3" role="status"></div>
                <h5>Reading your Excel file</h5>
                <div>Please keep this page open while we prepare the preview.</div>
                <div class="import-processing-count" id="importProcessingCount">0 rows processed</div>
            </div>

            <div class="import-preview-table-wrap" id="importPreviewTableWrap" style="display:none;">
                <table class="table table-striped import-preview-table">
                    <thead>
                        <tr>
                            <th class="col-check">
                                <input type="checkbox" id="importSelectAllTable" checked>
                            </th>
                            <th class="col-row">Row</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>TIN</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="importPreviewBody"></tbody>
                </table>
            </div>

            <div class="import-preview-actions" id="importPreviewActions" style="display:none;">
                <div class="import-preview-pagination">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="importPrevPageBtn" disabled>Previous</button>
                    <span id="importPageInfo" class="text-muted">Page 1</span>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="importNextPageBtn" disabled>Next</button>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('customer.import') }}" class="btn btn-cancel">Cancel</a>
                    <a href="javascript:void(0);" class="btn btn-submit is-disabled" id="importSubmitBtn">Import Selected</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(document).ready(function() {
    var importToken = @json($token);
    var perPage = {{ (int) $per_page }};
    var currentPage = 1;
    var lastPage = 1;
    var validCount = {{ (int) $valid_count }};
    var totalCount = {{ (int) $total_count }};
    var createCount = 0;
    var updateCount = 0;
    var skipCount = 0;
    var filteredCount = 0;
    var activeTab = 'create';
    var selectAllCreates = true;
    var deselectedCreateRows = new Set();
    var manuallySelectedCreateRows = new Set();
    var selectAllUpdates = false;
    var deselectedUpdateRows = new Set();
    var manuallySelectedUpdateRows = new Set();
    var pageLoading = false;
    var previewReady = false;
    var previewErrorShown = false;
    var searchQuery = '';
    var searchDebounceTimer = null;
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function actionBadge(action) {
        if (action === 'update') return '<span class="import-action-badge import-action-update">Update</span>';
        if (action === 'skip') return '<span class="import-action-badge import-action-skip">Skip</span>';
        return '<span class="import-action-badge import-action-create">Create</span>';
    }

    function getSelectedCount() {
        var creates = selectAllCreates ? Math.max(0, createCount - deselectedCreateRows.size) : manuallySelectedCreateRows.size;
        var updates = selectAllUpdates ? Math.max(0, updateCount - deselectedUpdateRows.size) : manuallySelectedUpdateRows.size;
        return creates + updates;
    }

    function setSubmitEnabled(enabled) {
        $('#importSubmitBtn').toggleClass('is-disabled', !enabled);
        if (enabled) $('#importSubmitBtn').text('Import Selected');
    }

    function updatePreviewSummary() {
        var selected = getSelectedCount();
        var summary = (validCount || 0).toLocaleString('en-IN') + ' valid of ' + (totalCount || 0).toLocaleString('en-IN') +
            ' rows. New: ' + (createCount || 0).toLocaleString('en-IN') +
            ', Update: ' + (updateCount || 0).toLocaleString('en-IN');
        if (skipCount > 0) summary += ', Skipped: ' + skipCount.toLocaleString('en-IN');
        summary += '. Selected: ' + selected.toLocaleString('en-IN');
        $('#importPreviewSummary').text(summary);
        $('#importTabCreate').text('Insert New (' + (createCount || 0) + ')');
        $('#importTabUpdate').text('Update (' + (updateCount || 0) + ')');
        $('#importSelectAllLabel').text(activeTab === 'update' ? 'Select all update rows' : 'Select all new rows');
        setSubmitEnabled(selected > 0);
    }

    function syncSelectAllCheckbox() {
        var checked = activeTab === 'update' ? selectAllUpdates : selectAllCreates;
        $('#importSelectAll, #importSelectAllTable').prop('checked', checked);
    }

    function isRowChecked(item) {
        var rowNumber = parseInt(item.row, 10);
        if (item.import_action === 'update') {
            return selectAllUpdates ? !deselectedUpdateRows.has(rowNumber) : manuallySelectedUpdateRows.has(rowNumber);
        }
        return selectAllCreates ? !deselectedCreateRows.has(rowNumber) : manuallySelectedCreateRows.has(rowNumber);
    }

    function showPreviewTable() {
        $('#importProcessingPanel').hide();
        $('#importPreviewTableWrap, #importPreviewActions, #importActionTabs, #importSearchWrap, #importSelectAllWrap').show();
        $('#importSearchWrap, #importSelectAllWrap').removeClass('d-none');
        $('#importActionTabs').removeClass('d-none');
        $('#importSelectAllWrap').addClass('d-flex');
        previewReady = true;
        updatePreviewSummary();
        syncSelectAllCheckbox();
    }

    function showPreviewErrorOnce(message) {
        if (previewErrorShown || previewReady) return;
        previewErrorShown = true;
        $('#importProcessingPanel .spinner-border').hide();
        $('#importPreviewSummary').text(message || 'Unable to read import file.');
        Swal.fire({
            icon: 'error',
            title: 'Preview Failed',
            text: message || 'Unable to read import file.',
            confirmButtonColor: '#ff9f43'
        });
    }

    function renderRows(items) {
        var $body = $('#importPreviewBody');
        $body.empty();
        if (!items.length) {
            $body.html('<tr><td colspan="8" class="text-center text-muted py-4">No rows in this view.</td></tr>');
            return;
        }
        items.forEach(function(item) {
            var checked = isRowChecked(item) ? ' checked' : '';
            $body.append(
                '<tr>' +
                    '<td class="col-check"><input type="checkbox" class="import-row-check" data-row="' + item.row + '" data-action="' + escapeHtml(item.import_action) + '" data-valid="1"' + checked + '></td>' +
                    '<td>' + escapeHtml(item.row) + '</td>' +
                    '<td><div class="text-truncate-cell" title="' + escapeHtml(item.name) + '">' + escapeHtml(item.name) + '</div></td>' +
                    '<td>' + escapeHtml(item.phone || '') + '</td>' +
                    '<td><div class="text-truncate-cell" title="' + escapeHtml(item.email || '') + '">' + escapeHtml(item.email || '') + '</div></td>' +
                    '<td><div class="text-truncate-cell" title="' + escapeHtml(item.address || '') + '">' + escapeHtml(item.address || '') + '</div></td>' +
                    '<td>' + escapeHtml(item.tin || '') + '</td>' +
                    '<td>' + actionBadge(item.import_action) + '</td>' +
                '</tr>'
            );
        });
    }

    function loadPreviewPage(page) {
        if (pageLoading || !previewReady) return;
        pageLoading = true;
        currentPage = page;
        $('#importPreviewBody').html(
            '<tr class="import-preview-loading-row"><td colspan="8">' +
            '<div class="spinner-border spinner-border-sm text-warning me-2" role="status"></div>Loading page ' + page + '...</td></tr>'
        );
        $('#importPrevPageBtn, #importNextPageBtn').prop('disabled', true);

        $.ajax({
            url: @json(url('/import-customer/preview')) + '/' + encodeURIComponent(importToken) + '/rows',
            type: 'GET',
            data: { page: page, per_page: perPage, action: activeTab, search: searchQuery },
            headers: { 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
            success: function(response) {
                pageLoading = false;
                if (!response.status) {
                    $('#importPreviewBody').html('<tr><td colspan="8" class="text-center text-danger py-4">' + escapeHtml(response.message || 'Unable to load preview rows.') + '</td></tr>');
                    return;
                }
                lastPage = response.last_page || 1;
                validCount = response.valid_count || validCount;
                createCount = response.create_count || createCount;
                updateCount = response.update_count || updateCount;
                skipCount = response.skip_count || skipCount;
                totalCount = response.total_count || totalCount;
                filteredCount = response.filtered_count || 0;
                currentPage = response.page || page;
                renderRows(response.items || []);
                $('#importPageInfo').text('Page ' + currentPage + ' of ' + lastPage);
                $('#importPrevPageBtn').prop('disabled', currentPage <= 1);
                $('#importNextPageBtn').prop('disabled', currentPage >= lastPage);
                updatePreviewSummary();
            },
            error: function(xhr) {
                pageLoading = false;
                var message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to load preview rows.';
                $('#importPreviewBody').html('<tr><td colspan="8" class="text-center text-danger py-4">' + escapeHtml(message) + '</td></tr>');
            }
        });
    }

    function markComplete(response) {
        totalCount = response.total_count || 0;
        validCount = response.valid_count || 0;
        createCount = response.create_count || 0;
        updateCount = response.update_count || 0;
        skipCount = response.skip_count || 0;
        showPreviewTable();
        loadPreviewPage(1);
    }

    function processPreview() {
        $.ajax({
            url: @json(url('/import-customer/preview')) + '/' + encodeURIComponent(importToken) + '/process',
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
            success: function(response) {
                if (response.status && response.process_status === 'complete') {
                    markComplete(response);
                    return;
                }
                if (!response.status) {
                    showPreviewErrorOnce(response.message || 'Unable to read import file.');
                }
            },
            error: function(xhr) {
                var message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to read import file.';
                showPreviewErrorOnce(message);
            }
        });
    }

    $('#importActionTabs').on('click', '.import-tab', function() {
        var nextTab = $(this).data('tab') === 'update' ? 'update' : 'create';
        if (nextTab === activeTab) return;
        activeTab = nextTab;
        $('#importActionTabs .import-tab').removeClass('active');
        $(this).addClass('active');
        currentPage = 1;
        syncSelectAllCheckbox();
        loadPreviewPage(1);
    });

    $('#importSelectAll, #importSelectAllTable').on('change', function() {
        var checked = $(this).is(':checked');
        $('#importSelectAll, #importSelectAllTable').prop('checked', checked);
        if (activeTab === 'update') {
            selectAllUpdates = checked;
            deselectedUpdateRows.clear();
            manuallySelectedUpdateRows.clear();
        } else {
            selectAllCreates = checked;
            deselectedCreateRows.clear();
            manuallySelectedCreateRows.clear();
        }
        loadPreviewPage(currentPage);
    });

    $(document).on('change', '.import-row-check', function() {
        var rowNumber = parseInt($(this).data('row'), 10);
        var isUpdate = $(this).data('action') === 'update';
        if (isUpdate) {
            if (selectAllUpdates) {
                if ($(this).is(':checked')) deselectedUpdateRows.delete(rowNumber);
                else deselectedUpdateRows.add(rowNumber);
            } else if ($(this).is(':checked')) {
                manuallySelectedUpdateRows.add(rowNumber);
            } else {
                manuallySelectedUpdateRows.delete(rowNumber);
            }
        } else if (selectAllCreates) {
            if ($(this).is(':checked')) deselectedCreateRows.delete(rowNumber);
            else deselectedCreateRows.add(rowNumber);
        } else if ($(this).is(':checked')) {
            manuallySelectedCreateRows.add(rowNumber);
        } else {
            manuallySelectedCreateRows.delete(rowNumber);
        }
        updatePreviewSummary();
    });

    $('#importPrevPageBtn').on('click', function() {
        if (currentPage > 1) loadPreviewPage(currentPage - 1);
    });
    $('#importNextPageBtn').on('click', function() {
        if (currentPage < lastPage) loadPreviewPage(currentPage + 1);
    });

    $('#importSearchInput').on('input', function() {
        clearTimeout(searchDebounceTimer);
        var value = $(this).val().trim();
        $('#importClearSearchBtn').toggleClass('d-none', value === '');
        searchDebounceTimer = setTimeout(function() {
            searchQuery = value;
            currentPage = 1;
            loadPreviewPage(1);
        }, 400);
    });

    $('#importClearSearchBtn').on('click', function() {
        searchQuery = '';
        currentPage = 1;
        $('#importSearchInput').val('');
        $(this).addClass('d-none');
        loadPreviewPage(1);
    });

    $('#importSubmitBtn').on('click', function(e) {
        e.preventDefault();
        if ($(this).hasClass('is-disabled')) return;
        if (getSelectedCount() <= 0) {
            Swal.fire({
                icon: 'error',
                title: 'No Rows Selected',
                text: 'Please select at least one row to import.',
                confirmButtonColor: '#ff9f43'
            });
            return;
        }

        setSubmitEnabled(false);
        $('#importSubmitBtn').text('Importing...');
        var totalSelected = getSelectedCount();

        function runImportBatch(fileOffset, totals, batchSize, retryCount) {
            totals = totals || { created: 0, updated: 0, skipped: 0 };
            batchSize = batchSize || 60;
            retryCount = retryCount || 0;

            var formData = new FormData();
            formData.append('_token', csrfToken);
            formData.append('select_all_creates', selectAllCreates ? '1' : '0');
            formData.append('deselected_create_rows', JSON.stringify(Array.from(deselectedCreateRows)));
            formData.append('selected_create_rows', JSON.stringify(Array.from(manuallySelectedCreateRows)));
            formData.append('select_all_updates', selectAllUpdates ? '1' : '0');
            formData.append('selected_update_rows', JSON.stringify(Array.from(manuallySelectedUpdateRows)));
            formData.append('deselected_update_rows', JSON.stringify(Array.from(deselectedUpdateRows)));
            formData.append('file_offset', String(fileOffset || 0));
            formData.append('batch_size', String(batchSize));

            $.ajax({
                url: @json(url('/import-customer/preview')) + '/' + encodeURIComponent(importToken) + '/import',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                timeout: 180000,
                headers: { 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                success: function(response) {
                    if (!response.status) {
                        setSubmitEnabled(true);
                        Swal.fire({
                            icon: 'error',
                            title: 'Import Failed',
                            text: response.message || 'Unable to import customers.',
                            confirmButtonColor: '#ff9f43'
                        });
                        return;
                    }

                    totals.created += (response.created || 0);
                    totals.updated += (response.updated || 0);
                    totals.skipped += (response.skipped || 0);
                    var processedRows = response.next_offset || ((fileOffset || 0) + batchSize);
                    var ofTotal = response.selected_count || totalSelected;
                    $('#importSubmitBtn').text('Importing... ' + Math.min(processedRows, ofTotal).toLocaleString('en-IN') + ' / ' + ofTotal.toLocaleString('en-IN'));

                    if (response.done) {
                        var extra = (response.errors && response.errors.length)
                            ? '<br><small>' + response.errors.slice(0, 5).join('<br>') + '</small>'
                            : '';
                        Swal.fire({
                            icon: 'success',
                            title: 'Import Complete',
                            html: 'Created: ' + totals.created +
                                '<br>Updated: ' + totals.updated +
                                '<br>Skipped: ' + totals.skipped +
                                extra,
                            confirmButtonColor: '#ff9f43'
                        }).then(function() {
                            window.location.href = @json(route('customer.list'));
                        });
                        return;
                    }

                    runImportBatch(response.next_offset || 0, totals, batchSize, 0);
                },
                error: function(xhr) {
                    if ((xhr.status === 0 || xhr.status === 502 || xhr.status === 503 || xhr.status === 504 || xhr.statusText === 'timeout') && batchSize > 10 && retryCount < 4) {
                        var smaller = Math.max(10, Math.floor(batchSize / 2));
                        $('#importSubmitBtn').text('Retrying with smaller batch (' + smaller + ')...');
                        runImportBatch(fileOffset, totals, smaller, retryCount + 1);
                        return;
                    }
                    setSubmitEnabled(true);
                    var message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Server timed out. Keep this page open and click Import Selected again — already imported customers will be updated, not duplicated.';
                    Swal.fire({
                        icon: 'error',
                        title: 'Import Failed',
                        text: message,
                        confirmButtonColor: '#ff9f43'
                    });
                }
            });
        }

        runImportBatch(0, { created: 0, updated: 0, skipped: 0 }, 60, 0);
    });

    processPreview();
});
</script>
@endpush
