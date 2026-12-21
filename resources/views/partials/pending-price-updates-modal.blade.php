<style>
    .ppu-swal {
        padding: 18px 18px 14px !important;
        border-radius: 12px !important;
    }
    .ppu-swal .swal2-title {
        font-size: 18px !important;
        font-weight: 700 !important;
        color: #1b2850 !important;
        padding: 0 8px 10px !important;
        text-align: left !important;
    }
    .ppu-swal .swal2-html-container {
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
    }
    .ppu-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }
    .ppu-search {
        max-width: 280px;
        height: 34px;
        font-size: 13px;
        border-color: #e5e7eb;
    }
    .ppu-search:focus {
        border-color: #ff9f43;
        box-shadow: 0 0 0 3px rgba(255, 159, 67, 0.16);
    }
    .ppu-scroll {
        max-height: 52vh;
        overflow: auto;
        border: 1px solid #eef0f4;
        border-radius: 8px;
    }
    .ppu-table {
        margin: 0;
        font-size: 13px;
        width: 100%;
    }
    .ppu-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #fff7ed;
        color: #9a3412;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        white-space: nowrap;
        border-bottom: 1px solid #fed7aa;
        padding: 8px 10px;
    }
    .ppu-table tbody td {
        vertical-align: middle;
        padding: 8px 10px;
        border-color: #f3f4f6;
        color: #1f2937;
    }
    .ppu-table tbody tr:hover {
        background: #fffaf5;
    }
    .ppu-table thead th:last-child,
    .ppu-table tbody td:last-child {
        position: sticky;
        right: 0;
        background: #fff;
        box-shadow: -6px 0 8px -8px rgba(0,0,0,.18);
    }
    .ppu-table thead th:last-child {
        background: #fff7ed;
    }
    .ppu-table tbody tr:hover td:last-child {
        background: #fffaf5;
    }
    .ppu-product {
        font-weight: 600;
        color: #1b2850;
        text-align: left;
        max-width: 220px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .ppu-old {
        color: #9ca3af;
        text-decoration: line-through;
        font-size: 12px;
    }
    .ppu-new {
        color: #16a34a;
        font-weight: 700;
    }
    .ppu-table .btn {
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 5px;
    }
    .ppu-empty {
        text-align: center;
        padding: 24px;
        color: #6b7280;
    }
    .ppu-scroll::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }
    .ppu-scroll::-webkit-scrollbar-thumb {
        background: #ff9f43;
        border-radius: 10px;
    }
