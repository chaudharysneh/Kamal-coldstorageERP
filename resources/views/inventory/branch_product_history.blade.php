@extends('layout.app')

@section('title', 'Branch Product History')

@section('content')
@php
    $uniqueCategories = $categories->pluck('name')->filter()->unique()->sort()->values();
    $uniqueBrands = $brands->pluck('name')->filter()->unique()->sort()->values();
    $totalAllProducts = $branchSummaries->sum('total_products');
    $totalAllQty = $branchSummaries->sum('total_qty');
    $totalAllInStock = $branchSummaries->sum('in_stock_count');
    $totalAllOutStock = $branchSummaries->sum('out_of_stock_count');
    $totalAllValue = $branchSummaries->sum('total_sale_value');
@endphp

<style>
    .bph-header-wrap {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }
    .bph-header-title h4 {
        font-weight: 700;
        color: #1b2850;
        margin-bottom: 2px;
    }
    .bph-header-title p {
        font-size: 13px;
        color: #64748b;
        margin: 0;
    }
    .bph-branch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .bph-branch-card {
        background: #fff;
        border: 1.5px solid #e5e7eb;
        border-radius: 12px;
        padding: 13px 15px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .bph-branch-card:hover {
        border-color: #ff9f43;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(255, 159, 67, 0.12);
    }
    .bph-branch-card.is-active {
        border-color: #ff9f43;
        background: linear-gradient(180deg, #fffaf3 0%, #ffffff 100%);
        box-shadow: 0 4px 14px rgba(255, 159, 67, 0.18);
    }
    .bph-branch-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 9px;
    }
    .bph-branch-name {
        font-size: 14px;
        font-weight: 700;
        color: #1b2850;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .bph-role-pill {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 2px 8px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .bph-role-admin { background: #e0f2fe; color: #0369a1; }
    .bph-role-sub { background: #fef3c7; color: #b45309; }
    .bph-role-all { background: #ede9fe; color: #5b21b6; }

    .bph-stat-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .bph-stat-box {
        background: #f8fafc;
        border-radius: 8px;
        padding: 6px 8px;
    }
    .bph-stat-lbl {
        font-size: 11px;
        color: #64748b;
        display: block;
    }
    .bph-stat-val {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }
    .bph-mini-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 9px;
        font-size: 11px;
    }
    .bph-mini-pill {
        padding: 2px 7px;
        border-radius: 6px;
        font-weight: 600;
        background: #f1f5f9;
        color: #475569;
    }
    .bph-mini-pill.in { background: #dcfce7; color: #15803d; }
    .bph-mini-pill.out { background: #fee2e2; color: #b91c1c; }
    .bph-mini-pill.low { background: #fef3c7; color: #b45309; }

    .bph-nav-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }
    .bph-nav-btn {
        border: 1px solid #d1d5db;
        background: #fff;
        color: #334155;
        font-size: 13px;
        font-weight: 600;
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .bph-nav-btn:hover {
        border-color: #ff9f43;
        color: #1b2850;
    }
    .bph-nav-btn.active {
        background: #ff9f43;
        border-color: #ff9f43;
        color: #fff;
    }

    .bph-filter-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 14px 16px;
        margin-bottom: 14px;
    }
    .bph-quick-chips {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e5e7eb;
    }
    .bph-chip {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 11px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .bph-chip:hover {
        border-color: #ff9f43;
        color: #1b2850;
    }
    .bph-chip.active {
        background: #1b2850;
        border-color: #1b2850;
        color: #fff;
    }

    .bph-table-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        overflow: hidden;
    }
    .bph-table {
        margin-bottom: 0;
        font-size: 13px;
    }
    .bph-table thead th {
        background: #f8fafc;
        color: #1b2850;
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        padding: 11px 12px;
    }
    .bph-table tbody td {
        vertical-align: top;
        padding: 10px 12px;
        border-bottom: 1px solid #f1f5f9;
        white-space: normal;
    }
    .bph-prod-cell {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-width: 230px;
    }
    .bph-prod-thumb {
        width: 44px;
        height: 44px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        flex-shrink: 0;
        background: #fff;
    }
    .bph-prod-title {
        font-weight: 700;
        color: #1b2850;
        cursor: pointer;
        line-height: 1.3;
    }
    .bph-prod-title:hover {
        color: #ff9f43;
        text-decoration: underline;
    }
    .bph-meta-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
    }
    .bph-barcode-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-family: monospace;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 6px;
        border-radius: 5px;
        margin: 2px 3px 2px 0;
        cursor: pointer;
    }
    .bph-barcode-badge:hover {
        background: #fff3e6;
        border-color: #ff9f43;
    }
    .bph-branch-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .bph-branch-color-0 { background: #dbeafe; color: #1d4ed8; }
    .bph-branch-color-1 { background: #fef3c7; color: #b45309; }
    .bph-branch-color-2 { background: #dcfce7; color: #15803d; }
    .bph-branch-color-3 { background: #f3e8ff; color: #7e22ce; }

    .bph-qty-pill {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 12px;
    }
    .bph-qty-in { background: #dcfce7; color: #15803d; }
    .bph-qty-low { background: #fef3c7; color: #b45309; }
    .bph-qty-out { background: #fee2e2; color: #b91c1c; }

    .bph-branch-cell {
        min-width: 205px;
        background: #fafbfc;
        border: 1px solid #e8edf3;
        border-radius: 10px;
        padding: 8px 10px;
    }
    .bph-branch-cell.has-diff {
        background: #fffcf5;
        border-color: #fed7aa;
    }
    .bph-branch-cell-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 6px;
        margin-bottom: 5px;
    }
    .bph-price-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 4px;
        background: #fff;
        border: 1px solid #edf2f7;
        border-radius: 7px;
        padding: 4px 6px;
        margin-bottom: 5px;
    }
    .bph-price-item {
        line-height: 1.2;
    }
    .bph-price-lbl {
        display: block;
        font-size: 10px;
        color: #64748b;
    }
    .bph-price-val {
        font-size: 11.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .bph-price-val.is-diff {
        color: #c2410c;
        background: #ffedd5;
        padding: 0 4px;
        border-radius: 4px;
        display: inline-block;
    }
    .bph-compare-missing {
        color: #94a3b8;
        font-size: 12px;
        font-style: italic;
        padding: 10px 6px;
        text-align: center;
        background: #f8fafc;
        border: 1px dashed #e2e8f0;
        border-radius: 8px;
        min-width: 185px;
    }

    .bph-sub-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }
    .bph-sub-pill {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 999px;
        cursor: pointer;
    }
    .bph-sub-pill.active {
        background: #1b2850;
        border-color: #1b2850;
        color: #fff;
    }

    .bph-pagination-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        background: #fff;
        border-top: 1px solid #e5e7eb;
    }
    .pagination .page-item .page-link {
        background-color: #5d6d7e;
        color: #fff;
        border: none;
        margin: 0 2px;
        padding: 4px 10px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12px;
    }
    .pagination .page-item.active .page-link {
        background-color: #ff9f43 !important;
        color: #fff;
    }
    .pagination .page-item.disabled .page-link {
        background-color: #e2e8f0 !important;
        color: #94a3b8 !important;
    }

    /* Full Product History Modal */
    .bph-snapshot-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 12px;
        margin-bottom: 14px;
    }
    .bph-snapshot-card {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        background: #fff;
    }
    .bph-snapshot-card.is-missing {
        background: #f8fafc;
        border-style: dashed;
    }
    .bph-modal-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 10px;
        margin-bottom: 12px;
    }
    .bph-modal-tab-btn {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 7px;
        cursor: pointer;
    }
    .bph-modal-tab-btn.active {
        background: #ff9f43;
        border-color: #ff9f43;
        color: #fff;
    }
    .bph-diff-old {
        background: #fee2e2;
        color: #991b1b;
        padding: 1px 6px;
        border-radius: 4px;
        font-size: 11px;
        display: inline-block;
    }
    .bph-diff-new {
        background: #dcfce7;
        color: #166534;
        padding: 1px 6px;
        border-radius: 4px;
        font-size: 11px;
        display: inline-block;
    }

    @media (max-width: 767.98px) {
        .bph-branch-grid {
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        }
        .bph-nav-btn {
            font-size: 12px;
            padding: 6px 11px;
        }
    }
</style>

<div class="content">
    <div class="bph-header-wrap">
        <div class="bph-header-title">
            <h4><i class="fas fa-code-branch me-2 text-warning"></i>Branch Product History &amp; Comparison</h4>
            <p>Compare branch-wise Quantity, Sale Price, MRP, Purchase Price, Barcodes &amp; complete history on one screen</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="bphRefreshBtn">
                <i class="fas fa-sync-alt me-1"></i> Refresh
            </button>
            <button type="button" class="btn btn-sm btn-added" id="bphExportCsvBtn">
                <i class="fas fa-file-csv me-1"></i> Export Comparison CSV
            </button>
        </div>
    </div>

    {{-- Branch Overview Summary Cards --}}
    <div class="bph-branch-grid" id="bphBranchCards">
        <div class="bph-branch-card is-active" data-branch-id="">
            <div class="bph-branch-head">
                <span class="bph-branch-name">All Branches Combined</span>
                <span class="bph-role-pill bph-role-all">{{ $branchSummaries->count() }} Branches</span>
            </div>
            <div class="bph-stat-row">
                <div class="bph-stat-box">
                    <span class="bph-stat-lbl">Total Products</span>
                    <span class="bph-stat-val">{{ number_format($totalAllProducts) }}</span>
                </div>
                <div class="bph-stat-box">
                    <span class="bph-stat-lbl">Total Qty</span>
                    <span class="bph-stat-val">{{ number_format($totalAllQty, 2) }}</span>
                </div>
            </div>
            <div class="bph-mini-pills">
                <span class="bph-mini-pill in">In Stock: {{ number_format($totalAllInStock) }}</span>
                <span class="bph-mini-pill out">Out: {{ number_format($totalAllOutStock) }}</span>
                <span class="bph-mini-pill">Value: &#8377;{{ number_format($totalAllValue, 0) }}</span>
            </div>
        </div>

        @foreach ($branchSummaries as $bs)
            <div class="bph-branch-card" data-branch-id="{{ $bs['id'] }}">
                <div class="bph-branch-head">
                    <span class="bph-branch-name" title="{{ $bs['name'] }}">{{ $bs['name'] }}</span>
                    <span class="bph-role-pill {{ $bs['role'] === 'admin' ? 'bph-role-admin' : 'bph-role-sub' }}">
                        {{ $bs['role'] === 'admin' ? 'Main Branch' : 'Sub Branch' }}
                    </span>
                </div>
                <div class="bph-stat-row">
                    <div class="bph-stat-box">
                        <span class="bph-stat-lbl">Products</span>
                        <span class="bph-stat-val">{{ number_format($bs['total_products']) }}</span>
                    </div>
                    <div class="bph-stat-box">
                        <span class="bph-stat-lbl">Total Qty</span>
                        <span class="bph-stat-val">{{ number_format($bs['total_qty'], 2) }}</span>
                    </div>
                </div>
                <div class="bph-mini-pills">
                    <span class="bph-mini-pill in">In: {{ number_format($bs['in_stock_count']) }}</span>
                    @if ($bs['low_stock_count'] > 0)
                        <span class="bph-mini-pill low">Low: {{ number_format($bs['low_stock_count']) }}</span>
                    @endif
                    <span class="bph-mini-pill out">Out: {{ number_format($bs['out_of_stock_count']) }}</span>
                    <span class="bph-mini-pill">Barcodes: {{ number_format($bs['with_barcode_count']) }}</span>
                    <span class="bph-mini-pill">Inv: {{ number_format($bs['inventory_log_count']) }}</span>
                    <span class="bph-mini-pill">BC: {{ number_format($bs['barcode_log_count']) }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Main View Tabs --}}
    <div class="bph-nav-tabs">
        <button type="button" class="bph-nav-btn active" data-tab="compare">
            <i class="fas fa-columns"></i> Branch-Wise Qty &amp; Price Comparison
        </button>
        <button type="button" class="bph-nav-btn" data-tab="logs">
            <i class="fas fa-history"></i> Stock &amp; Barcode History Logs
        </button>
    </div>

    {{-- ==================== TAB 1 (DEFAULT): SIDE-BY-SIDE BRANCH COMPARISON ==================== --}}
    <div id="tab-pane-compare">
        <div class="bph-filter-card">
            <div class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-4 col-12">
                    <label class="form-label mb-1 small fw-semibold">Search Product / Barcode / SKU</label>
                    <input type="text" id="cmpSearch" class="form-control form-control-sm"
                        placeholder="Name, SKU, Code, Barcode, Batch, HSN...">
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label mb-1 small fw-semibold">Base Branch</label>
                    <select id="cmpBaseBranch" class="form-select form-select-sm">
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}" {{ (int)$b->id === (int)$defaultBaseBranchId ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label mb-1 small fw-semibold">Category</label>
                    <select id="cmpCategoryFilter" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach ($uniqueCategories as $catName)
                            <option value="{{ $catName }}">{{ $catName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label mb-1 small fw-semibold">Brand</label>
                    <select id="cmpBrandFilter" class="form-select form-select-sm">
                        <option value="">All Brands</option>
                        @foreach ($uniqueBrands as $brandName)
                            <option value="{{ $brandName }}">{{ $brandName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label mb-1 small fw-semibold">Compare Filter</label>
                    <select id="cmpStockFilter" class="form-select form-select-sm">
                        <option value="all">All Products</option>
                        <option value="price_differs">Price Differs Across Branches</option>
                        <option value="qty_differs">Qty Differs Across Branches</option>
                        <option value="any_diff">Any Price / Qty / Branch Diff</option>
                        <option value="in_any">In Stock in Any Branch</option>
                        <option value="missing_in_branch">Missing in Any Branch</option>
                        <option value="base_in_stock">Base Branch In Stock</option>
                        <option value="base_out_of_stock">Base Branch Out of Stock</option>
                    </select>
                </div>
                <div class="col-lg-1 col-md-4 col-6">
                    <label class="form-label mb-1 small fw-semibold">Sort</label>
                    <select id="cmpSortFilter" class="form-select form-select-sm">
                        <option value="id_desc">Newest</option>
                        <option value="qty_desc">Qty High</option>
                        <option value="qty_asc">Qty Low</option>
                        <option value="name_asc">Name A-Z</option>
                        <option value="updated_desc">Updated</option>
                    </select>
                </div>
            </div>

            <div class="bph-quick-chips">
                <span class="small fw-semibold text-muted me-1">Quick Compare:</span>
                <button type="button" class="bph-chip active" data-quick-filter="all">All Products</button>
                <button type="button" class="bph-chip" data-quick-filter="price_differs"><i class="fas fa-rupee-sign me-1"></i>Price Differs</button>
                <button type="button" class="bph-chip" data-quick-filter="qty_differs"><i class="fas fa-balance-scale me-1"></i>Qty Differs</button>
                <button type="button" class="bph-chip" data-quick-filter="in_any"><i class="fas fa-check-circle me-1"></i>In Stock (Any Branch)</button>
                <button type="button" class="bph-chip" data-quick-filter="missing_in_branch"><i class="fas fa-exclamation-triangle me-1"></i>Missing in Branch</button>
                <button type="button" class="btn btn-link btn-sm text-muted ms-auto p-0" id="cmpResetBtn">Reset Filters</button>
            </div>
        </div>

        <div class="bph-table-card">
            <div class="table-responsive">
                <table class="table bph-table" id="bphCompareTable">
                    <thead>
                        <tr>
                            <th>Product &amp; Master Barcode</th>
                            @foreach ($branches as $idx => $b)
                                <th>
                                    <span class="bph-branch-badge bph-branch-color-{{ $idx % 4 }}">{{ $b->name }}</span>
                                    <div class="small text-muted fw-normal text-none mt-1" style="font-size:10px;">Qty • Sale • MRP • Pur • Barcode</div>
                                </th>
                            @endforeach
                            <th>Total &amp; Diff</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="bphCompareTbody">
                        <tr><td colspan="{{ $branches->count() + 3 }}" class="text-center py-4 text-muted">Loading branch comparison...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="bph-pagination-bar">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="small text-muted">Per page:</span>
                    <select id="cmpPerPage" class="form-select form-select-sm" style="width:auto;">
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                    <span class="small text-muted" id="cmpPageInfo">0 - 0 of 0 items</span>
                </div>
                <nav><ul class="pagination pagination-sm mb-0" id="cmpPagination"></ul></nav>
            </div>
        </div>
    </div>

    {{-- ==================== TAB 2: HISTORY LOGS ==================== --}}
    <div id="tab-pane-logs" class="d-none">
        <div class="bph-sub-pills">
            <button type="button" class="bph-sub-pill active" data-log-type="inventory">
                <i class="fas fa-exchange-alt me-1"></i> Stock / Qty Movements
            </button>
            <button type="button" class="bph-sub-pill" data-log-type="barcode">
                <i class="fas fa-barcode me-1"></i> Barcode, Price &amp; Label History
            </button>
            <button type="button" class="bph-sub-pill" data-log-type="transfer">
                <i class="fas fa-truck-loading me-1"></i> Branch Stock Transfers ({{ $transferCount }})
            </button>
        </div>

        <div class="bph-filter-card">
            <div class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-4 col-12">
                    <label class="form-label mb-1 small fw-semibold">Search Logs</label>
                    <input type="text" id="logSearch" class="form-control form-control-sm"
                        placeholder="Product, SKU, Barcode, Type, Remarks...">
                </div>
                <div class="col-lg-3 col-md-4 col-6">
                    <label class="form-label mb-1 small fw-semibold">Branch</label>
                    <select id="logBranchFilter" class="form-select form-select-sm">
                        <option value="">All Branches</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-2 col-6">
                    <label class="form-label mb-1 small fw-semibold">Start Date</label>
                    <input type="date" id="logStartDate" class="form-control form-control-sm">
                </div>
                <div class="col-lg-2 col-md-2 col-6">
                    <label class="form-label mb-1 small fw-semibold">End Date</label>
                    <input type="date" id="logEndDate" class="form-control form-control-sm">
                </div>
                <div class="col-lg-2 col-md-12 col-6">
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100" id="logResetBtn">Reset</button>
                </div>
            </div>
        </div>

        <div class="bph-table-card">
            <div class="table-responsive">
                <table class="table bph-table" id="bphLogsTable">
                    <thead id="bphLogsThead"></thead>
                    <tbody id="bphLogsTbody"></tbody>
                </table>
            </div>
            <div class="bph-pagination-bar">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="small text-muted">Per page:</span>
                    <select id="logPerPage" class="form-select form-select-sm" style="width:auto;">
                        <option value="15" selected>15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                    <span class="small text-muted" id="logPageInfo">0 - 0 of 0 items</span>
                </div>
                <nav><ul class="pagination pagination-sm mb-0" id="logPagination"></ul></nav>
            </div>
        </div>
    </div>
</div>

{{-- ==================== FULL PRODUCT HISTORY MODAL ==================== --}}
<div class="modal fade" id="productHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="modalProductTitle">Product History</h5>
                    <small class="text-muted" id="modalProductSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">x</button>
            </div>
            <div class="modal-body" id="modalProductBody">
                <div class="text-center py-5 text-muted">Loading branch-wise product history...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(document).ready(function () {
    const ROUTES = {
        compare: @json(route('inventory.branch-history.compare')),
        logs: @json(route('inventory.branch-history.logs')),
        exportCsv: @json(route('inventory.branch-history.export')),
        productDetailBase: @json(url('/branch-product-history/product')),
        productViewBase: @json(url('/product-view')),
    };

    const BRANCHES = @json($branches->map(fn($b) => ['id' => (int)$b->id, 'name' => $b->name, 'role' => strtolower((string)$b->role)])->values());
    const DEFAULT_BASE_BRANCH_ID = @json((int) $defaultBaseBranchId);
    const branchColorIndex = {};
    BRANCHES.forEach((b, i) => { branchColorIndex[b.id] = i % 4; });

    let activeTab = 'compare';
    let cmpPage = 1;
    let logPage = 1;
    let activeLogType = 'inventory';
    let modalCurrentProductId = null;
    let modalFilterBranchId = '';
    let modalActiveSubTab = 'stock';
    let searchTimers = {};

    function esc(v) {
        return String(v ?? '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function fmtNum(v, decimals = 2) {
        if (v === null || v === undefined || v === '') return '-';
        const n = Number(v);
        if (Number.isNaN(n)) return esc(v);
        return n.toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: decimals });
    }

    function fmtMoney(v) {
        if (v === null || v === undefined || v === '') return '-';
        const n = Number(v);
        if (Number.isNaN(n)) return esc(v);
        return '&#8377;' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function branchBadge(branchId, branchName) {
        const idx = branchColorIndex[branchId] ?? 0;
        return `<span class="bph-branch-badge bph-branch-color-${idx}">${esc(branchName)}</span>`;
    }

    function stockBadge(qty, minQty) {
        const q = Number(qty || 0);
        const m = Number(minQty || 0);
        if (q <= 0) return `<span class="bph-qty-pill bph-qty-out">${fmtNum(q, 3)} (Out)</span>`;
        if (m > 0 && q <= m) return `<span class="bph-qty-pill bph-qty-low">${fmtNum(q, 3)} (Low)</span>`;
        return `<span class="bph-qty-pill bph-qty-in">${fmtNum(q, 3)}</span>`;
    }

    function copyText(text) {
        if (!text) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text);
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Copied: ' + text,
                showConfirmButton: false,
                timer: 1400
            });
        }
    }

    function renderBarcodesHtml(barcodes, maxShow = 3) {
        if (!Array.isArray(barcodes) || barcodes.length === 0) {
            return '<span class="text-muted small">No Barcode</span>';
        }
        let html = '';
        const list = barcodes.slice(0, maxShow);
        list.forEach(b => {
            const titleParts = [];
            if (b.price) titleParts.push('Price: ' + b.price);
            if (b.mrp) titleParts.push('MRP: ' + b.mrp);
            if (b.batch_no) titleParts.push('Batch: ' + b.batch_no);
            if (b.qty !== null && b.qty !== undefined && b.qty !== '') titleParts.push('Qty: ' + b.qty);
            html += `<span class="bph-barcode-badge copy-barcode-btn" data-code="${esc(b.code)}" title="${esc(titleParts.join(' | ') || 'Click to copy barcode')}">
                <i class="fas fa-barcode text-muted"></i> ${esc(b.code)}
            </span>`;
        });
        if (barcodes.length > maxShow) {
            html += `<span class="badge bg-light text-dark border">+${barcodes.length - maxShow}</span>`;
        }
        return html;
    }

    function renderPagination($ul, $info, pagination, onPageClick) {
        const total = pagination.total || 0;
        const from = pagination.from || 0;
        const to = pagination.to || 0;
        const current = pagination.current_page || 1;
        const last = pagination.last_page || 1;

        $info.text(`${from} - ${to} of ${total} items`);

        if (last <= 1) {
            $ul.html('');
            return;
        }

        let html = `<li class="page-item ${current <= 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" data-page="${current - 1}">Prev</a>
        </li>`;

        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        if (start > 1) {
            html += `<li class="page-item"><a class="page-link" href="javascript:void(0);" data-page="1">1</a></li>`;
            if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
        for (let i = start; i <= end; i++) {
            html += `<li class="page-item ${i === current ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0);" data-page="${i}">${i}</a>
            </li>`;
        }
        if (end < last) {
            if (end < last - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            html += `<li class="page-item"><a class="page-link" href="javascript:void(0);" data-page="${last}">${last}</a></li>`;
        }
        html += `<li class="page-item ${current >= last ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" data-page="${current + 1}">Next</a>
        </li>`;

        $ul.html(html);
        $ul.off('click', 'a.page-link').on('click', 'a.page-link', function () {
            const p = Number($(this).data('page'));
            if (p >= 1 && p <= last && p !== current) {
                onPageClick(p);
            }
        });
    }

    // ==================== TAB 1: SIDE-BY-SIDE BRANCH COMPARISON ====================
    function loadCompare(page = 1) {
        cmpPage = page;
        const colSpan = BRANCHES.length + 3;
        $('#bphCompareTbody').html(`<tr><td colspan="${colSpan}" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading branch comparison...</td></tr>`);

        $.get(ROUTES.compare, {
            page: cmpPage,
            per_page: $('#cmpPerPage').val(),
            base_branch_id: $('#cmpBaseBranch').val(),
            search: $('#cmpSearch').val().trim(),
            category_name: $('#cmpCategoryFilter').val(),
            brand_name: $('#cmpBrandFilter').val(),
            stock_filter: $('#cmpStockFilter').val(),
            sort: $('#cmpSortFilter').val(),
        })
            .done(function (res) {
                if (!res.status) {
                    $('#bphCompareTbody').html(`<tr><td colspan="${colSpan}" class="text-center py-4 text-danger">Failed to load comparison.</td></tr>`);
                    return;
                }
                const rows = res.data || [];
                const branches = res.branches || BRANCHES;

                if (!rows.length) {
                    $('#bphCompareTbody').html(`<tr><td colspan="${colSpan}" class="text-center py-4 text-muted">No matching products found.</td></tr>`);
                    renderPagination($('#cmpPagination'), $('#cmpPageInfo'), res.pagination, loadCompare);
                    return;
                }

                const html = rows.map(r => {
                    const cellsHtml = branches.map(b => {
                        const cell = r.branches ? r.branches[b.id] : null;
                        if (!cell || !cell.exists) {
                            return `<td><div class="bph-compare-missing"><i class="fas fa-minus-circle me-1"></i>Not in branch</div></td>`;
                        }

                        const cellDiffClass = (r.price_differs || r.qty_differs) ? 'has-diff' : '';
                        const variantsTiny = (cell.variants && cell.variants.length)
                            ? `<div class="mt-1">${cell.variants.slice(0, 2).map(v => `<span class="badge bg-light text-dark border me-1" style="font-size:10px;">${esc([v.size, v.color].filter(Boolean).join('/') || 'Var')}: ${fmtNum(v.qty, 2)}</span>`).join('')}${cell.variants.length > 2 ? `<span class="small text-muted">+${cell.variants.length - 2}</span>` : ''}</div>`
                            : '';

                        return `<td>
                            <div class="bph-branch-cell ${cellDiffClass}">
                                <div class="bph-branch-cell-top">
                                    <div>${stockBadge(cell.quantity, cell.minimum_stock_qty)} ${r.unit_name ? `<span class="small text-muted">${esc(r.unit_name)}</span>` : ''}</div>
                                    <a href="${ROUTES.productViewBase}/${cell.product_id}" target="_blank" class="small text-decoration-none" title="Open Product in ${esc(b.name)}">#${cell.product_id}</a>
                                </div>
                                <div class="bph-price-grid">
                                    <div class="bph-price-item">
                                        <span class="bph-price-lbl">Sale</span>
                                        <span class="bph-price-val ${r.sale_differs ? 'is-diff' : ''}">${fmtMoney(cell.price)}</span>
                                    </div>
                                    <div class="bph-price-item">
                                        <span class="bph-price-lbl">MRP</span>
                                        <span class="bph-price-val ${r.mrp_differs ? 'is-diff' : ''}">${fmtMoney(cell.mrp)}</span>
                                    </div>
                                    <div class="bph-price-item">
                                        <span class="bph-price-lbl">Pur</span>
                                        <span class="bph-price-val ${r.pur_differs ? 'is-diff' : ''}">${fmtMoney(cell.purchase_price)}</span>
                                    </div>
                                </div>
                                <div>${renderBarcodesHtml(cell.barcodes, 2)}</div>
                                ${(cell.batch_no || cell.label_code) ? `<div class="bph-meta-sub">${cell.batch_no ? `Batch: ${esc(cell.batch_no)}` : ''} ${cell.label_code ? `| Lbl: ${esc(cell.label_code)}` : ''}</div>` : ''}
                                ${variantsTiny}
                                <div class="bph-meta-sub">Logs: Inv ${cell.inv_count} | BC ${cell.barcode_history_count}</div>
                            </div>
                        </td>`;
                    }).join('');

                    const diffBadges = [];
                    if (r.price_differs) diffBadges.push('<span class="badge bg-danger">Price Diff</span>');
                    if (r.qty_differs) diffBadges.push('<span class="badge bg-warning text-dark">Qty Diff</span>');
                    if (r.barcode_differs) diffBadges.push('<span class="badge bg-info text-dark">BC Diff</span>');
                    if (r.missing_in_branch) diffBadges.push('<span class="badge bg-secondary">Missing Branch</span>');
                    if (!diffBadges.length) diffBadges.push('<span class="badge bg-success">Synced</span>');

                    return `
                        <tr>
                            <td>
                                <div class="bph-prod-cell">
                                    <img src="${esc(r.image_url)}" alt="" class="bph-prod-thumb" onerror="this.onerror=null;this.src='/admin/assets/img/product/noimage.png';">
                                    <div>
                                        <div class="bph-prod-title open-full-history" data-id="${r.primary_product_id}">${esc(r.name)}</div>
                                        ${r.name_hindi ? `<div class="bph-meta-sub">${esc(r.name_hindi)}</div>` : ''}
                                        <div class="bph-meta-sub">
                                            ${r.SKU ? `<strong>SKU:</strong> ${esc(r.SKU)} ` : ''}
                                            ${r.product_code ? `| <strong>Code:</strong> ${esc(r.product_code)} ` : ''}
                                            ${r.hsn_code ? `| HSN: ${esc(r.hsn_code)}` : ''}
                                        </div>
                                        <div class="bph-meta-sub">
                                            ${r.category_name ? `<span class="me-2"><i class="fas fa-tag me-1"></i>${esc(r.category_name)}</span>` : ''}
                                            ${r.brand_name ? `<span><i class="fas fa-copyright me-1"></i>${esc(r.brand_name)}</span>` : ''}
                                        </div>
                                        <div class="mt-1">${renderBarcodesHtml(r.barcodes, 3)}</div>
                                    </div>
                                </div>
                            </td>
                            ${cellsHtml}
                            <td class="text-nowrap">
                                <div class="fw-bold fs-6 text-dark">${fmtNum(r.total_qty, 2)}</div>
                                <div class="small text-muted mb-1">${esc(r.unit_name || '')}</div>
                                <div class="d-flex flex-column gap-1">${diffBadges.join('')}</div>
                            </td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-primary open-full-history" data-id="${r.primary_product_id}">
                                    <i class="fas fa-history me-1"></i> Full History
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');

                $('#bphCompareTbody').html(html);
                renderPagination($('#cmpPagination'), $('#cmpPageInfo'), res.pagination, loadCompare);
            })
            .fail(function () {
                $('#bphCompareTbody').html(`<tr><td colspan="${colSpan}" class="text-center py-4 text-danger">Error loading comparison.</td></tr>`);
            });
    }

    // ==================== TAB 2: HISTORY LOGS ====================
    function loadLogs(page = 1) {
        logPage = page;

        if (activeLogType === 'barcode') {
            $('#bphLogsThead').html(`<tr>
                <th>Branch</th>
                <th>Product</th>
                <th>Barcode Change</th>
                <th>Price / MRP Change</th>
                <th>Batch / Label / Qty</th>
                <th>Changed By</th>
                <th>Date</th>
            </tr>`);
        } else if (activeLogType === 'transfer') {
            $('#bphLogsThead').html(`<tr>
                <th>Product</th>
                <th>From Branch</th>
                <th>To Branch</th>
                <th>Quantity</th>
                <th>Remarks</th>
                <th>By</th>
                <th>Date</th>
            </tr>`);
        } else {
            $('#bphLogsThead').html(`<tr>
                <th>Branch</th>
                <th>Product</th>
                <th>Type</th>
                <th>Initial &rarr; Current</th>
                <th>Change</th>
                <th>Remarks</th>
                <th>By</th>
                <th>Date</th>
            </tr>`);
        }

        $('#bphLogsTbody').html('<tr><td colspan="8" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading history logs...</td></tr>');

        $.get(ROUTES.logs, {
            page: logPage,
            per_page: $('#logPerPage').val(),
            log_type: activeLogType,
            branch_id: $('#logBranchFilter').val(),
            search: $('#logSearch').val().trim(),
            start_date: $('#logStartDate').val(),
            end_date: $('#logEndDate').val(),
        })
            .done(function (res) {
                if (!res.status) {
                    $('#bphLogsTbody').html('<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load logs.</td></tr>');
                    return;
                }
                const rows = res.data || [];
                if (!rows.length) {
                    $('#bphLogsTbody').html('<tr><td colspan="8" class="text-center py-4 text-muted">No history records found.</td></tr>');
                    renderPagination($('#logPagination'), $('#logPageInfo'), res.pagination, loadLogs);
                    return;
                }

                let html = '';
                if (activeLogType === 'barcode') {
                    html = rows.map(r => `
                        <tr>
                            <td>${branchBadge(r.branch_id, r.branch_name)}</td>
                            <td>
                                <div class="bph-prod-title open-full-history" data-id="${r.product_id}">${esc(r.product_name)}</div>
                                <div class="bph-meta-sub">${r.SKU ? `SKU: ${esc(r.SKU)}` : ''} ${r.product_code ? `| Code: ${esc(r.product_code)}` : ''}</div>
                            </td>
                            <td style="min-width:190px;">
                                ${r.old_barcode !== r.new_barcode
                                    ? `<div class="bph-diff-old mb-1">Old: ${esc(r.old_barcode || '-')}</div><br><div class="bph-diff-new">New: ${esc(r.new_barcode || '-')}</div>`
                                    : `<span class="small font-monospace">${esc(r.new_barcode || r.old_barcode || '-')}</span>`}
                            </td>
                            <td class="text-nowrap">
                                <div>Sale: <span class="bph-diff-old">${fmtMoney(r.old_price)}</span> &rarr; <span class="bph-diff-new">${fmtMoney(r.new_price)}</span></div>
                                <div class="mt-1">MRP: <span class="bph-diff-old">${fmtMoney(r.old_mrp)}</span> &rarr; <span class="bph-diff-new">${fmtMoney(r.new_mrp)}</span></div>
                            </td>
                            <td>
                                ${(r.old_batch_no !== null || r.new_batch_no !== null) ? `<div class="small">Batch: ${esc(r.old_batch_no || '-')} &rarr; <strong>${esc(r.new_batch_no || '-')}</strong></div>` : ''}
                                ${(r.old_label_code !== null || r.new_label_code !== null) ? `<div class="small">Label: ${esc(r.old_label_code || '-')} &rarr; <strong>${esc(r.new_label_code || '-')}</strong></div>` : ''}
                                ${(r.old_qty !== null || r.new_qty !== null) ? `<div class="small">Qty: ${fmtNum(r.old_qty, 2)} &rarr; <strong>${fmtNum(r.new_qty, 2)}</strong></div>` : ''}
                            </td>
                            <td>${esc(r.actor_name)}</td>
                            <td class="text-nowrap">${esc(r.date)}</td>
                        </tr>
                    `).join('');
                } else if (activeLogType === 'transfer') {
                    html = rows.map(r => `
                        <tr>
                            <td>
                                <div class="bph-prod-title open-full-history" data-id="${r.product_id}">${esc(r.product_name)}</div>
                                <div class="bph-meta-sub">${r.SKU ? `SKU: ${esc(r.SKU)}` : ''} ${r.barcode ? `| BC: ${esc(r.barcode)}` : ''}</div>
                            </td>
                            <td>${branchBadge(r.from_branch_id, r.from_branch_name)}</td>
                            <td>${branchBadge(r.to_branch_id, r.to_branch_name)}</td>
                            <td><span class="bph-qty-pill bph-qty-in">${fmtNum(r.quantity, 2)}</span></td>
                            <td>${esc(r.remarks || '-')}</td>
                            <td>${esc(r.actor_name)}</td>
                            <td class="text-nowrap">${esc(r.date)}</td>
                        </tr>
                    `).join('');
                } else {
                    html = rows.map(r => {
                        const diff = Number(r.diff || 0);
                        const diffBadge = diff > 0
                            ? `<span class="badge bg-success">+${fmtNum(diff, 3)}</span>`
                            : (diff < 0 ? `<span class="badge bg-danger">${fmtNum(diff, 3)}</span>` : `<span class="badge bg-secondary">0</span>`);
                        return `
                            <tr>
                                <td>${branchBadge(r.branch_id, r.branch_name)}</td>
                                <td>
                                    <div class="bph-prod-title open-full-history" data-id="${r.product_id}">${esc(r.product_name)}</div>
                                    <div class="bph-meta-sub">${r.SKU ? `SKU: ${esc(r.SKU)}` : ''} ${r.barcode ? `| BC: ${esc(r.barcode)}` : ''}${r.variant_name ? ` | Var: ${esc(r.variant_name)}` : ''}</div>
                                </td>
                                <td><span class="badge bg-warning text-dark">${esc(r.type)}</span></td>
                                <td class="text-nowrap">${fmtNum(r.initial_stock, 3)} &rarr; <strong>${fmtNum(r.current_stock, 3)}</strong></td>
                                <td>${diffBadge}</td>
                                <td>${esc(r.remarks || '-')}</td>
                                <td>${esc(r.actor_name)}</td>
                                <td class="text-nowrap">${esc(r.date)}</td>
                            </tr>
                        `;
                    }).join('');
                }

                $('#bphLogsTbody').html(html);
                renderPagination($('#logPagination'), $('#logPageInfo'), res.pagination, loadLogs);
            })
            .fail(function () {
                $('#bphLogsTbody').html('<tr><td colspan="8" class="text-center py-4 text-danger">Error loading history logs.</td></tr>');
            });
    }

    // ==================== FULL PRODUCT HISTORY MODAL ====================
    function loadFullProductHistory(productId, branchId = '') {
        modalCurrentProductId = productId;
        modalFilterBranchId = branchId;

        $('#modalProductTitle').text('Loading...');
        $('#modalProductSubtitle').text('');
        $('#modalProductBody').html('<div class="text-center py-5 text-muted"><i class="fas fa-spinner fa-spin me-2"></i>Fetching branch-wise history...</div>');
        $('#productHistoryModal').modal('show');

        $.get(`${ROUTES.productDetailBase}/${productId}`, { branch_id: branchId })
            .done(function (res) {
                if (!res.status) {
                    $('#modalProductBody').html('<div class="alert alert-danger">Failed to load product history.</div>');
                    return;
                }
                renderProductModal(res);
            })
            .fail(function () {
                $('#modalProductBody').html('<div class="alert alert-danger">Error loading product history.</div>');
            });
    }

    function renderBarcodeDetailsJson(obj) {
        if (!obj || typeof obj !== 'object' || Object.keys(obj).length === 0) return '-';
        return Object.entries(obj).map(([code, d]) => {
            if (!d || typeof d !== 'object') return `<div><code>${esc(code)}</code></div>`;
            const bits = [];
            if (d.price !== undefined && d.price !== null && d.price !== '') bits.push('Price: ' + d.price);
            if (d.mrp !== undefined && d.mrp !== null && d.mrp !== '') bits.push('MRP: ' + d.mrp);
            if (d.batch_no) bits.push('Batch: ' + d.batch_no);
            if (d.label_code) bits.push('Lbl: ' + d.label_code);
            if (d.label_reference) bits.push('Ref: ' + d.label_reference);
            if (d.quantity !== undefined && d.quantity !== null && d.quantity !== '') bits.push('Qty: ' + d.quantity);
            return `<div class="mb-1"><span class="badge bg-secondary">${esc(code)}</span> <span class="small text-muted">${esc(bits.join(' | '))}</span></div>`;
        }).join('');
    }

    function renderProductModal(res) {
        const p = res.product;
        $('#modalProductTitle').html(`<i class="fas fa-box-open text-warning me-2"></i>${esc(p.name)}`);
        $('#modalProductSubtitle').text([
            p.name_hindi || null,
            p.SKU ? ('SKU: ' + p.SKU) : null,
            p.product_code ? ('Code: ' + p.product_code) : null,
            p.hsn_code ? ('HSN: ' + p.hsn_code) : null,
            p.category_name || null,
            p.brand_name || null,
            p.unit_name ? ('Unit: ' + p.unit_name) : null,
        ].filter(Boolean).join(' • '));

        let branchFilterHtml = `<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <span class="small fw-bold text-muted me-1">Filter History by Branch:</span>
            <button type="button" class="bph-sub-pill ${!modalFilterBranchId ? 'active' : ''} modal-branch-filter" data-bid="">All Branches</button>
            ${BRANCHES.map(b => `<button type="button" class="bph-sub-pill ${String(modalFilterBranchId) === String(b.id) ? 'active' : ''} modal-branch-filter" data-bid="${b.id}">${esc(b.name)}</button>`).join('')}
        </div>`;

        let snapshotsHtml = `<div class="bph-snapshot-grid">`;
        (res.branch_snapshots || []).forEach(s => {
            if (!s.exists) {
                snapshotsHtml += `
                    <div class="bph-snapshot-card is-missing">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            ${branchBadge(s.branch_id, s.branch_name)}
                            <span class="badge bg-light text-muted border">Not in Branch</span>
                        </div>
                        <p class="small text-muted mb-0">This product does not exist in ${esc(s.branch_name)}.</p>
                    </div>
                `;
                return;
            }

            const bcList = (s.barcodes || []).map(b => {
                const extra = [
                    b.price ? `P: ₹${b.price}` : null,
                    b.mrp ? `MRP: ₹${b.mrp}` : null,
                    b.batch_no ? `B: ${b.batch_no}` : null,
                    (b.qty !== null && b.qty !== undefined && b.qty !== '') ? `Q: ${b.qty}` : null,
                ].filter(Boolean).join(' | ');
                return `<div class="mb-1">
                    <span class="bph-barcode-badge copy-barcode-btn" data-code="${esc(b.code)}"><i class="fas fa-barcode"></i> ${esc(b.code)}</span>
                    ${extra ? `<span class="small text-muted">${esc(extra)}</span>` : ''}
                </div>`;
            }).join('') || '<span class="small text-muted">No Barcodes</span>';

            snapshotsHtml += `
                <div class="bph-snapshot-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        ${branchBadge(s.branch_id, s.branch_name)}
                        <div class="d-flex align-items-center gap-1">
                            ${stockBadge(s.quantity, s.minimum_stock_qty)}
                            <a href="${ROUTES.productViewBase}/${s.product_id}" target="_blank" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size:11px;">View #${s.product_id}</a>
                        </div>
                    </div>
                    <div class="row g-1 small mb-2">
                        <div class="col-6"><strong>Sale:</strong> ${fmtMoney(s.price)}</div>
                        <div class="col-6"><strong>MRP:</strong> ${fmtMoney(s.mrp)}</div>
                        <div class="col-6"><strong>Purchase:</strong> ${fmtMoney(s.purchase_price)}</div>
                        <div class="col-6"><strong>Tax:</strong> ${s.tax_rate !== null ? fmtNum(s.tax_rate, 2) + '%' : '-'}</div>
                        <div class="col-6"><strong>Batch:</strong> ${esc(s.batch_no || '-')}</div>
                        <div class="col-6"><strong>Label:</strong> ${esc(s.label_code || '-')}</div>
                        <div class="col-6"><strong>Ref:</strong> ${esc(s.label_reference || '-')}</div>
                        <div class="col-6"><strong>Loc:</strong> ${esc(s.item_location || '-')}</div>
                    </div>
                    <div class="mb-2">
                        <div class="small fw-bold mb-1">Barcodes:</div>
                        ${bcList}
                    </div>
                    <div class="bph-mini-pills mt-2">
                        <span class="bph-mini-pill">Sold: ${fmtNum(s.total_sold_qty, 2)} (${s.total_sales_bills} bills)</span>
                        <span class="bph-mini-pill">Purchased: ${fmtNum(s.total_purchased_qty, 2)}</span>
                        <span class="bph-mini-pill">Stock Logs: ${s.inv_count}</span>
                        <span class="bph-mini-pill">BC Logs: ${s.barcode_history_count}</span>
                    </div>
                </div>
            `;
        });
        snapshotsHtml += `</div>`;

        const invList = res.inventory_history || [];
        const bhList = res.barcode_history || [];
        const trList = res.transfer_history || [];
        const saleList = res.sales_history || [];
        const purList = res.purchase_history || [];

        const tabsNav = `
            <div class="bph-modal-tabs">
                <button type="button" class="bph-modal-tab-btn ${modalActiveSubTab === 'stock' ? 'active' : ''}" data-mtab="stock">
                    Stock Movements (${invList.length})
                </button>
                <button type="button" class="bph-modal-tab-btn ${modalActiveSubTab === 'barcode' ? 'active' : ''}" data-mtab="barcode">
                    Barcode &amp; Price History (${bhList.length})
                </button>
                <button type="button" class="bph-modal-tab-btn ${modalActiveSubTab === 'transfer' ? 'active' : ''}" data-mtab="transfer">
                    Branch Transfers (${trList.length})
                </button>
                <button type="button" class="bph-modal-tab-btn ${modalActiveSubTab === 'sales' ? 'active' : ''}" data-mtab="sales">
                    Sales History (${saleList.length})
                </button>
                <button type="button" class="bph-modal-tab-btn ${modalActiveSubTab === 'purchase' ? 'active' : ''}" data-mtab="purchase">
                    Purchase History (${purList.length})
                </button>
            </div>
        `;

        const stockTabHtml = `
            <div class="modal-sub-pane ${modalActiveSubTab === 'stock' ? '' : 'd-none'}" id="mtab-stock">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr><th>Branch</th><th>Type</th><th>Initial &rarr; Current</th><th>Change</th><th>Remarks</th><th>By</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            ${invList.length ? invList.map(r => {
                                const d = Number(r.diff || 0);
                                const dBadge = d > 0 ? `<span class="badge bg-success">+${fmtNum(d, 3)}</span>` : (d < 0 ? `<span class="badge bg-danger">${fmtNum(d, 3)}</span>` : `<span class="badge bg-secondary">0</span>`);
                                return `<tr>
                                    <td><span class="badge bg-light text-dark border">${esc(r.branch_name)}</span></td>
                                    <td><span class="badge bg-warning text-dark">${esc(r.type)}</span>${r.variant_name ? ` <small class="text-muted">(${esc(r.variant_name)})</small>` : ''}</td>
                                    <td>${fmtNum(r.initial_stock, 3)} &rarr; <strong>${fmtNum(r.current_stock, 3)}</strong></td>
                                    <td>${dBadge}</td>
                                    <td>${esc(r.remarks || '-')}</td>
                                    <td>${esc(r.actor_name)}</td>
                                    <td class="text-nowrap">${esc(r.date)}</td>
                                </tr>`;
                            }).join('') : '<tr><td colspan="7" class="text-center text-muted py-3">No stock movement history found.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        const barcodeTabHtml = `
            <div class="modal-sub-pane ${modalActiveSubTab === 'barcode' ? '' : 'd-none'}" id="mtab-barcode">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr><th>Branch</th><th>Old Values</th><th>New Values</th><th>By</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            ${bhList.length ? bhList.map(r => `
                                <tr>
                                    <td><span class="badge bg-light text-dark border">${esc(r.branch_name)}</span></td>
                                    <td>
                                        ${r.old_barcode !== null ? `<div><strong>Barcode:</strong> <code>${esc(r.old_barcode || '-')}</code></div>` : ''}
                                        ${r.old_price !== null ? `<div><strong>Price:</strong> ${fmtMoney(r.old_price)} | <strong>MRP:</strong> ${fmtMoney(r.old_mrp)}</div>` : ''}
                                        ${r.old_batch_no !== null ? `<div><strong>Batch:</strong> ${esc(r.old_batch_no || '-')}</div>` : ''}
                                        ${r.old_label_code !== null ? `<div><strong>Label:</strong> ${esc(r.old_label_code || '-')} | <strong>Ref:</strong> ${esc(r.old_label_reference || '-')}</div>` : ''}
                                        ${r.old_qty !== null ? `<div><strong>Qty:</strong> ${fmtNum(r.old_qty, 2)} ${esc(r.old_unit || '')}</div>` : ''}
                                        ${r.old_barcode_details ? `<div class="mt-1"><strong>Details:</strong>${renderBarcodeDetailsJson(r.old_barcode_details)}</div>` : ''}
                                    </td>
                                    <td>
                                        ${r.new_barcode !== null ? `<div><strong>Barcode:</strong> <code>${esc(r.new_barcode || '-')}</code></div>` : ''}
                                        ${r.new_price !== null ? `<div><strong>Price:</strong> ${fmtMoney(r.new_price)} | <strong>MRP:</strong> ${fmtMoney(r.new_mrp)}</div>` : ''}
                                        ${r.new_batch_no !== null ? `<div><strong>Batch:</strong> ${esc(r.new_batch_no || '-')}</div>` : ''}
                                        ${r.new_label_code !== null ? `<div><strong>Label:</strong> ${esc(r.new_label_code || '-')} | <strong>Ref:</strong> ${esc(r.new_label_reference || '-')}</div>` : ''}
                                        ${r.new_qty !== null ? `<div><strong>Qty:</strong> ${fmtNum(r.new_qty, 2)} ${esc(r.new_unit || '')}</div>` : ''}
                                        ${r.new_barcode_details ? `<div class="mt-1"><strong>Details:</strong>${renderBarcodeDetailsJson(r.new_barcode_details)}</div>` : ''}
                                    </td>
                                    <td>${esc(r.actor_name)}</td>
                                    <td class="text-nowrap">${esc(r.date)}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="5" class="text-center text-muted py-3">No barcode or price history found.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        const transferTabHtml = `
            <div class="modal-sub-pane ${modalActiveSubTab === 'transfer' ? '' : 'd-none'}" id="mtab-transfer">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr><th>From Branch</th><th>To Branch</th><th>Quantity</th><th>Remarks</th><th>By</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            ${trList.length ? trList.map(r => `
                                <tr>
                                    <td><span class="badge bg-light text-dark border">${esc(r.from_branch_name)}</span></td>
                                    <td><span class="badge bg-light text-dark border">${esc(r.to_branch_name)}</span></td>
                                    <td><strong>${fmtNum(r.quantity, 2)}</strong></td>
                                    <td>${esc(r.remarks || '-')}</td>
                                    <td>${esc(r.actor_name)}</td>
                                    <td class="text-nowrap">${esc(r.date)}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="6" class="text-center text-muted py-3">No branch transfers recorded.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        const salesTabHtml = `
            <div class="modal-sub-pane ${modalActiveSubTab === 'sales' ? '' : 'd-none'}" id="mtab-sales">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr><th>Branch</th><th>Bill #</th><th>Customer</th><th>Type</th><th>Qty</th><th>Rate</th><th>Total</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            ${saleList.length ? saleList.map(r => `
                                <tr>
                                    <td><span class="badge bg-light text-dark border">${esc(r.branch_name)}</span></td>
                                    <td><strong>${esc(r.order_number)}</strong></td>
                                    <td>${esc(r.customer_name)}</td>
                                    <td><span class="badge bg-info text-dark">${esc(r.type)}</span></td>
                                    <td>${fmtNum(r.quantity, 3)}${r.free_quantity > 0 ? ` (+${fmtNum(r.free_quantity, 2)} free)` : ''}</td>
                                    <td>${fmtMoney(r.price)}</td>
                                    <td><strong>${fmtMoney(r.total_amount)}</strong></td>
                                    <td class="text-nowrap">${esc(r.date)}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="8" class="text-center text-muted py-3">No sales records found.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        const purTabHtml = `
            <div class="modal-sub-pane ${modalActiveSubTab === 'purchase' ? '' : 'd-none'}" id="mtab-purchase">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="table-light">
                            <tr><th>Branch</th><th>Invoice #</th><th>Vendor</th><th>Qty</th><th>Rate</th><th>Total</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            ${purList.length ? purList.map(r => `
                                <tr>
                                    <td><span class="badge bg-light text-dark border">${esc(r.branch_name)}</span></td>
                                    <td><strong>${esc(r.invoice_number)}</strong>${r.bill_no ? ` <small class="text-muted">(${esc(r.bill_no)})</small>` : ''}</td>
                                    <td>${esc(r.vendor_name)}</td>
                                    <td>${fmtNum(r.quantity, 3)}${r.free_quantity > 0 ? ` (+${fmtNum(r.free_quantity, 2)} free)` : ''}</td>
                                    <td>${fmtMoney(r.price)}</td>
                                    <td><strong>${fmtMoney(r.total_amount)}</strong></td>
                                    <td><span class="badge bg-secondary">${esc(r.payment_status || '-')}</span></td>
                                    <td class="text-nowrap">${esc(r.date)}</td>
                                </tr>
                            `).join('') : '<tr><td colspan="8" class="text-center text-muted py-3">No purchase records found.</td></tr>'}
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        $('#modalProductBody').html(branchFilterHtml + snapshotsHtml + tabsNav + stockTabHtml + barcodeTabHtml + transferTabHtml + salesTabHtml + purTabHtml);
    }

    // ==================== EVENTS ====================
    function syncQuickChips() {
        const val = $('#cmpStockFilter').val();
        $('.bph-chip[data-quick-filter]').removeClass('active').filter(`[data-quick-filter="${val}"]`).addClass('active');
    }

    function switchTab(tab) {
        activeTab = tab;
        $('.bph-nav-btn').removeClass('active').filter(`[data-tab="${tab}"]`).addClass('active');
        $('#tab-pane-compare, #tab-pane-logs').addClass('d-none');
        $(`#tab-pane-${tab}`).removeClass('d-none');

        if (tab === 'compare') loadCompare(cmpPage);
        else if (tab === 'logs') loadLogs(logPage);
    }

    $('.bph-nav-btn').on('click', function () {
        switchTab($(this).data('tab'));
    });

    // Clicking branch card selects Base Branch (and on Logs filters that branch)
    $('#bphBranchCards').on('click', '.bph-branch-card', function () {
        const bid = String($(this).data('branch-id') ?? '');
        $('.bph-branch-card').removeClass('is-active');
        $(this).addClass('is-active');

        $('#logBranchFilter').val(bid);
        if (bid !== '') {
            $('#cmpBaseBranch').val(bid);
        } else {
            $('#cmpBaseBranch').val(String(DEFAULT_BASE_BRANCH_ID));
        }

        if (activeTab === 'compare') loadCompare(1);
        else if (activeTab === 'logs') loadLogs(1);
    });

    // Quick compare chips
    $('.bph-chip[data-quick-filter]').on('click', function () {
        const val = $(this).data('quick-filter');
        $('#cmpStockFilter').val(val);
        syncQuickChips();
        loadCompare(1);
    });

    // Compare filters
    $('#cmpSearch').on('input', function () {
        clearTimeout(searchTimers.cmp);
        searchTimers.cmp = setTimeout(() => loadCompare(1), 350);
    });
    $('#cmpBaseBranch, #cmpCategoryFilter, #cmpBrandFilter, #cmpStockFilter, #cmpSortFilter, #cmpPerPage').on('change', function () {
        if (this.id === 'cmpStockFilter') syncQuickChips();
        loadCompare(1);
    });
    $('#cmpResetBtn').on('click', function () {
        $('#cmpSearch').val('');
        $('#cmpBaseBranch').val(String(DEFAULT_BASE_BRANCH_ID));
        $('#cmpCategoryFilter').val('');
        $('#cmpBrandFilter').val('');
        $('#cmpStockFilter').val('all');
        $('#cmpSortFilter').val('id_desc');
        syncQuickChips();
        $('.bph-branch-card').removeClass('is-active').filter('[data-branch-id=""]').addClass('is-active');
        loadCompare(1);
    });

    // Log filters
    $('.bph-sub-pill[data-log-type]').on('click', function () {
        activeLogType = $(this).data('log-type');
        $('.bph-sub-pill[data-log-type]').removeClass('active');
        $(this).addClass('active');
        loadLogs(1);
    });
    $('#logSearch').on('input', function () {
        clearTimeout(searchTimers.log);
        searchTimers.log = setTimeout(() => loadLogs(1), 350);
    });
    $('#logBranchFilter, #logStartDate, #logEndDate, #logPerPage').on('change', () => loadLogs(1));
    $('#logResetBtn').on('click', function () {
        $('#logSearch').val('');
        $('#logBranchFilter').val('');
        $('#logStartDate').val('');
        $('#logEndDate').val('');
        loadLogs(1);
    });

    // Refresh & CSV export
    $('#bphRefreshBtn').on('click', function () {
        if (activeTab === 'compare') loadCompare(cmpPage);
        else if (activeTab === 'logs') loadLogs(logPage);
    });

    $('#bphExportCsvBtn').on('click', function () {
        const qs = $.param({
            base_branch_id: $('#cmpBaseBranch').val(),
            search: $('#cmpSearch').val().trim(),
            category_name: $('#cmpCategoryFilter').val(),
            brand_name: $('#cmpBrandFilter').val(),
            stock_filter: $('#cmpStockFilter').val(),
            sort: $('#cmpSortFilter').val(),
        });
        window.location.href = ROUTES.exportCsv + '?' + qs;
    });

    // Open Full History Modal & Barcode copy
    $(document).on('click', '.open-full-history', function () {
        const pid = $(this).data('id');
        if (pid) {
            modalActiveSubTab = 'stock';
            loadFullProductHistory(pid, '');
        }
    });

    $(document).on('click', '.copy-barcode-btn', function (e) {
        e.stopPropagation();
        copyText($(this).data('code'));
    });

    $(document).on('click', '.modal-branch-filter', function () {
        const bid = String($(this).data('bid') ?? '');
        if (modalCurrentProductId) {
            loadFullProductHistory(modalCurrentProductId, bid);
        }
    });

    $(document).on('click', '.bph-modal-tab-btn', function () {
        modalActiveSubTab = $(this).data('mtab');
        $('.bph-modal-tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.modal-sub-pane').addClass('d-none');
        $(`#mtab-${modalActiveSubTab}`).removeClass('d-none');
    });

    // Initial load: Branch-Wise Qty & Price Comparison
    loadCompare(1);
});
</script>
@endpush
