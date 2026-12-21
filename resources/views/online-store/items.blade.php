@extends('layout.app')

@section('title', 'Manage Items')

@section('content')
<style>
    .os-items-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .os-items-filters a {
        display: inline-flex; align-items: center; height: 34px; padding: 0 12px; border-radius: 999px;
        border: 1px solid #e5e7eb; color: #374151; text-decoration: none; font-size: 13px; font-weight: 600; background: #fff;
    }
    .os-items-filters a.active { background: #ff9f43; border-color: #ff9f43; color: #fff; }
    .os-bulk-bar {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin: 0 0 12px;
        padding: 10px 14px;
        border: 1px solid #ffe0c2;
        border-radius: 10px;
        background: #fff7ef;
    }
    .os-bulk-bar.is-visible { display: flex; }
    .os-bulk-bar-left { font-size: 14px; font-weight: 600; color: #092C4C; }
    .os-bulk-bar-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .os-item-select, #osSelectAll {
        width: 16px; height: 16px; cursor: pointer; accent-color: #ff9f43; vertical-align: middle;
    }
    .os-switch {
        position: relative;
        display: inline-block;
        width: 44px;
        height: 24px;
        margin: 0;
    }
    .os-switch input { opacity: 0; width: 0; height: 0; }
    .os-switch-slider {
        position: absolute; cursor: pointer; inset: 0;
        background: #cfd4dc; border-radius: 999px; transition: .2s;
    }
    .os-switch-slider:before {
        position: absolute; content: "";
        height: 18px; width: 18px; left: 3px; top: 3px;
        background: #fff; border-radius: 50%; transition: .2s;
        box-shadow: 0 1px 2px rgba(16,24,40,.2);
    }
    .os-switch input:checked + .os-switch-slider { background: #12b76a; }
    .os-switch input:checked + .os-switch-slider:before { transform: translateX(20px); }
    .os-status-pill {
        display: inline-flex; align-items: center; height: 22px; padding: 0 8px;
        border-radius: 999px; font-size: 11px; font-weight: 700;
    }
    .os-status-pill.is-on { background: #ecfdf3; color: #027a48; }
    .os-status-pill.is-off { background: #f2f4f7; color: #667085; }
    tr.os-row-selected { background: #fff8f1 !important; }
</style>
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>Manage Items</h4>
        <h6>Enable or disable products for your Online Store</h6>
    </div>
    <div class="page-btn d-flex flex-wrap gap-2">
        @if (!empty($storeEnabled) && !empty($storeUrl))
            <a class="btn btn-outline-secondary" href="{{ $storeUrl }}" target="_blank" rel="noopener">Open store</a>
        @endif
        @if (app('hasPermission')(1, 'view'))
            <a class="btn btn-submit" href="{{ route('product.list') }}">All Products</a>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form method="get" class="mb-3" style="max-width:360px;">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search name, SKU or barcode">
        </form>

        <div class="os-items-filters">
            <a class="{{ $filter === 'all' ? 'active' : '' }}" href="{{ route('online-store.items', array_filter(['filter' => 'all', 'q' => $search ?: null])) }}">
                All ({{ $counts['all'] }})
            </a>
            <a class="{{ $filter === 'active' ? 'active' : '' }}" href="{{ route('online-store.items', array_filter(['filter' => 'active', 'q' => $search ?: null])) }}">
                Active ({{ $counts['active'] }})
            </a>
            <a class="{{ $filter === 'inactive' ? 'active' : '' }}" href="{{ route('online-store.items', array_filter(['filter' => 'inactive', 'q' => $search ?: null])) }}">
                Inactive ({{ $counts['inactive'] }})
            </a>
        </div>

        <div id="osBulkBar" class="os-bulk-bar" aria-live="polite">
            <div class="os-bulk-bar-left">
                <span id="osBulkCount">0 selected</span>
            </div>
            <div class="os-bulk-bar-actions">
                <button type="button" class="btn btn-sm btn-success" id="osBulkActivateBtn">
                    <i class="fas fa-check me-1"></i> Activate
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="osBulkDeactivateBtn">
                    <i class="fas fa-ban me-1"></i> Deactivate
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="osBulkClearBtn">Clear</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0" style="font-size:13px;">
                <thead>
                    <tr>
                        <th style="width:42px; text-align:center;">
                            <input type="checkbox" id="osSelectAll" title="Select all on this page" aria-label="Select all products on this page">
                        </th>
                        <th>#</th>
                        <th>Name</th>
                        <th>SKU</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Online Store</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="osItemsBody">
                    @forelse ($products as $i => $product)
                        @php $isActive = (bool) ($product->online_store_active ?? true); @endphp
                        <tr class="os-item-row" data-id="{{ $product->id }}">
                            <td style="text-align:center;">
                                <input type="checkbox" class="os-item-select" data-id="{{ $product->id }}" aria-label="Select product">
                            </td>
                            <td>{{ $products->firstItem() + $i }}</td>
                            <td>{{ $product->name }}</td>
                            <td>{{ $product->SKU ?: '—' }}</td>
                            <td>₹{{ number_format((float) $product->price, 2) }}</td>
                            <td>{{ $product->quantity }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <label class="os-switch" title="{{ $isActive ? 'Active in Online Store' : 'Inactive in Online Store' }}">
                                        <input type="checkbox" class="os-item-toggle" data-id="{{ $product->id }}" {{ $isActive ? 'checked' : '' }}>
                                        <span class="os-switch-slider"></span>
                                    </label>
                                    <span class="os-status-pill {{ $isActive ? 'is-on' : 'is-off' }}">
                                        {{ $isActive ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-end">
                                @if (app('hasPermission')(1, 'edit'))
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('product.edit', $product->id) }}">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No products found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $products->links() }}
        </div>
    </div>
</div>
</div>
@endsection

@push('js')
<script>
$(document).ready(function() {
    const authToken = localStorage.getItem('authToken');
    const selectedIds = new Set();

    function updateBulkBar() {
        const count = selectedIds.size;
        $('#osBulkCount').text(count + ' selected');
        $('#osBulkBar').toggleClass('is-visible', count > 0);
        const $boxes = $('#osItemsBody .os-item-select');
        const total = $boxes.length;
        const checked = $boxes.filter(':checked').length;
        const $all = $('#osSelectAll');
        if (!total) {
            $all.prop('checked', false).prop('indeterminate', false);
        } else if (checked === total) {
            $all.prop('checked', true).prop('indeterminate', false);
        } else if (checked > 0) {
            $all.prop('checked', false).prop('indeterminate', true);
        } else {
            $all.prop('checked', false).prop('indeterminate', false);
        }
    }

    function clearSelection() {
        selectedIds.clear();
        $('#osItemsBody .os-item-select').prop('checked', false);
        $('#osItemsBody tr.os-item-row').removeClass('os-row-selected');
        updateBulkBar();
    }

    function setRowActiveUi($row, active) {
        $row.find('.os-item-toggle').prop('checked', !!active);
        const $pill = $row.find('.os-status-pill');
        $pill.toggleClass('is-on', !!active).toggleClass('is-off', !active).text(active ? 'Active' : 'Inactive');
        $row.find('.os-switch').attr('title', active ? 'Active in Online Store' : 'Inactive in Online Store');
    }

    $(document).on('change', '#osItemsBody .os-item-select', function() {
        const id = String($(this).data('id') || '');
        if (!id) return;
        if (this.checked) selectedIds.add(id);
        else selectedIds.delete(id);
        $(this).closest('tr.os-item-row').toggleClass('os-row-selected', this.checked);
        updateBulkBar();
    });

    $('#osSelectAll').on('change', function() {
        const checked = this.checked;
        $('#osItemsBody .os-item-select').each(function() {
            const id = String($(this).data('id') || '');
            if (!id) return;
            $(this).prop('checked', checked);
            if (checked) selectedIds.add(id);
            else selectedIds.delete(id);
            $(this).closest('tr.os-item-row').toggleClass('os-row-selected', checked);
        });
        updateBulkBar();
    });

    $('#osBulkClearBtn').on('click', clearSelection);

    $(document).on('change', '#osItemsBody .os-item-toggle', function() {
        const $toggle = $(this);
        const id = $toggle.data('id');
        const $row = $toggle.closest('tr.os-item-row');
        const active = $toggle.is(':checked') ? 1 : 0;
        $toggle.prop('disabled', true);

        $.ajax({
            url: '/online-store/items/' + id + '/toggle',
            type: 'POST',
            headers: {
                'Authorization': 'Bearer ' + authToken,
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: {
                active: active,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
                const isActive = !!(res && res.online_store_active);
                setRowActiveUi($row, isActive);
                if (typeof toastr !== 'undefined') {
                    toastr.success((res && res.message) || 'Updated');
                }
            },
            error: function(xhr) {
                $toggle.prop('checked', !active);
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Update failed.';
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                $toggle.prop('disabled', false);
            }
        });
    });

    function bulkToggle(active) {
        const ids = Array.from(selectedIds);
        if (!ids.length) return;

        const $btns = $('#osBulkActivateBtn, #osBulkDeactivateBtn, #osBulkClearBtn');
        $btns.prop('disabled', true);

        $.ajax({
            url: '{{ route('online-store.items.bulk-toggle') }}',
            type: 'POST',
            headers: {
                'Authorization': 'Bearer ' + authToken,
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            data: {
                ids: ids,
                active: active ? 1 : 0,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
                ids.forEach(function(id) {
                    const $row = $('#osItemsBody tr.os-item-row[data-id="' + id + '"]');
                    if ($row.length) setRowActiveUi($row, !!active);
                });
                clearSelection();
                Swal.fire({
                    title: 'Done',
                    text: (res && res.message) || 'Updated',
                    icon: 'success',
                    confirmButtonColor: '#ff9f43'
                }).then(function() {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Update failed.';
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                $btns.prop('disabled', false);
            }
        });
    }

    $('#osBulkActivateBtn').on('click', function() { bulkToggle(true); });
    $('#osBulkDeactivateBtn').on('click', function() { bulkToggle(false); });
});
</script>
@endpush