</style>
<script>
    function ppuEscape(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function ppuMoney(value) {
        if (value === null || value === undefined || value === '') {
            return '-';
        }
        var num = parseFloat(value);
        if (isNaN(num)) {
            return '-';
        }
        return '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function ppuChangeCell(oldVal, newVal) {
        return '<span class="ppu-old">' + ppuMoney(oldVal) + '</span> <span class="text-muted">→</span> <span class="ppu-new">' + ppuMoney(newVal) + '</span>';
    }

    function ppuCsrf() {
        return '{{ csrf_token() }}';
    }

    function ppuAuthHeaders() {
        var token = localStorage.getItem('authToken') || window.authToken || '';
        return token ? { 'Authorization': 'Bearer ' + token, 'X-CSRF-TOKEN': ppuCsrf() } : { 'X-CSRF-TOKEN': ppuCsrf() };
    }

    function ppuVisibleIds(container) {
        var ids = [];
        container.find('tbody tr.ppu-row:visible').each(function() {
            ids.push($(this).data('id'));
        });
        return ids;
    }

    function ppuUpdateCount(container) {
        var remaining = container.find('tbody tr.ppu-row').length;
        var title = remaining > 1 ? 'Pending Price Updates (' + remaining + ')' : (remaining === 1 ? 'Price Update Request' : 'Pending Price Updates');
        var titleEl = Swal.getTitle();
        if (titleEl) {
            titleEl.textContent = title;
        }
        container.find('.btn-approve-all, .btn-reject-all').prop('disabled', remaining === 0);
        if (remaining === 0) {
            container.find('tbody').html('<tr><td colspan="5" class="ppu-empty">No pending price updates.</td></tr>');
        }
        return remaining;
    }

    function ppuRemoveRow(container, id) {
        container.find('#price-update-' + id).remove();
        return ppuUpdateCount(container);
    }

    function openPendingPriceUpdatesModal(pending) {
        if (!pending || !pending.length) {
            return;
        }

        var remainingItems = pending.slice();

        var rows = remainingItems.map(function(item) {
            var name = item.target_product ? item.target_product.name : 'Unknown Product';
            return '<tr class="ppu-row" id="price-update-' + item.id + '" data-id="' + item.id + '" data-name="' + ppuEscape(name).toLowerCase() + '">' +
                '<td class="ppu-product" title="' + ppuEscape(name) + '">' + ppuEscape(name) + '</td>' +
                '<td>' + ppuChangeCell(item.old_purchase_price, item.new_purchase_price) + '</td>' +
                '<td>' + ppuChangeCell(item.old_mrp, item.new_mrp) + '</td>' +
                '<td>' + ppuChangeCell(item.old_price, item.new_price) + '</td>' +
                '<td class="text-end text-nowrap">' +
                    '<button type="button" class="btn btn-success btn-approve-price me-1" data-id="' + item.id + '">Approve</button>' +
                    '<button type="button" class="btn btn-danger btn-reject-price" data-id="' + item.id + '">Reject</button>' +
                '</td>' +
            '</tr>';
        }).join('');

        var html = '<div class="ppu-wrap">' +
            '<div class="ppu-toolbar">' +
                '<input type="text" class="form-control form-control-sm ppu-search" placeholder="Search product...">' +
                '<div class="d-flex gap-2">' +
                    '<button type="button" class="btn btn-sm btn-success btn-approve-all">Approve All</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger btn-reject-all">Reject All</button>' +
                '</div>' +
            '</div>' +
            '<div class="ppu-scroll">' +
                '<table class="table table-hover ppu-table">' +
                    '<thead><tr>' +
                        '<th>Product</th><th>Purchase</th><th>MRP</th><th>Selling</th><th class="text-end">Action</th>' +
                    '</tr></thead>' +
                    '<tbody>' + rows + '</tbody>' +
                '</table>' +
            '</div>' +
        '</div>';

        Swal.fire({
            title: pending.length > 1 ? 'Pending Price Updates (' + pending.length + ')' : 'Price Update Request',
            html: html,
            width: (window.innerWidth > 980 ? '920px' : '96vw'),
            showConfirmButton: false,
            showCancelButton: false,
            showCloseButton: true,
            customClass: { popup: 'ppu-swal' },
            didOpen: function() {
                var container = $(Swal.getHtmlContainer());

                container.on('keyup', '.ppu-search', function() {
                    var q = ($(this).val() || '').toLowerCase();
                    container.find('tr.ppu-row').each(function() {
                        var match = !q || String($(this).data('name') || '').indexOf(q) !== -1;
                        $(this).toggle(match);
                    });
                });

                container.on('click', '.btn-approve-price', function() {
                    var btn = $(this);
                    var id = btn.data('id');
                    var row = container.find('#price-update-' + id);
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    row.find('.btn-reject-price').prop('disabled', true);
                    $.ajax({
                        url: '/pricing-updates/' + id + '/confirm',
                        type: 'POST',
                        headers: ppuAuthHeaders(),
                        data: { _token: ppuCsrf() },
                        success: function(res) {
                            if (res.status) {
                                remainingItems = remainingItems.filter(function(item) { return String(item.id) !== String(id); });
                                if (ppuRemoveRow(container, id) === 0) {
                                    Swal.fire('Approved!', 'All pending price updates are done.', 'success');
                                }
                            } else {
                                Swal.fire('Error!', res.message || 'Could not approve.', 'error');
                                btn.prop('disabled', false).text('Approve');
                                row.find('.btn-reject-price').prop('disabled', false);
                            }
                        },
                        error: function(xhr) {
                            Swal.fire('Error!', (xhr.responseJSON && xhr.responseJSON.message) || 'Could not approve.', 'error');
                            btn.prop('disabled', false).text('Approve');
                            row.find('.btn-reject-price').prop('disabled', false);
                        }
                    });
                });

                container.on('click', '.btn-reject-price', function() {
                    var btn = $(this);
                    var id = btn.data('id');
                    var row = container.find('#price-update-' + id);
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    row.find('.btn-approve-price').prop('disabled', true);
                    $.ajax({
                        url: '/pricing-updates/' + id + '/reject',
                        type: 'POST',
                        headers: ppuAuthHeaders(),
                        data: { _token: ppuCsrf() },
                        success: function(res) {
                            if (res.status) {
                                remainingItems = remainingItems.filter(function(item) { return String(item.id) !== String(id); });
                                if (ppuRemoveRow(container, id) === 0) {
                                    Swal.fire('Rejected!', 'All pending price updates are done.', 'success');
                                }
                            } else {
                                Swal.fire('Error!', res.message || 'Could not reject.', 'error');
                                btn.prop('disabled', false).text('Reject');
                                row.find('.btn-approve-price').prop('disabled', false);
                            }
                        },
                        error: function(xhr) {
                            Swal.fire('Error!', (xhr.responseJSON && xhr.responseJSON.message) || 'Could not reject.', 'error');
                            btn.prop('disabled', false).text('Reject');
                            row.find('.btn-approve-price').prop('disabled', false);
                        }
                    });
                });

                function bulkAction(action) {
                    var ids = remainingItems.map(function(item) { return item.id; });
                    if (!ids.length) {
                        return;
                    }
                    var isApprove = action === 'approve';
                    var snapshot = remainingItems.slice();
                    Swal.fire({
                        title: isApprove ? 'Approve all?' : 'Reject all?',
                        text: (isApprove ? 'Approve ' : 'Reject ') + ids.length + ' pending price update' + (ids.length === 1 ? '' : 's') + '?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: isApprove ? '#16a34a' : '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: isApprove ? 'Yes, approve all' : 'Yes, reject all'
                    }).then(function(result) {
                        if (!result.isConfirmed) {
                            openPendingPriceUpdatesModal(snapshot);
                            return;
                        }
                        Swal.fire({
                            title: isApprove ? 'Approving...' : 'Rejecting...',
                            allowOutsideClick: false,
                            didOpen: function() { Swal.showLoading(); }
                        });
                        $.ajax({
                            url: isApprove ? '/pricing-updates/confirm-all' : '/pricing-updates/reject-all',
                            type: 'POST',
                            headers: ppuAuthHeaders(),
                            data: {
                                _token: ppuCsrf(),
                                ids: ids,
                                selectedSubAdminId: localStorage.getItem('selectedSubAdminId') || ''
                            },
                            timeout: 120000,
                            success: function(res) {
                                if (res.status) {
                                    Swal.fire(isApprove ? 'Approved!' : 'Rejected!', res.message, 'success').then(function() {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire('Error!', res.message || 'Bulk update failed.', 'error');
                                }
                            },
                            error: function(xhr) {
                                Swal.fire('Error!', (xhr.responseJSON && xhr.responseJSON.message) || 'Bulk update failed.', 'error');
                            }
                        });
                    });
                }

                container.on('click', '.btn-approve-all', function() { bulkAction('approve'); });
                container.on('click', '.btn-reject-all', function() { bulkAction('reject'); });
            }
        });
    }
</script>
