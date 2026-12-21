@extends('layout.app')

@section('title', 'Quick Update Products')

@section('content')
    <style>
        .qu-page-card {
            border: 1px solid #ece9f1;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
        }
        .qu-page-card .table thead th {
            white-space: nowrap;
            font-size: 12px;
            font-weight: 700;
            color: #5e5873;
            background: #f8f8f8;
            position: sticky;
            top: 0;
            z-index: 2;
        }
        .qu-page-table-wrap {
            max-height: calc(100vh - 280px);
            overflow: auto;
            border: 1px solid #ece9f1;
            border-radius: 8px;
        }
        .qu-page-card .form-control-sm {
            font-size: 12px;
            min-height: 32px;
        }
        #quickUpdateDetailsModal {
            z-index: 1065;
        }
        .qu-page .select2-container--default .select2-selection--single {
            height: 32px;
            border: 1px solid #ced4da;
            border-radius: 0.2rem;
        }
        .qu-page .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px;
            font-size: 12px;
            padding-left: 8px;
            color: #212529;
        }
        .qu-page .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 30px;
        }
        .select2-container--open {
            z-index: 2000;
        }
        .select2-container--default .select2-selection--single .select2-selection__clear {
            margin-right: 16px;
            color: #dc3545;
            font-weight: 700;
        }
        .qu-brand-none {
            color: #dc3545;
            font-weight: 600;
        }
        .qu-category-create {
            color: #0f766e;
            font-weight: 700;
        }
        .qu-col-menu {
            width: 460px;
            max-width: calc(100vw - 32px);
            max-height: 65vh;
            overflow-y: auto;
            padding: 10px 12px;
            border: 1px solid #ece9f1;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
        }
        .qu-col-menu-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-bottom: 8px;
            margin-bottom: 6px;
            border-bottom: 1px solid #f0eef5;
            font-size: 12px;
            font-weight: 700;
            color: #5e5873;
        }
        .qu-col-menu-head .btn-link {
            font-size: 12px;
            padding: 0 4px;
            text-decoration: none;
        }
        .qu-col-group-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #ff9f43;
            margin: 8px 0 4px;
        }
        .qu-col-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 2px 12px;
        }
        .qu-col-grid label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            padding: 4px 6px;
            border-radius: 6px;
            cursor: pointer;
            margin: 0;
            user-select: none;
        }
        .qu-col-grid label:hover {
            background: #fff6ec;
        }
        .qu-col-grid input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: #ff9f43;
            cursor: pointer;
        }
        #quickUpdateColumnsBtn .badge {
            background: #ff9f43;
            font-size: 10px;
        }
        .qu-bulk-bar {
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
        .qu-bulk-bar.is-visible {
            display: flex;
        }
        .qu-bulk-bar-left {
            font-size: 14px;
            font-weight: 600;
            color: #092C4C;
        }
        .qu-bulk-bar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .qu-product-select,
        #quSelectAll {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: #ff9f43;
            vertical-align: middle;
        }
        #quickUpdateProductsTable tbody tr.qu-row-selected {
            background: #fff8f1 !important;
        }
        .qu-check-col {
            width: 42px;
            min-width: 42px;
            text-align: center !important;
            vertical-align: middle !important;
        }
        .qu-search-wrap {
            position: relative;
        }
        .qu-search-wrap #quickUpdateSearch.has-clear {
            padding-right: 34px;
        }
        .qu-search-clear {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            z-index: 2;
            width: 24px;
            height: 24px;
            display: none;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 50%;
            background: #eef1f5;
            color: #667085;
            font-size: 11px;
            padding: 0;
            line-height: 1;
        }
        .qu-search-clear.is-visible {
            display: inline-flex;
        }
        .qu-search-clear:hover {
            background: #e4e7ec;
            color: #344054;
        }
        .qu-barcode-wrap {
            min-width: 210px;
            max-width: 280px;
        }
        .qu-barcode-group {
            display: flex;
            align-items: center;
            flex-wrap: nowrap;
            gap: 4px;
        }
        .qu-barcode-group .form-control {
            flex: 1;
            min-width: 0;
        }
        .qu-barcode-group .btn {
            flex-shrink: 0;
            height: 32px;
            padding: 0 8px;
            font-size: 11px;
            line-height: 1;
            white-space: nowrap;
        }
        .qu-barcode-chips {
            min-height: 0;
        }
        .barcode-chip {
            display: inline-flex;
            align-items: center;
            background-color: #f1f3f5;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 2px 6px;
            font-size: 11px;
            font-weight: 500;
            color: #495057;
            max-width: 100%;
        }
        .barcode-chip .qu-barcode-remove {
            margin-left: 4px;
            cursor: pointer;
            color: #868e96;
            font-weight: bold;
            line-height: 1;
        }
        .barcode-chip .qu-barcode-remove:hover {
            color: #dc3545;
        }
        .qu-barcode-error {
            font-size: 11px;
            line-height: 1.2;
            margin-top: 2px;
        }

        @media (max-width: 991px) {
            .page-wrapper {
                min-height: auto !important;
            }
            .content {
                padding: 12px !important;
                max-width: 100vw !important;
                overflow-x: hidden !important;
            }
            .qu-page-card {
                max-width: 100% !important;
                overflow: hidden !important;
                margin-bottom: 15px !important;
            }
            .qu-page-card .card-body {
                padding: 12px !important;
                max-width: 100% !important;
            }
            .qu-page-table-wrap {
                width: 100% !important;
                max-width: 100% !important;
                max-height: 65vh !important;
                overflow-x: auto !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch !important;
                display: block !important;
            }
            .page-header {
                margin-bottom: 12px !important;
                flex-wrap: wrap !important;
                gap: 8px !important;
            }
        }

        @media (max-width: 575px) {
            .qu-page-search-row {
                flex-direction: column !important;
                align-items: stretch !important;
                gap: 8px !important;
            }
            .qu-page-search-row > div {
                min-width: 0 !important;
                width: 100% !important;
            }
            .qu-page-search-row button {
                width: 100% !important;
            }
            .qu-page-search-row .d-none-mob {
                display: none !important;
            }
            .qu-col-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        /* ── Resizable table columns ── */
        #quickUpdateProductsTable thead th {
            overflow: visible;
        }

        #quickUpdateProductsTable thead th[data-qu-col-key]:not([data-qu-col-key="__check"]) {
            padding-right: 16px;
        }

        .qu-col-resizer {
            position: absolute;
            top: 0;
            right: -6px;
            width: 12px;
            height: 100%;
            cursor: col-resize;
            z-index: 6;
            touch-action: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s ease;
        }

        #quickUpdateProductsTable thead th:last-child .qu-col-resizer {
            right: 2px;
        }

        .qu-col-resizer::before {
            content: "";
            position: absolute;
            top: 14%;
            bottom: 14%;
            left: 50%;
            width: 1px;
            transform: translateX(-50%);
            background: rgba(100, 116, 139, 0.35);
            transition: background 0.15s ease, top 0.15s ease, bottom 0.15s ease, width 0.15s ease;
        }

        .qu-col-resizer::after {
            content: "";
            position: relative;
            z-index: 1;
            display: block;
            width: 4px;
            height: 18px;
            border-radius: 999px;
            background: #ff9f43;
            opacity: 0.78;
            box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.9);
            transition: all 0.15s ease;
        }

        .qu-col-resizer:hover,
        .qu-col-resizer.is-resizing {
            background: rgba(255, 159, 67, 0.15);
            border-radius: 4px;
        }

        #quickUpdateProductsTable thead th:hover .qu-col-resizer::before,
        .qu-col-resizer:hover::before,
        .qu-col-resizer.is-resizing::before {
            top: 0;
            bottom: 0;
            width: 2px;
            background: #ff9f43;
        }

        #quickUpdateProductsTable thead th:hover .qu-col-resizer::after,
        .qu-col-resizer:hover::after,
        .qu-col-resizer.is-resizing::after {
            width: 5px;
            height: 24px;
            opacity: 1;
            background: #f97316;
            box-shadow: 0 0 0 3px rgba(255, 159, 67, 0.25);
        }

        body.qu-col-resizing,
        body.qu-col-resizing * {
            cursor: col-resize !important;
            user-select: none !important;
            -webkit-user-select: none !important;
        }

        .qu-col-resize-guide {
            position: fixed;
            width: 2px;
            background: #ff9f43;
            z-index: 1060;
            pointer-events: none;
            box-shadow: 0 0 0 1px rgba(255, 159, 67, 0.2);
        }

        .qu-col-resize-badge {
            position: fixed;
            z-index: 1061;
            pointer-events: none;
            background: #1b2850;
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            line-height: 1;
            padding: 4px 8px;
            border-radius: 999px;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.2);
            transform: translate(-50%, -100%);
            white-space: nowrap;
        }

        #quickUpdateProductsTable.qu-cols-resized {
            table-layout: fixed !important;
            max-width: none !important;
            min-width: 0 !important;
        }

        #quickUpdateProductsTable.qu-cols-resized > thead > tr > th {
            box-sizing: border-box !important;
            overflow: visible !important;
            white-space: normal !important;
            word-break: break-word !important;
            overflow-wrap: break-word !important;
            line-height: 1.25;
        }

        #quickUpdateProductsTable.qu-cols-resized > tbody > tr > td:not([colspan]) {
            box-sizing: border-box !important;
            overflow: hidden !important;
        }

        #quickUpdateProductsTable.qu-cols-resized .qu-barcode-wrap {
            min-width: 0 !important;
            max-width: 100% !important;
            width: 100%;
        }

        #quickUpdateProductsTable.qu-cols-resized .select2-container {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
        }

        #quickUpdateProductsTable.qu-cols-resized input.qu-cell {
            min-width: 0;
            width: 100%;
        }
    </style>

    <div class="content">
        <div class="page-header">
            <div class="page-title">
                <h4><i class="fas fa-bolt me-2" style="color:#ff9f43;"></i>Quick Update Products</h4>
            </div>
            <div class="page-btn">
                <a href="{{ route('product.list') }}" class="btn btn-sm btn-secondary"
                    style="height: 35px; display: inline-flex; align-items: center;">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Products
                </a>
            </div>
        </div>

        <div class="card qu-page-card qu-page">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 align-items-end mb-3 qu-page-search-row">
                    <div class="flex-grow-1" style="min-width: 220px;">
                        <label for="quickUpdateSearch" class="form-label mb-1" style="font-size:12px; font-weight:600;">Search</label>
                        <div class="qu-search-wrap">
                            <input type="text" id="quickUpdateSearch" class="form-control form-control-sm"
                                placeholder="Search name, SKU or barcode..." autofocus>
                            <button type="button" id="quSearchClearBtn" class="qu-search-clear" title="Clear search" aria-label="Clear search">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div style="min-width: 180px;">
                        <label for="quickUpdateCategory" class="form-label mb-1" style="font-size:12px; font-weight:600;">Category</label>
                        <select id="quickUpdateCategory" class="form-control form-control-sm qu-category-filter">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="min-width: 140px;">
                        <label for="quickUpdateDateField" class="form-label mb-1" style="font-size:12px; font-weight:600;">Date field</label>
                        <select id="quickUpdateDateField" class="form-control form-control-sm">
                            <option value="created">Created</option>
                            <option value="updated">Updated</option>
                        </select>
                    </div>
                    <div style="min-width: 150px;">
                        <label for="quickUpdateDateFilter" class="form-label mb-1" style="font-size:12px; font-weight:600;">Date</label>
                        <select id="quickUpdateDateFilter" class="form-control form-control-sm">
                            <option value="">All Time</option>
                            <option value="today">Today</option>
                            <option value="yesterday">Yesterday</option>
                            <option value="this_month">This Month</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>
                    <div style="min-width: 220px; display:none;" id="quickUpdateDateRangeWrap">
                        <label class="form-label mb-1" style="font-size:12px; font-weight:600;">From – To</label>
                        <div class="d-flex gap-1">
                            <input type="date" id="quickUpdateDateFrom" class="form-control form-control-sm" max="{{ now('Asia/Kolkata')->format('Y-m-d') }}">
                            <input type="date" id="quickUpdateDateTo" class="form-control form-control-sm" max="{{ now('Asia/Kolkata')->format('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="dropdown">
                        <label class="form-label mb-1 d-block d-none-mob" style="font-size:12px; font-weight:600;">&nbsp;</label>
                        <button type="button" id="quickUpdateColumnsBtn" class="btn btn-sm btn-outline-warning dropdown-toggle"
                            data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                            <i class="fas fa-columns me-1"></i> Columns <span class="badge rounded-pill ms-1" id="quickUpdateColumnsCount">0</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end qu-col-menu" aria-labelledby="quickUpdateColumnsBtn">
                            <div class="qu-col-menu-head">
                                <span>Show fields in list</span>
                                <span>
                                    <button type="button" class="btn btn-link" id="quickUpdateColumnsAll">Select all</button>
                                    <button type="button" class="btn btn-link" id="quickUpdateColumnsDefault">Default</button>
                                    <button type="button" class="btn btn-link text-danger d-none" id="quickUpdateColumnsResetWidths" title="Reset column widths to default">Reset widths</button>
                                </span>
                            </div>
                            <div id="quickUpdateColumnsList"></div>
                        </div>
                    </div>
                    <div>
                        <label class="form-label mb-1 d-block d-none-mob" style="font-size:12px; font-weight:600;">&nbsp;</label>
                        <button type="button" id="quickUpdateRefreshBtn" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    @if (app('hasPermission')(1, 'edit'))
                    <div>
                        <label class="form-label mb-1 d-block d-none-mob" style="font-size:12px; font-weight:600;">&nbsp;</label>
                        <button type="button" id="quFindReplaceBtn" class="btn btn-sm btn-outline-warning" title="Find and replace category, brand or name">
                            <i class="fas fa-exchange-alt me-1"></i> Find &amp; Replace
                        </button>
                    </div>
                    @endif
                </div>

                @if (app('hasPermission')(1, 'edit') || app('hasPermission')(1, 'delete'))
                <div id="quBulkBar" class="qu-bulk-bar" aria-live="polite">
                    <div class="qu-bulk-bar-left">
                        <span id="quBulkCount">0 selected</span>
                    </div>
                    <div class="qu-bulk-bar-actions">
                        @if (app('hasPermission')(1, 'edit'))
                        <button type="button" class="btn btn-sm btn-warning" id="quBulkUpdateBtn" style="color:#fff;">
                            <i class="fas fa-save me-1"></i> Update
                        </button>
                        @endif
                        @if (app('hasPermission')(1, 'delete'))
                        <button type="button" class="btn btn-sm btn-danger" id="quBulkDeleteBtn">
                            <i class="fas fa-trash-alt me-1"></i> Delete
                        </button>
                        @endif
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="quBulkClearBtn">Clear</button>
                    </div>
                </div>
                @endif

                <div class="qu-page-table-wrap table-responsive">
                    <table class="table table-sm table-bordered mb-0 align-middle" id="quickUpdateProductsTable" style="font-size: 12px;">
                        <thead>
                            <tr id="quickUpdateProductsHead"></tr>
                        </thead>
                        <tbody id="quickUpdateProductsBody">
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">Loading products…</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                    <div id="quickUpdatePageInfo" class="text-muted" style="font-size: 12px;">—</div>
                    <nav aria-label="Quick Update pages">
                        <ul class="pagination pagination-sm flex-wrap mb-0" id="quickUpdatePagination">
                            <li class="page-item disabled"><button type="button" class="page-link" id="quickUpdatePrevBtn" disabled>Prev</button></li>
                            <li class="page-item disabled"><button type="button" class="page-link" id="quickUpdateNextBtn" disabled>Next</button></li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- More Details Modal (kept as popup on this page) -->
    <div class="modal fade" id="quickUpdateDetailsModal" tabindex="-1" aria-labelledby="quickUpdateDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header" style="padding: 12px 16px;">
                    <h5 class="modal-title" id="quickUpdateDetailsModalLabel" style="font-weight: 700;">
                        <i class="fas fa-sliders-h me-2" style="color:#ff9f43;"></i>More Details
                        <small class="text-muted ms-2" id="quDetailsProductHint" style="font-size:12px; font-weight:500;"></small>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">x</button>
                </div>
                <div class="modal-body" style="padding: 14px 16px;">
                    <input type="hidden" id="quDetailsProductId" value="">
                    <input type="hidden" id="quDetailsBaseName" value="">
                    <input type="hidden" id="quDetailsBaseSku" value="">
                    <input type="hidden" id="quDetailsBaseBarcode" value="">
                    <input type="hidden" id="quDetailsBaseMrp" value="">
                    <input type="hidden" id="quDetailsBasePrice" value="">
                    <input type="hidden" id="quDetailsBaseWholesale" value="">
                    <input type="hidden" id="quDetailsBasePurchase" value="">
                    <input type="hidden" id="quDetailsBaseQty" value="">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Category</label>
                            <select id="quDetailsCategory" class="form-control form-control-sm qu-category">
                                <option value="">Select Category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Search or type a new name to create category here.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Brand</label>
                            <select id="quDetailsBrand" class="form-control form-control-sm">
                                <option value=""></option>
                                <option value="__none__">No brand</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->name }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Choose No brand to remove it, or type a new name to create it here.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">HSN Code</label>
                            <input type="text" id="quDetailsHsn" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Product Code</label>
                            <input type="text" id="quDetailsProductCode" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Batch No</label>
                            <input type="text" id="quDetailsBatch" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Specific Qty</label>
                            <input type="text" id="quDetailsSpecificQty" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Label Code</label>
                            <input type="text" id="quDetailsLabelCode" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Label Reference</label>
                            <input type="text" id="quDetailsLabelRef" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Item Location</label>
                            <input type="text" id="quDetailsLocation" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Min Stock Qty</label>
                            <input type="number" step="0.01" min="0" id="quDetailsMinStock" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Cost Price</label>
                            <input type="number" step="0.01" min="0" id="quDetailsCost" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Landing Cost</label>
                            <input type="number" step="0.01" min="0" id="quDetailsLanding" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Rate 2 Price</label>
                            <input type="number" step="0.01" min="0" id="quDetailsRate2Price" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Rate 2 MRP</label>
                            <input type="number" step="0.01" min="0" id="quDetailsRate2Mrp" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                        @include('product.partials.second-rate', ['quick' => true])
                        <div class="col-12">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Description</label>
                            <textarea id="quDetailsDescription" class="form-control form-control-sm" rows="2" placeholder="Optional notes…"></textarea>
                        </div>
                    </div>
                    <div id="quDetailsLoading" class="text-center text-muted py-3 d-none">
                        <i class="fas fa-spinner fa-spin me-1"></i> Loading details…
                    </div>
                </div>
                <div class="modal-footer" style="padding: 10px 16px;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-warning" id="quDetailsSaveBtn" style="color:#fff;">
                        <i class="fas fa-save me-1"></i> Update Details
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Find & Replace (fills table cells + selects rows; save with bulk Update) -->
    <div class="modal fade" id="quFindReplaceModal" tabindex="-1" aria-labelledby="quFindReplaceModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="padding: 12px 16px;">
                    <h5 class="modal-title" id="quFindReplaceModalLabel" style="font-weight: 700;">
                        <i class="fas fa-exchange-alt me-2" style="color:#ff9f43;"></i>Find &amp; Replace
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">x</button>
                </div>
                <div class="modal-body" style="padding: 14px 16px;">
                    <div class="alert alert-warning py-2 px-3 mb-3" style="font-size:12px;" id="quFrScopeHint">
                        <strong>Selected items / Whole page:</strong> fills the table first — then click <strong>Update</strong> to save.<br>
                        <strong>Whole data:</strong> shows the matching list first — remove any rows you do not want, then save.
                    </div>
                    <div class="mb-2">
                        <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Field</label>
                        <select id="quFrField" class="form-control form-control-sm">
                            <optgroup label="Basic">
                                <option value="category">Category</option>
                                <option value="brand">Brand</option>
                                <option value="name">Name</option>
                                <option value="name_hindi">Hindi Name</option>
                                <option value="sku">SKU</option>
                                <option value="barcode">Barcode</option>
                            </optgroup>
                            <optgroup label="Price &amp; Stock">
                                <option value="mrp">MRP</option>
                                <option value="price">Price</option>
                                <option value="purchase">Purchase</option>
                                <option value="qty">Qty</option>
                                <option value="cost_price">Cost Price</option>
                                <option value="landing_cost">Landing Cost</option>
                                <option value="minimum_stock_qty">Min Stock Qty</option>
                            </optgroup>
                            <optgroup label="Details">
                                <option value="hsn_code">HSN Code</option>
                                <option value="product_code">Product Code</option>
                                <option value="batch_no">Batch No</option>
                                <option value="specific_qty">Specific Qty</option>
                                <option value="label_code">Label Code</option>
                                <option value="label_reference">Label Reference</option>
                                <option value="item_location">Item Location</option>
                                <option value="description">Description</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="mb-2" id="quFrFindWrap">
                        <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Find</label>
                        <div class="qu-fr-field-box" data-fr-kind="category">
                            <select id="quFrFindCategory" class="form-control form-control-sm">
                                <option value="">Any (all in scope)</option>
                                <option value="__none__">No category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="qu-fr-field-box d-none" data-fr-kind="brand">
                            <select id="quFrFindBrand" class="form-control form-control-sm">
                                <option value="">Any (all in scope)</option>
                                <option value="__none__">No brand</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="qu-fr-field-box d-none" data-fr-kind="text">
                            <input type="text" id="quFrFindText" class="form-control form-control-sm" placeholder="Text to find (leave blank = all in scope)…">
                        </div>
                        <div class="qu-fr-field-box d-none" data-fr-kind="number">
                            <input type="number" step="any" id="quFrFindNumber" class="form-control form-control-sm" placeholder="Exact value (leave blank = all in scope)…">
                        </div>
                        <small class="text-muted d-block mt-1" id="quFrFindHint">Leave blank to set every product in the chosen scope.</small>
                    </div>
                    <div class="mb-2" id="quFrReplaceWrap">
                        <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Replace with</label>
                        <div class="qu-fr-field-box" data-fr-kind="category">
                            <select id="quFrReplaceCategory" class="form-control form-control-sm">
                                <option value="">Clear category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="qu-fr-field-box d-none" data-fr-kind="brand">
                            <select id="quFrReplaceBrand" class="form-control form-control-sm">
                                <option value="__none__">No brand</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="qu-fr-field-box d-none" data-fr-kind="text">
                            <input type="text" id="quFrReplaceText" class="form-control form-control-sm" placeholder="New value / replacement text…">
                        </div>
                        <div class="qu-fr-field-box d-none" data-fr-kind="number">
                            <input type="number" step="any" id="quFrReplaceNumber" class="form-control form-control-sm" placeholder="New number…">
                        </div>
                        <small class="text-muted d-block mt-1" id="quFrReplaceHint">Pick a value, or type a new name to create it.</small>
                    </div>
                    <div class="mb-2 d-none" id="quFrMatchWrap">
                        <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Text match</label>
                        <select id="quFrMatchMode" class="form-control form-control-sm">
                            <option value="contains">Contains (replace text inside)</option>
                            <option value="exact">Exact value (set whole field)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Apply to</label>
                        <select id="quFrScope" class="form-control form-control-sm">
                            <option value="selected">Selected items</option>
                            <option value="page">Whole page</option>
                            <option value="filtered">Whole data (all pages)</option>
                        </select>
                        <small class="text-muted d-block mt-1" id="quFrScopeHelp">
                            <strong>Selected items</strong> = checked rows.
                            <strong>Whole page</strong> = rows on this screen.
                            <strong>Whole data</strong> = every matching product across all pages (uses search + category + date filters).
                        </small>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Date field</label>
                            <select id="quFrDateField" class="form-control form-control-sm">
                                <option value="created">Created</option>
                                <option value="updated">Updated</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">Date</label>
                            <select id="quFrDateFilter" class="form-control form-control-sm">
                                <option value="">All Time</option>
                                <option value="today">Today</option>
                                <option value="yesterday">Yesterday</option>
                                <option value="this_month">This Month</option>
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>
                        <div class="col-md-4" id="quFrDateRangeWrap" style="display:none;">
                            <label class="form-label mb-1" style="font-size:12px; font-weight:600;">From – To</label>
                            <div class="d-flex gap-1">
                                <input type="date" id="quFrDateFrom" class="form-control form-control-sm" max="{{ now('Asia/Kolkata')->format('Y-m-d') }}">
                                <input type="date" id="quFrDateTo" class="form-control form-control-sm" max="{{ now('Asia/Kolkata')->format('Y-m-d') }}">
                            </div>
                        </div>
                    </div>
                    <div id="quFrPreview" class="alert alert-light border py-2 px-3 mb-0 d-none" style="font-size:12px;"></div>
                </div>
                <div class="modal-footer" style="padding: 10px 16px;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="quFrPreviewBtn">
                        <i class="fas fa-search me-1"></i> Preview
                    </button>
                    <button type="button" class="btn btn-sm btn-warning" id="quFrApplyBtn" style="color:#fff;">
                        <i class="fas fa-check me-1"></i> Apply to table
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Find & Replace review: show matched items, allow remove before save -->
    <div class="modal fade" id="quFrReviewModal" tabindex="-1" aria-labelledby="quFrReviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="padding: 12px 16px;">
                    <h5 class="modal-title" id="quFrReviewModalLabel" style="font-weight: 700;">
                        <i class="fas fa-list-check me-2" style="color:#ff9f43;"></i>Review items to update
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">x</button>
                </div>
                <div class="modal-body" style="padding: 14px 16px;">
                    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-2">
                        <div style="font-size:12px;" id="quFrReviewSummary" class="text-muted">—</div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="quFrReviewSelectAll">Select all</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="quFrReviewClear">Clear</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="quFrReviewRemoveUnchecked" title="Remove unchecked from list">Remove unchecked</button>
                        </div>
                    </div>
                    <div class="mb-2">
                        <input type="text" id="quFrReviewSearch" class="form-control form-control-sm" placeholder="Filter list by name or SKU…">
                    </div>
                    <div class="table-responsive" style="max-height: 420px;">
                        <table class="table table-sm table-bordered align-middle mb-0" style="font-size:12px;">
                            <thead class="table-light" style="position: sticky; top: 0; z-index: 1;">
                                <tr>
                                    <th style="width:36px;"><input type="checkbox" id="quFrReviewCheckAll" checked></th>
                                    <th>Name</th>
                                    <th style="width:100px;">SKU</th>
                                    <th>Current</th>
                                    <th>After</th>
                                    <th style="width:70px;"></th>
                                </tr>
                            </thead>
                            <tbody id="quFrReviewBody"></tbody>
                        </table>
                    </div>
                    <small class="text-muted d-block mt-2" id="quFrReviewNote">Uncheck or remove rows you do not want to update.</small>
                </div>
                <div class="modal-footer" style="padding: 10px 16px;">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Back</button>
                    <button type="button" class="btn btn-sm btn-warning" id="quFrReviewSaveBtn" style="color:#fff;">
                        <i class="fas fa-save me-1"></i> Update <span id="quFrReviewSaveCount">0</span> items
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            var authToken = localStorage.getItem('authToken');
            var quBrands = @json($brands->map(fn ($brand) => ['id' => $brand->id, 'name' => $brand->name])->values());

            function findBrandByName(name) {
                var key = String(name || '').trim().toLowerCase();
                if (!key) return null;
                for (var i = 0; i < quBrands.length; i++) {
                    if (String(quBrands[i].name || '').trim().toLowerCase() === key) {
                        return quBrands[i];
                    }
                }
                return null;
            }

            function addBrandOption(name, id) {
                name = String(name || '').trim();
                if (!name) return;
                id = id != null && id !== '' ? String(id) : '';
                $('#quDetailsBrand, #quickUpdateProductsBody .qu-brand').each(function() {
                    var $sel = $(this);
                    var exists = false;
                    $sel.find('option').each(function() {
                        if ($(this).val() === name) exists = true;
                    });
                    if (!exists) {
                        $sel.append(new Option(name, name, false, false));
                    }
                });
                if (id) {
                    $('#quFrFindBrand, #quFrReplaceBrand').each(function() {
                        var $sel = $(this);
                        if ($sel.find('option[value="' + id.replace(/"/g, '\\"') + '"]').length) return;
                        $sel.append($('<option></option>').attr('value', id).text(name));
                    });
                }
            }

            function brandFieldValue($sel) {
                var val = ($sel && $sel.length) ? $sel.val() : '';
                if (val == null || val === '' || val === '__none__') return '';
                return String(val).trim();
            }

            function setBrandValue($sel, name) {
                name = String(name || '').trim();
                if (name === '__none__') name = '';
                if (!$sel || !$sel.length) return;
                if (name) {
                    var exists = false;
                    $sel.find('option').each(function() {
                        if ($(this).val() === name) exists = true;
                    });
                    if (!exists) {
                        $sel.append(new Option(name, name, true, true));
                    }
                }
                $sel.val(name).trigger('change');
            }

            function destroyBrandSelects($scope) {
                $scope.find('.qu-brand').each(function() {
                    if ($(this).data('select2')) {
                        $(this).select2('destroy');
                    }
                });
            }

            function initBrandSelect($selects, inModal) {
                if (!$.fn.select2) return;
                $selects.each(function() {
                    var $el = $(this);
                    if ($el.data('select2')) return;
                    $el.select2({
                        tags: true,
                        placeholder: 'Type or select',
                        allowClear: true,
                        width: '100%',
                        dropdownParent: inModal ? $('#quickUpdateDetailsModal') : $(document.body),
                        templateResult: function(item) {
                            if (item.id === '__none__') {
                                return $('<span class="qu-brand-none">No brand</span>');
                            }
                            return item.text;
                        },
                        templateSelection: function(item) {
                            if (item.id === '__none__') {
                                return 'No brand';
                            }
                            return item.text;
                        },
                        matcher: function(params, data) {
                            if (data.id === '__none__') return data;
                            if ($.trim(params.term || '') === '') return data;
                            if (typeof data.text === 'undefined') return null;
                            if (String(data.text).toLowerCase().indexOf(String(params.term).toLowerCase()) > -1) {
                                return data;
                            }
                            return null;
                        },
                        createTag: function(params) {
                            var term = $.trim(params.term || '');
                            if (!term) return null;
                            return { id: term, text: term, newTag: true };
                        }
                    });
                });
            }

            function brandSelectHtml(selectedName) {
                selectedName = String(selectedName || '').trim();
                var html = '<select class="form-control form-control-sm qu-brand"><option value=""></option><option value="__none__">No brand</option>';
                var matched = false;
                quBrands.forEach(function(b) {
                    var name = String(b.name || '');
                    var sel = (name === selectedName) ? ' selected' : '';
                    if (sel) matched = true;
                    html += '<option value="' + escapeHtml(name) + '"' + sel + '>' + escapeHtml(name) + '</option>';
                });
                if (selectedName && !matched) {
                    html += '<option value="' + escapeHtml(selectedName) + '" selected>' + escapeHtml(selectedName) + '</option>';
                }
                html += '</select>';
                return html;
            }

            function rememberBrand(brand) {
                if (!brand || !brand.id) return;
                var name = String(brand.name || '').trim();
                if (!findBrandByName(name)) {
                    quBrands.push({ id: brand.id, name: name });
                    addBrandOption(name, brand.id);
                } else {
                    addBrandOption(name, brand.id);
                }
            }

            function ensureBrandId(name) {
                name = String(name || '').trim();
                var deferred = $.Deferred();
                if (!name) {
                    deferred.resolve('');
                    return deferred.promise();
                }
                var existing = findBrandByName(name);
                if (existing) {
                    deferred.resolve(String(existing.id));
                    return deferred.promise();
                }
                $.ajax({
                    url: '/api/addBrand',
                    method: 'POST',
                    data: {
                        name: name,
                        sub_admin_id: localStorage.getItem('selectedSubAdminId') || '',
                        selectedSubAdminId: localStorage.getItem('selectedSubAdminId') || ''
                    },
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        var brand = (res && (res.brand || res.data)) ? (res.brand || res.data) : null;
                        if (!brand || !brand.id) {
                            deferred.reject({ message: 'Could not create brand.' });
                            return;
                        }
                        rememberBrand(brand);
                        deferred.resolve(String(brand.id));
                    },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                            ? (xhr.responseJSON.message || xhr.responseJSON.error)
                            : 'Could not create brand.';
                        if (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.name) {
                            msg = xhr.responseJSON.errors.name[0];
                        }
                        if (xhr.status === 422) {
                            var again = findBrandByName(name);
                            if (again) {
                                deferred.resolve(String(again.id));
                                return;
                            }
                        }
                        deferred.reject({ message: msg });
                    }
                });
                return deferred.promise();
            }
            var quPage = 1;
            var quLastPage = 1;
            var quPerPage = 25;
            var quSearchTimer = null;
            var quLoading = false;
            var quCategories = {{ \Illuminate\Support\Js::from($categories->map(fn ($category) => ['id' => $category->id, 'name' => $category->name])->values()) }};
            var quRows = [];
            var quRowData = {};
            var quDrafts = {};
            var quMediaDrafts = {};
            var quUnits = {{ \Illuminate\Support\Js::from($units->map(fn ($unit) => [$unit->id, $unit->unit_name])->values()) }};
            var quVendors = {{ \Illuminate\Support\Js::from($vendors->map(fn ($vendor) => [$vendor->id, $vendor->name])->values()) }};
            var quCreators = {{ \Illuminate\Support\Js::from($creators->map(fn ($creator) => [$creator->id, $creator->name])->values()) }};
            var quTaxRates = {{ \Illuminate\Support\Js::from($taxRates->map(fn ($tax) => [$tax->id, $tax->tax_name . ' (' . $tax->tax_rate . '%)'])->values()) }};
            var QU_COLUMNS_STORAGE = 'quickUpdateColumns.v1';
            var QU_WIDTHS_STORAGE = 'quickUpdateColumnWidths.v1';

            function loadColumnWidths() {
                try {
                    var saved = JSON.parse(localStorage.getItem(QU_WIDTHS_STORAGE) || 'null');
                    if (saved && typeof saved === 'object' && !Array.isArray(saved)) {
                        var cleaned = {};
                        Object.keys(saved).forEach(function(k) {
                            var w = Number(saved[k]);
                            if (isFinite(w) && w >= 36 && w <= 1200) {
                                cleaned[k] = Math.round(w);
                            }
                        });
                        return cleaned;
                    }
                } catch (e) {}
                return {};
            }

            function saveColumnWidths() {
                try {
                    if (Object.keys(quColWidths).length === 0) {
                        localStorage.removeItem(QU_WIDTHS_STORAGE);
                    } else {
                        localStorage.setItem(QU_WIDTHS_STORAGE, JSON.stringify(quColWidths));
                    }
                } catch (e) {}
            }

            var quColWidths = loadColumnWidths();
            var quCategoryCreateBusy = false;

            function findCategoryByName(name) {
                name = String(name || '').trim().toLowerCase();
                if (!name) return null;
                return quCategories.filter(function(c) {
                    return String(c.name || '').trim().toLowerCase() === name;
                })[0] || null;
            }

            function findCategoryById(id) {
                id = String(id || '');
                if (!id) return null;
                return quCategories.filter(function(c) {
                    return String(c.id) === id;
                })[0] || null;
            }

            function addCategoryOption(id, name) {
                id = String(id || '');
                name = String(name || '').trim();
                if (!id || !name) return;
                var selectors = '#quDetailsCategory, #quickUpdateCategory, #quFrFindCategory, #quFrReplaceCategory, #quickUpdateProductsBody .qu-category';
                $(selectors).each(function() {
                    var $sel = $(this);
                    if ($sel.find('option[value="' + id.replace(/"/g, '\\"') + '"]').length) return;
                    $sel.append($('<option></option>').attr('value', id).text(name));
                });
            }

            function rememberCategory(category) {
                if (!category || !category.id) return;
                var id = String(category.id);
                var name = String(category.name || '').trim();
                if (!name) return;
                if (!findCategoryById(id)) {
                    quCategories.push({ id: category.id, name: name });
                }
                addCategoryOption(id, name);
            }

            function ensureCategoryId(nameOrId) {
                var deferred = $.Deferred();
                var raw = String(nameOrId || '').trim();
                if (!raw) {
                    deferred.resolve('');
                    return deferred.promise();
                }
                if (/^\d+$/.test(raw) && findCategoryById(raw)) {
                    deferred.resolve(raw);
                    return deferred.promise();
                }
                var name = raw.replace(/^__new__:/, '').trim();
                var existing = findCategoryByName(name);
                if (existing) {
                    deferred.resolve(String(existing.id));
                    return deferred.promise();
                }
                $.ajax({
                    url: '/api/addcategory',
                    method: 'POST',
                    data: {
                        name: name,
                        sub_admin_id: localStorage.getItem('selectedSubAdminId') || '',
                        selectedSubAdminId: localStorage.getItem('selectedSubAdminId') || ''
                    },
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        var category = (res && res.category) ? res.category : null;
                        if (!category || !category.id) {
                            deferred.reject({ message: 'Could not create category.' });
                            return;
                        }
                        rememberCategory(category);
                        deferred.resolve(String(category.id));
                    },
                    error: function(xhr) {
                        var msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                            ? (xhr.responseJSON.message || xhr.responseJSON.error)
                            : 'Could not create category.';
                        if (xhr.responseJSON && xhr.responseJSON.errors && xhr.responseJSON.errors.name) {
                            msg = xhr.responseJSON.errors.name[0];
                        }
                        if (xhr.status === 422) {
                            var again = findCategoryByName(name);
                            if (again) {
                                deferred.resolve(String(again.id));
                                return;
                            }
                        }
                        deferred.reject({ message: msg });
                    }
                });
                return deferred.promise();
            }

            function destroyCategorySelects($scope) {
                $scope.find('.qu-category').each(function() {
                    if ($(this).data('select2')) {
                        $(this).select2('destroy');
                    }
                });
            }

            function initCategorySelect($selects, opts) {
                if (!$.fn.select2) return;
                opts = opts || {};
                var allowCreate = opts.allowCreate !== false;
                var inModal = !!opts.inModal;
                $selects.each(function() {
                    var $el = $(this);
                    if ($el.data('select2')) return;
                    $el.select2({
                        tags: allowCreate,
                        placeholder: allowCreate ? 'Search or create category' : 'Search category',
                        allowClear: true,
                        width: '100%',
                        dropdownParent: inModal ? $('#quickUpdateDetailsModal') : $(document.body),
                        templateResult: function(item) {
                            if (!item.id) return item.text;
                            if (item.newTag || String(item.id).indexOf('__new__:') === 0) {
                                return $('<span class="qu-category-create"></span>').text(item.text);
                            }
                            return item.text;
                        },
                        templateSelection: function(item) {
                            if (item.newTag || String(item.id || '').indexOf('__new__:') === 0) {
                                return String(item.categoryName || item.text || '').replace(/^\+ Create\s*"?|"?$/g, '') || item.text;
                            }
                            return item.text;
                        },
                        createTag: function(params) {
                            if (!allowCreate) return null;
                            var term = $.trim(params.term || '');
                            if (!term) return null;
                            if (findCategoryByName(term)) return null;
                            return {
                                id: '__new__:' + term,
                                text: '+ Create "' + term + '"',
                                newTag: true,
                                categoryName: term
                            };
                        }
                    });

                    if (!allowCreate) return;

                    $el.off('select2:select.quCategoryCreate').on('select2:select.quCategoryCreate', function(e) {
                        var data = e.params && e.params.data ? e.params.data : null;
                        if (!data || !(data.newTag || String(data.id || '').indexOf('__new__:') === 0)) {
                            return;
                        }
                        if (quCategoryCreateBusy) return;
                        var name = String(data.categoryName || String(data.id || '').replace(/^__new__:/, '')).trim();
                        if (!name) return;
                        var $this = $(this);
                        quCategoryCreateBusy = true;
                        $this.prop('disabled', true);
                        ensureCategoryId(name).done(function(id) {
                            $this.find('option[value^="__new__:"]').remove();
                            if (!$this.find('option[value="' + String(id).replace(/"/g, '\\"') + '"]').length) {
                                $this.append($('<option></option>').attr('value', id).text(name));
                            }
                            $this.val(String(id)).trigger('change');
                        }).fail(function(err) {
                            $this.find('option[value^="__new__:"]').remove();
                            $this.val('').trigger('change');
                            Swal.fire({
                                title: 'Category',
                                text: (err && err.message) || 'Could not create category.',
                                icon: 'error',
                                confirmButtonColor: '#ff9f43'
                            });
                        }).always(function() {
                            quCategoryCreateBusy = false;
                            $this.prop('disabled', false);
                        });
                    });
                });
            }

            function numCol(key, label, field, width, getter) {
                return {
                    key: key, label: label, field: field, type: 'number', width: width || 90,
                    get: getter || function(p) { return numOrEmpty(p[field]); }
                };
            }
            function textCol(key, label, field, width) {
                return {
                    key: key, label: label, field: field, type: 'text', width: width || 110,
                    get: function(p) { return p[field] == null ? '' : p[field]; }
                };
            }

            function quArray(value) {
                if (typeof value === 'string') {
                    try { value = JSON.parse(value); } catch (_) { return []; }
                }
                return Array.isArray(value) ? value : [];
            }

            function quMarkup(price, amount, wholesale) {
                if (!(Number(price) > 0) || amount == null || amount === '') return '';
                return Math.round((wholesale ? price - amount : amount - price) / price * 10000) / 100;
            }

            function quMarkupAmount(price, percent, wholesale) {
                var amount = Math.max(0, Number(price) * (1 + (wholesale ? -1 : 1) * Number(percent) / 100));
                return Number(amount.toFixed(2));
            }

            function quField(field, label, group, options) {
                return $.extend(textCol(field, label, field, 150), { group: group }, options);
            }

            var quYesNo = [['1', 'Yes'], ['0', 'No']];
            function quBoolean(value) {
                return [true, 1, '1', 'true'].includes(value) ? '1' : '0';
            }

            @include('product.partials.form-column-options')
            @include('product.partials.database-columns')

            var QU_COLUMNS = [
                $.extend(textCol('name', 'Name', 'name', 200), { group: 'Basic', def: true }),
                $.extend(textCol('name_hindi', 'Hindi Name', 'name_hindi', 180), { group: 'Basic' }),
                $.extend(textCol('sku', 'SKU', 'SKU', 90), { group: 'Basic', def: true }),
                $.extend(textCol('barcode', 'Barcode', 'barcode', 240), { group: 'Basic', def: true, type: 'barcode' }),
                { key: 'brand', label: 'Brand', field: 'brand_id', type: 'brand', width: 160, group: 'Basic', def: true, modal: '#quDetailsBrand',
                    get: function(p) { return productBrandName(p); } },
                { key: 'category', label: 'Category', field: 'category_id', type: 'category', width: 180, group: 'Basic', modal: '#quDetailsCategory',
                    get: function(p) { return p.category_id ? String(p.category_id) : ''; } },
                quField('subcategory', 'Subcategory', 'Basic', {
                    field: 'sub_category_id',
                    type: 'readonly',
                    get: function(p) { return p.subcategory?.name || ''; }
                }),
                $.extend(numCol('mrp', 'MRP', 'mrp', 90), { group: 'Price & Stock', def: true }),
                $.extend(numCol('price', 'Price', 'price', 90), { group: 'Price & Stock', def: true }),
                $.extend(numCol('wholesale', 'Wholesale', 'wholesale_price', 100, function(p) { return numOrEmpty(productWholesalePrice(p)); }), { group: 'Price & Stock', def: true }),
                $.extend(numCol('purchase', 'Purchase', 'purchase_price', 100), { group: 'Price & Stock', def: true }),
                $.extend(numCol('qty', 'Qty', 'quantity', 80), { group: 'Price & Stock', def: true }),
                $.extend(numCol('minimum_stock_qty', 'Min Stock Qty', 'minimum_stock_qty', 100), { group: 'Price & Stock', modal: '#quDetailsMinStock' }),
                $.extend(textCol('hsn_code', 'HSN Code', 'hsn_code', 110), { group: 'Details', modal: '#quDetailsHsn' }),
                $.extend(textCol('batch_no', 'Batch No', 'batch_no', 110), { group: 'Details', modal: '#quDetailsBatch' }),
                $.extend(textCol('specific_qty', 'Other', 'specific_qty', 100), { group: 'Details', modal: '#quDetailsSpecificQty' }),
                $.extend(textCol('item_location', 'Item Location', 'item_location', 120), { group: 'Details', modal: '#quDetailsLocation' }),
                $.extend(textCol('description', 'Description', 'description', 220), { group: 'Details', modal: '#quDetailsDescription' })
            ];
            QU_COLUMNS.push(
                quField('images', 'Product Images', 'Basic', { type: 'file', width: 215, get: function(p) { return p.images ? quArray(p.image_url) : []; } }),
                quField('video', 'Product Video', 'Basic', { type: 'file', width: 215, get: function(p) { return p.video_url ? [p.video_url] : []; } }),
                quField('item_type', 'Product Type', 'Basic', {
                    choices: productFormColumnOptions.variants ? [['normal', 'Normal Product'], ['variant', 'Variant Product']] : [['normal', 'Normal Product']],
                    get: function(p) { return p.item_type || 'normal'; }
                }),
                quField('branch', 'Branch', 'Basic', { field: 'branch_id', type: 'readonly', get: function(p) { return p.branch?.name; } }),
                quField('unit_id', 'Unit', 'Basic', { choices: quUnits, choiceLabel: function(p) { return p.unit?.unit_name; } }),
                quField('mrp_markup', 'MRP Markup (%)', 'Price & Stock', { type: 'number', get: function(p) { return quMarkup(p.price, p.mrp, false); } }),
                quField('wholesale_markup', 'Wholesale Markup (%)', 'Price & Stock', { type: 'number', get: function(p) { return quMarkup(p.price, productWholesalePrice(p), true); } }),
                quField('availablility', 'Stock', 'Price & Stock', {
                    field: 'stock_override', type: 'select', choiceRequired: true, def: true,
                    choices: [['auto', 'Automatic'], ['in_stock', 'In Stock'], ['out_stock', 'Out of Stock']],
                    get: function(p) { return p.stock_override || 'auto'; }
                }),
                quField('secondary_unit_id', 'Secondary Unit', 'Price & Stock', { choices: quUnits, choiceLabel: function(p) { return p.secondary_unit?.unit_name; } }),
                quField('conversion_rate', 'Conversion Rate', 'Price & Stock', { type: 'number', step: '0.0001' }),
                quField('status', 'Status', 'Details', { choices: [['active', 'Active'], ['inactive', 'Inactive']] }),
                quField('gst_option', 'GST Option', 'Details', { choices: [['with_gst', 'With GST'], ['without_gst', 'Without GST']] }),
                quField('product_gst_ids', 'Product GST', 'Details', {
                    choices: quTaxRates,
                    multiple: true,
                    get: function(p) {
                        return quArray(p.product_gst).map(function(tax) { return tax?.tax_id ?? tax; }).filter(Boolean).join(',');
                    },
                    choiceLabel: function(p, id) {
                        var tax = quArray(p.product_gst).find(function(entry) { return String(entry?.tax_id) === id; });
                        return tax?.tax_name;
                    }
                }),
                quField('tax_rate', 'Tax Rate (%)', 'Details', { type: 'number' }),
                quField('discount_type', 'Discount Type', 'Details', { choices: [['percentage', 'Percentage'], ['amount', 'Amount']] }),
                quField('sale_discount', 'Sale Discount', 'Details', { type: 'number' }),
                quField('inclusive_of_tax', 'Inclusive of Tax', 'Details', { choices: quYesNo, get: function(p) { return quBoolean(p.inclusive_of_tax); } }),
                quField('imei_no', 'IMEI No / Serial Numbers', 'Details', { type: 'textarea', width: 210, get: function(p) { return quArray(p.imei_no).join(', '); } }),
                quField('is_rent_available', 'Available for Rent', 'Rental', { choices: quYesNo, get: function(p) { return quBoolean(p.is_rent_available); } }),
                quField('rent_period', 'Rent Type', 'Rental', { choices: ['hour', 'day', 'week', 'month', 'year'].map(function(period) {
                    return [period, period[0].toUpperCase() + period.slice(1)];
                }) }),
                quField('rent_price', 'Rent Price', 'Rental', { type: 'number' })
            );

            [
                { group: 'Extra MRP & Rate', source: 'rate_edits', fields: [
                    ['name','Name','text'], ['price','Price','number'], ['mrp','MRP','number'],
                    ['mrp_markup','MRP Markup (%)','number'], ['qty','Qty','number'], ['color','Color','text'],
                    ['wholesale','Wholesale','number'], ['wholesale_markup','Wholesale Markup (%)','number'], ['online','Online','select']
                ] },
                { group: 'Variants', source: 'variant_edits', fields: [
                    ['size','Size','text'], ['color','Color','text'], ['qty','Qty','number'],
                    ['price','Price','number'], ['purchase_price','Purchase Price','number'], ['barcode','Barcode','text']
                ] }
            ].forEach(function(group) {
                group.fields.forEach(function(field) {
                    var key = group.source + '_' + field[0];
                    QU_COLUMNS.push(quField(key, (group.source === 'rate_edits' ? 'Extra Rate ' : 'Variant ') + field[1], group.group, {
                        repeat: group.source, property: field[0], type: field[2], choices: field[2] === 'select' ? quYesNo : null,
                        step: group.source === 'variant_edits' && field[0] === 'qty' ? '1' : '0.01',
                        get: function(p) {
                            return JSON.stringify(quRepeatedRows(p, group.source).map(function(entry) {
                                var value = entry.row[field[0]];
                                if (field[0] === 'online') value = quBoolean(value);
                                if (field[0] === 'mrp_markup') value = quMarkup(entry.row.price, entry.row.mrp, false);
                                if (field[0] === 'wholesale_markup') value = quMarkup(entry.row.price, entry.row.wholesale, true);
                                return [String(entry.id), value == null ? '' : String(value)];
                            }));
                        }
                    }));
                });
            });

            function quRepeatedRows(product, source) {
                if (source === 'variant_edits') {
                    return quArray(product.variants).map(function(row) { return { id: row.id, row: row }; });
                }
                return quArray(product.selling_prices).map(function(row, index) { return { id: index, row: row }; })
                    .filter(function(entry) {
                        return entry.row && entry.row.name && !/^rate\s*1$/i.test(entry.row.name) && !/wholesale/i.test(entry.row.name);
                    });
            }
            var quDatabaseFieldsShown = new Set(QU_COLUMNS.map(function(column) { return column.field; }));
            quDatabaseFieldsShown.add('availablility');
            quDatabaseFieldsShown.add('product_gst');
            var quEditableDatabaseFields = {
                vendor_id: {
                    choices: quVendors,
                    emptyLabel: 'No vendor assigned',
                    get: function(p) { return p.vendor?.id ?? ''; },
                    choiceLabel: function(p) { return p.vendor?.name; }
                },
                create_by: {
                    choices: quCreators,
                    emptyLabel: 'Select creator',
                    choiceRequired: true,
                    choiceLabel: function(p) { return p.creator?.name; }
                },
                product_code: { modal: '#quDetailsProductCode' },
                supplier_code: {},
                international_code: {},
                label_code: { modal: '#quDetailsLabelCode' },
                label_reference: { modal: '#quDetailsLabelRef' },
                cost_price: { type: 'number', modal: '#quDetailsCost' },
                landing_cost: { type: 'number', modal: '#quDetailsLanding' },
                serial_no_status: { choices: [['Yes', 'Yes'], ['No', 'No']] },
                non_inventory_type: {},
                stock_validation_status: { choices: [['Yes', 'Yes'], ['No', 'No']] },
                discount_print_status: { choices: [['Yes', 'Yes'], ['No', 'No']] },
                item_created_on: { type: 'date' }
            };
            productDatabaseColumns.forEach(function(column) {
                if (quDatabaseFieldsShown.has(column.key)) return;
                var options = Object.hasOwn(quEditableDatabaseFields, column.key)
                    ? quEditableDatabaseFields[column.key]
                    : { type: 'readonly', get: function(product) { return productDatabaseValue(product, column.key); } };
                QU_COLUMNS.push(quField(column.key, column.label, column.group, options));
            });
            var QU_COLUMN_MAP = {};
            QU_COLUMNS.forEach(function(c) { QU_COLUMN_MAP[c.key] = c; });

            function defaultColumnKeys() {
                return QU_COLUMNS.filter(function(c) { return c.def; }).map(function(c) { return c.key; });
            }

            function loadColumnKeys() {
                try {
                    var saved = JSON.parse(localStorage.getItem(QU_COLUMNS_STORAGE) || 'null');
                    if (Array.isArray(saved)) {
                        return saved.filter(function(k) { return !!QU_COLUMN_MAP[k]; });
                    }
                } catch (e) {}
                return defaultColumnKeys();
            }

            var quVisibleKeys = loadColumnKeys();

            function visibleColumns() {
                return QU_COLUMNS.filter(function(c) { return quVisibleKeys.indexOf(c.key) !== -1; });
            }

            function isColumnVisible(key) {
                return quVisibleKeys.indexOf(key) !== -1;
            }

            function tableColspan() {
                return visibleColumns().length + 3;
            }

            var selectedProductIds = new Set();

            function clearQuickUpdateSelection() {
                selectedProductIds.clear();
                $('#quickUpdateProductsBody .qu-product-select').prop('checked', false);
                $('#quSelectAll').prop('checked', false).prop('indeterminate', false);
                $('#quickUpdateProductsBody tr.quick-update-row').removeClass('qu-row-selected');
                updateQuickUpdateBulkBar();
            }

            function updateQuickUpdateBulkBar() {
                var count = selectedProductIds.size;
                $('#quBulkCount').text(count + ' selected');
                $('#quBulkBar').toggleClass('is-visible', count > 0);
                var $boxes = $('#quickUpdateProductsBody .qu-product-select');
                var total = $boxes.length;
                var checked = $boxes.filter(':checked').length;
                var $all = $('#quSelectAll');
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

            function syncQuickUpdateSelectionUi() {
                $('#quickUpdateProductsBody tr.quick-update-row').each(function() {
                    var id = String($(this).data('id') || '');
                    var checked = selectedProductIds.has(id);
                    $(this).find('.qu-product-select').prop('checked', checked);
                    $(this).toggleClass('qu-row-selected', checked);
                });
                updateQuickUpdateBulkBar();
            }

            function productBrandName(p) {
                if (p.brand && p.brand.name) return p.brand.name;
                if (p.brand_id) {
                    var known = quBrands.filter(function(b) { return String(b.id) === String(p.brand_id); })[0];
                    if (known) return known.name;
                }
                return '';
            }

            function categorySelectHtml(selectedId, selectedName) {
                selectedId = String(selectedId || '');
                var html = '<select class="form-control form-control-sm qu-category qu-cell" data-col="category"><option value="">Select Category</option>';
                quCategories.forEach(function(c) {
                    var sel = String(c.id) === selectedId ? ' selected' : '';
                    html += '<option value="' + escapeHtml(c.id) + '"' + sel + '>' + escapeHtml(c.name) + '</option>';
                });
                if (selectedId && !findCategoryById(selectedId)) {
                    html += '<option value="' + escapeHtml(selectedId) + '" selected>' + escapeHtml(selectedName || 'Unavailable category') + '</option>';
                }
                return html + '</select>';
            }

            function parseBarcodeList(value) {
                return String(value == null ? '' : value)
                    .split(',')
                    .map(function(part) { return String(part || '').trim().replace(/[^A-Za-z0-9\-_.\/+]/g, ''); })
                    .filter(function(part) { return part !== ''; });
            }

            function uniqueBarcodes(list) {
                var out = [];
                (list || []).forEach(function(code) {
                    code = String(code || '').trim().replace(/[^A-Za-z0-9\-_.\/+]/g, '');
                    if (code && out.indexOf(code) === -1) out.push(code);
                });
                return out;
            }

            function renderBarcodeChips($wrap, codes) {
                var $chips = $wrap.find('.qu-barcode-chips');
                $chips.empty();
                (codes || []).forEach(function(code) {
                    $chips.append(
                        '<span class="barcode-chip" data-barcode="' + escapeHtml(code) + '">'
                        + escapeHtml(code)
                        + ' <span class="qu-barcode-remove" data-barcode="' + escapeHtml(code) + '" title="Remove">&times;</span>'
                        + '</span>'
                    );
                });
            }

            function setBarcodeCellValue($wrap, codes) {
                codes = uniqueBarcodes(codes);
                $wrap.find('.qu-barcode-value').val(codes.join(','));
                renderBarcodeChips($wrap, codes);
                $wrap.find('.qu-barcode-error').text('');
            }

            function getBarcodeCellValue($wrap) {
                return uniqueBarcodes(parseBarcodeList($wrap.find('.qu-barcode-value').val()));
            }

            function initBarcodeCells($root) {
                ($root || $(document)).find('.qu-barcode-wrap').each(function() {
                    var $wrap = $(this);
                    setBarcodeCellValue($wrap, parseBarcodeList($wrap.find('.qu-barcode-value').val()));
                });
            }

            function quControl(col, value, repeatId, product) {
                var repeated = repeatId !== undefined;
                var attrs = ' class="form-control form-control-sm qu-cell" data-col="' + col.key + '"'
                    + (repeated ? ' data-entry="' + escapeHtml(repeatId) + '"' : '')
                    + ' aria-label="' + escapeHtml(col.label + (repeated ? ' ' + repeatId : '')) + '"';
                if (col.choices) {
                    var selected = String(value).split(',');
                    var requiredChoice = col.choiceRequired || col.choices === quYesNo || ['item_type', 'unit_id', 'status', 'gst_option'].includes(col.key);
                    var choices = col.multiple || (requiredChoice && value !== '') ? col.choices.slice() : [['', col.emptyLabel || 'Select']].concat(col.choices);
                    selected.filter(function(id) {
                        return id && !choices.some(function(option) { return String(option[0]) === id; });
                    }).forEach(function(id) {
                        choices.push([id, col.choiceLabel ? (col.choiceLabel(product, id) || 'Unavailable') : id]);
                    });
                    return '<select' + attrs + (col.multiple ? ' multiple size="3"' : '') + '>'
                        + choices.map(function(option) {
                            var id = String(option[0]);
                            return '<option value="' + escapeHtml(id) + '"' + (selected.includes(id) ? ' selected' : '')
                                + (col.choiceRequired && id === '' ? ' disabled' : '') + '>'
                                + escapeHtml(option[1]) + '</option>';
                        }).join('') + '</select>';
                }
                if (col.type === 'textarea') return '<textarea' + attrs + ' rows="2">' + escapeHtml(value) + '</textarea>';
                var min = col.type === 'number' && !/^(qty|.*markup)$/.test(col.key) ? ' min="0"' : '';
                var step = col.type === 'number' ? ' step="' + (col.step || '0.01') + '"' : '';
                return '<input type="' + col.type + '"' + attrs + min + step + ' value="' + escapeHtml(value) + '">';
            }

            function cellHtml(col, value, product) {
                if (col.type === 'readonly') return '<span class="text-wrap text-break">' + escapeHtml(value === '' ? '—' : value) + '</span>';
                if (col.type === 'file') {
                    var images = col.key === 'images';
                    var draft = (quMediaDrafts[product.id] || {})[col.key] || [];
                    var preview = quArray(value).filter(function(url) { return /^(https?:\/\/|\/(?!\/))/i.test(url); })
                        .map(function(url, index) {
                            var safe = escapeHtml(url);
                            return '<a href="' + safe + '" target="_blank" rel="noopener" class="me-1">'
                                + (images ? '<img src="' + safe + '" alt="Image ' + (index + 1)
                                    + '" loading="lazy" style="width:36px;height:36px;object-fit:contain">' : 'Current video') + '</a>';
                        }).join('');
                    return '<div class="mb-1">' + preview + '</div>'
                        + '<input type="file" class="form-control form-control-sm qu-media" data-media="' + col.key
                        + '" aria-label="' + escapeHtml(col.label) + '" accept="'
                        + (images ? 'image/jpeg,image/png,image/gif,image/webp" multiple' : 'video/mp4,video/webm,video/quicktime"') + '>'
                        + '<small class="qu-media-filenames d-block text-wrap">' + escapeHtml(draft.map(function(file) { return file.name; }).join(', ')) + '</small>'
                        + '<button type="button" class="btn btn-link btn-sm p-0 qu-clear-media"'
                        + (draft.length ? '' : ' hidden') + '>Clear selection</button>';
                }
                if (col.repeat) {
                    return quArray(value).map(function(entry, index) {
                        return '<div class="mb-1"><small class="text-muted">' + (index + 1) + '.</small> '
                            + quControl(col, entry[1], entry[0]) + '</div>';
                    }).join('') || '—';
                }
                if (col.type === 'brand') {
                    return brandSelectHtml(value).replace('class="form-control form-control-sm qu-brand"', 'class="form-control form-control-sm qu-brand qu-cell" data-col="brand"');
                }
                if (col.type === 'category') {
                    return categorySelectHtml(value, product.category?.name);
                }
                if (col.type === 'barcode') {
                    var barcodeVal = uniqueBarcodes(parseBarcodeList(value)).join(',');
                    return '<div class="qu-barcode-wrap">'
                        + '<input type="hidden" class="qu-cell qu-barcode-value" data-col="barcode" value="' + escapeHtml(barcodeVal) + '">'
                        + '<div class="barcode-input-group qu-barcode-group">'
                        + '<input type="text" class="form-control form-control-sm qu-barcode-input" placeholder="Enter barcode" oninput="this.value=this.value.replace(/[^A-Za-z0-9\\-_.\\/+]/g,\'\')">'
                        + '<button type="button" class="btn btn-secondary btn-sm qu-barcode-add" title="Add barcode">Add</button>'
                        + '<button type="button" class="btn btn-sm qu-barcode-auto" style="background:#ff9f43;color:#fff;" title="Generate unique barcode">Auto</button>'
                        + '</div>'
                        + '<div class="qu-barcode-chips d-flex flex-wrap gap-1 mt-1"></div>'
                        + '<div class="qu-barcode-error text-danger"></div>'
                        + '</div>';
                }
                return quControl(col, value, undefined, product);
            }

            function cellEl($row, key) {
                return $row.find('[data-col="' + key + '"]');
            }

            function cellValue($row, key) {
                var $el = cellEl($row, key);
                if (!$el.length) return undefined;
                if (key === 'brand') return brandFieldValue($el);
                if (QU_COLUMN_MAP[key].repeat) {
                    return JSON.stringify($el.map(function() {
                        return [[String(this.dataset.entry), this.value]];
                    }).get());
                }
                var v = $el.val();
                return v == null ? '' : String(v);
            }

            function origValue(id, key) {
                var p = quRowData[id];
                if (!p || !QU_COLUMN_MAP[key]) return '';
                var v = QU_COLUMN_MAP[key].get(p);
                return v == null ? '' : String(v);
            }

            function rowValue(id, $row, key) {
                var v = ($row && $row.length) ? cellValue($row, key) : undefined;
                return v ?? quDrafts[id]?.[key] ?? origValue(id, key);
            }

            function captureDrafts() {
                $('#quickUpdateProductsBody tr.quick-update-row').each(function() {
                    var $row = $(this);
                    var id = $row.data('id');
                    visibleColumns().forEach(function(col) {
                        var v = cellValue($row, col.key);
                        if (v === undefined) return;
                        quDrafts[id] = quDrafts[id] || {};
                        if (v !== origValue(id, col.key)) {
                            quDrafts[id][col.key] = v;
                        } else {
                            delete quDrafts[id][col.key];
                        }
                    });
                    if (quDrafts[id] && !Object.keys(quDrafts[id]).length) {
                        delete quDrafts[id];
                    }
                });
            }

            function renderColumnChooser() {
                var groups = {};
                var order = [];
                QU_COLUMNS.forEach(function(c) {
                    if (!groups[c.group]) { groups[c.group] = []; order.push(c.group); }
                    groups[c.group].push(c);
                });
                var html = '';
                order.forEach(function(g) {
                    html += '<div class="qu-col-group-title">' + escapeHtml(g) + '</div><div class="qu-col-grid">';
                    groups[g].forEach(function(c) {
                        html += '<label><input type="checkbox" class="qu-col-toggle" value="' + escapeHtml(c.key) + '"'
                            + (isColumnVisible(c.key) ? ' checked' : '') + '> ' + escapeHtml(c.label) + '</label>';
                    });
                    html += '</div>';
                });
                $('#quickUpdateColumnsList').html(html);
                $('#quickUpdateColumnsCount').text(quVisibleKeys.length);
            }

            function getRenderedTableColumns() {
                var cols = [
                    { key: '__check', label: '', index: 1, minWidth: 38, defaultWidth: 42, resizable: false },
                    { key: '__sno', label: '#', index: 2, minWidth: 38, defaultWidth: 50, resizable: true }
                ];
                visibleColumns().forEach(function(c, i) {
                    var minW = 60;
                    if (c.key === 'name' || c.key === 'name_hindi' || c.key === 'description') minW = 90;
                    else if (c.key === 'barcode') minW = 165;
                    else if (c.key === 'brand' || c.key === 'category') minW = 85;
                    else if (c.key === 'sku' || c.key === 'qty' || c.key === 'mrp' || c.key === 'price') minW = 55;
                    cols.push({
                        key: c.key,
                        label: c.label,
                        index: 3 + i,
                        minWidth: minW,
                        defaultWidth: c.width || 110,
                        resizable: true
                    });
                });
                cols.push({
                    key: '__action',
                    label: 'Action',
                    index: 3 + visibleColumns().length,
                    minWidth: 155,
                    defaultWidth: 175,
                    resizable: true
                });
                return cols;
            }

            function applyColumnWidths() {
                var $style = $('#quColumnWidthsStyle');
                if (!$style.length) {
                    $style = $('<style id="quColumnWidthsStyle"></style>').appendTo('head');
                }
                var $table = $('#quickUpdateProductsTable');
                var hasCustom = Object.keys(quColWidths).length > 0;
                $('#quickUpdateColumnsResetWidths').toggleClass('d-none', !hasCustom);

                if (!hasCustom) {
                    $table.removeClass('qu-cols-resized');
                    $style.text('');
                    return;
                }

                $table.addClass('qu-cols-resized');
                var cols = getRenderedTableColumns();
                var totalWidth = 0;
                var colRules = [];

                cols.forEach(function(col) {
                    var w = quColWidths[col.key];
                    if (typeof w !== 'number' || !isFinite(w)) {
                        w = col.defaultWidth;
                        quColWidths[col.key] = w;
                    }
                    w = Math.max(col.minWidth, Math.min(900, Math.round(w)));
                    totalWidth += w;
                    colRules.push(
                        '#quickUpdateProductsTable.qu-cols-resized > thead > tr > th:nth-child(' + col.index + '), ' +
                        '#quickUpdateProductsTable.qu-cols-resized > tbody > tr > td:nth-child(' + col.index + '):not([colspan]) ' +
                        '{ width: ' + w + 'px !important; min-width: ' + w + 'px !important; max-width: ' + w + 'px !important; }'
                    );
                });

                var tableRule = '#quickUpdateProductsTable.qu-cols-resized { width: ' + totalWidth + 'px !important; }';
                $style.text(tableRule + '\n' + colRules.join('\n'));
            }

            function snapshotRenderedWidths() {
                var $ths = $('#quickUpdateProductsHead > th');
                getRenderedTableColumns().forEach(function(col) {
                    if (typeof quColWidths[col.key] === 'number' && isFinite(quColWidths[col.key])) return;
                    var th = $ths.get(col.index - 1);
                    if (!th) return;
                    var rectW = Math.round(th.getBoundingClientRect().width);
                    quColWidths[col.key] = Math.max(col.minWidth, rectW || col.defaultWidth);
                });
            }

            function measureAutoFitWidth(col) {
                var tableEl = document.getElementById('quickUpdateProductsTable');
                if (!tableEl) return col.defaultWidth;
                var th = tableEl.querySelector('thead > tr > th:nth-child(' + col.index + ')');
                if (!th) return col.defaultWidth;

                var probe = document.createElement('div');
                probe.style.cssText = 'position:fixed; left:-99999px; top:-99999px; visibility:hidden; white-space:nowrap; pointer-events:none; font-family:inherit; font-size:12px;';
                document.body.appendChild(probe);

                var maxW = col.minWidth;
                try {
                    var headerSpan = document.createElement('span');
                    headerSpan.style.cssText = 'display:inline-block; white-space:nowrap; padding:6px 10px; font-weight:700; font-size:12px;';
                    headerSpan.textContent = col.label || th.textContent.trim();
                    probe.appendChild(headerSpan);
                    maxW = Math.max(maxW, Math.ceil(headerSpan.getBoundingClientRect().width) + 12);

                    var cells = tableEl.querySelectorAll('tbody > tr > td:nth-child(' + col.index + '):not([colspan])');
                    var limit = Math.min(cells.length, 40);
                    for (var i = 0; i < limit; i++) {
                        var td = cells[i];
                        var textProbe = document.createElement('span');
                        textProbe.style.cssText = 'display:inline-block; white-space:nowrap; padding:4px 10px; font-size:12px;';

                        if (col.key === '__sno') {
                            textProbe.textContent = td.textContent.trim();
                        } else if (col.key === '__action') {
                            maxW = Math.max(maxW, 170);
                            continue;
                        } else if (col.key === 'barcode') {
                            var chips = td.querySelectorAll('.barcode-chip');
                            var chipMax = 210;
                            chips.forEach(function(ch) {
                                textProbe.textContent = ch.textContent.trim();
                                probe.innerHTML = '';
                                probe.appendChild(textProbe);
                                chipMax = Math.max(chipMax, Math.ceil(textProbe.getBoundingClientRect().width) + 28);
                            });
                            maxW = Math.max(maxW, chipMax);
                            continue;
                        } else {
                            var input = td.querySelector('input.qu-cell');
                            var select2Text = td.querySelector('.select2-selection__rendered');
                            var selectEl = td.querySelector('select.qu-cell');
                            if (select2Text) {
                                textProbe.textContent = select2Text.textContent.trim();
                                probe.innerHTML = '';
                                probe.appendChild(textProbe);
                                maxW = Math.max(maxW, Math.ceil(textProbe.getBoundingClientRect().width) + 46);
                                continue;
                            } else if (selectEl && selectEl.selectedOptions && selectEl.selectedOptions[0]) {
                                textProbe.textContent = selectEl.selectedOptions[0].textContent.trim();
                                probe.innerHTML = '';
                                probe.appendChild(textProbe);
                                maxW = Math.max(maxW, Math.ceil(textProbe.getBoundingClientRect().width) + 42);
                                continue;
                            } else if (input) {
                                textProbe.textContent = input.value || input.placeholder || '';
                                probe.innerHTML = '';
                                probe.appendChild(textProbe);
                                maxW = Math.max(maxW, Math.ceil(textProbe.getBoundingClientRect().width) + 28);
                                continue;
                            } else {
                                textProbe.textContent = td.textContent.trim();
                            }
                        }
                        probe.innerHTML = '';
                        probe.appendChild(textProbe);
                        maxW = Math.max(maxW, Math.ceil(textProbe.getBoundingClientRect().width) + 16);
                    }
                } finally {
                    probe.remove();
                }
                return Math.max(col.minWidth, Math.min(480, maxW));
            }

            function renderTableHead() {
                var resizerHtml = function(key) {
                    return '<span class="qu-col-resizer" role="separator" aria-orientation="vertical" data-col-key="' + escapeHtml(key) + '" title="Drag to resize • Double-click to auto-fit"></span>';
                };
                var html = '<th class="qu-check-col" data-qu-col-key="__check">'
                    + '<input type="checkbox" id="quSelectAll" title="Select all on this page" aria-label="Select all products on this page">'
                    + '</th>'
                    + '<th style="min-width: 50px;" data-qu-col-key="__sno"># ' + resizerHtml('__sno') + '</th>';
                visibleColumns().forEach(function(c) {
                    html += '<th style="min-width: ' + c.width + 'px;" data-qu-col-key="' + escapeHtml(c.key) + '">'
                        + escapeHtml(c.label) + resizerHtml(c.key) + '</th>';
                });
                html += '<th style="min-width: 170px;" data-qu-col-key="__action">Action' + resizerHtml('__action') + '</th>';
                $('#quickUpdateProductsHead').html(html);
                applyColumnWidths();
            }

            function rowHtml(p, sno) {
                var drafts = quDrafts[p.id] || {};
                var html = '<tr class="quick-update-row" data-id="' + p.id + '">'
                    + '<td class="qu-check-col">'
                    + '<input type="checkbox" class="qu-product-select" data-id="' + p.id + '" aria-label="Select product">'
                    + '</td>'
                    + '<td>' + sno + '</td>';
                visibleColumns().forEach(function(col) {
                    var value = Object.prototype.hasOwnProperty.call(drafts, col.key) ? drafts[col.key] : col.get(p);
                    html += '<td data-qu-field="' + escapeHtml(col.key) + '">' + cellHtml(col, value == null ? '' : value, p) + '</td>';
                });
                html += '<td><div class="d-flex gap-1 flex-nowrap">'
                    + '<button type="button" class="btn btn-sm btn-warning qu-save-btn" style="color:#fff; min-width:72px;"><i class="fas fa-save me-1"></i>Update</button>'
                    + '<button type="button" class="btn btn-sm btn-outline-secondary qu-more-btn" title="More details"><i class="fas fa-ellipsis-h"></i> More</button>'
                    + '</div><div class="qu-rate-summary">' + productRate2.summary(p) + '</div></td></tr>';
                return html;
            }

            function renderRows() {
                var $body = $('#quickUpdateProductsBody');
                destroyBrandSelects($body);
                destroyCategorySelects($body);
                if (!quRows.length) {
                    $body.html('<tr><td colspan="' + tableColspan() + '" class="text-center text-muted py-4">No products found.</td></tr>');
                    updateQuickUpdateBulkBar();
                    return;
                }
                var html = '';
                quRows.forEach(function(p, idx) {
                    html += rowHtml(p, ((quPage - 1) * quPerPage) + idx + 1);
                });
                $body.html(html);
                initBrandSelect($body.find('.qu-brand'), false);
                initCategorySelect($body.find('.qu-category'), { allowCreate: true, inModal: false });
                initBarcodeCells($body);
                syncQuickUpdateSelectionUi();
            }

            function applyColumnChange(keys) {
                captureDrafts();
                quVisibleKeys = QU_COLUMNS.map(function(c) { return c.key; }).filter(function(k) { return keys.indexOf(k) !== -1; });
                try { localStorage.setItem(QU_COLUMNS_STORAGE, JSON.stringify(quVisibleKeys)); } catch (e) {}
                renderColumnChooser();
                renderTableHead();
                if (!quLoading) renderRows();
            }

            function mergeSavedProduct(id, sent, resData) {
                var p = quRowData[id];
                if (!p) return;
                if (resData && typeof resData === 'object') {
                    $.extend(p, resData);
                }
                ['name_hindi', 'hsn_code', 'product_code', 'batch_no', 'specific_qty', 'label_code', 'label_reference',
                    'item_location', 'minimum_stock_qty', 'cost_price', 'landing_cost', 'description', 'category_id'].forEach(function(f) {
                    if (Object.prototype.hasOwnProperty.call(sent, f)) p[f] = sent[f];
                });
                if (Object.prototype.hasOwnProperty.call(sent, 'brand_id')) {
                    p.brand_id = sent.brand_id || null;
                    var b = quBrands.filter(function(x) { return String(x.id) === String(sent.brand_id); })[0];
                    p.brand = b ? { id: b.id, name: b.name } : null;
                }
                delete quDrafts[id];
            }

            function syncRowInputs($row, id) {
                var p = quRowData[id];
                if (!p || !$row.length) return;
                $row.find('.qu-rate-summary').html(productRate2.summary(p));
                visibleColumns().forEach(function(col) {
                    var $el = cellEl($row, col.key);
                    if (col.repeat || col.type === 'readonly' || col.type === 'file' || col.choices) {
                        $row.children('[data-qu-field="' + col.key + '"]').html(cellHtml(col, col.get(p) ?? '', p));
                        return;
                    }
                    if (!$el.length) return;
                    if (col.key === 'brand') {
                        setBrandValue($el, col.get(p));
                    } else if (col.key === 'barcode') {
                        setBarcodeCellValue($el.closest('.qu-barcode-wrap'), parseBarcodeList(col.get(p)));
                    } else {
                        $el.val(col.get(p));
                    }
                });
            }

            function escapeHtml(str) {
                return String(str == null ? '' : str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            @include('product.partials.wholesale-price')



            function numOrEmpty(v) {
                if (v === null || v === undefined || v === '') return '';
                var n = parseFloat(v);
                return Number.isFinite(n) ? n : '';
            }

            function getQuickUpdateDateParams() {
                var preset = String($('#quickUpdateDateFilter').val() || '');
                return {
                    date_field: $('#quickUpdateDateField').val() || 'created',
                    date_filter: preset,
                    date_from: preset === 'custom' ? ($('#quickUpdateDateFrom').val() || '') : '',
                    date_to: preset === 'custom' ? ($('#quickUpdateDateTo').val() || '') : ''
                };
            }

            function getFindReplaceDateParams() {
                var preset = String($('#quFrDateFilter').val() || '');
                return {
                    date_field: $('#quFrDateField').val() || 'created',
                    date_filter: preset,
                    date_from: preset === 'custom' ? ($('#quFrDateFrom').val() || '') : '',
                    date_to: preset === 'custom' ? ($('#quFrDateTo').val() || '') : ''
                };
            }

            function syncQuickUpdateDateRangeUi() {
                var isCustom = $('#quickUpdateDateFilter').val() === 'custom';
                $('#quickUpdateDateRangeWrap').toggle(isCustom);
            }

            function syncFindReplaceDateRangeUi() {
                var isCustom = $('#quFrDateFilter').val() === 'custom';
                $('#quFrDateRangeWrap').toggle(isCustom);
            }

            function renderQuickUpdatePagination() {
                var pages = Array.from(new Set([1, quPage - 1, quPage, quPage + 1, quLastPage]))
                    .filter(function(page) { return page >= 1 && page <= quLastPage; })
                    .sort(function(a, b) { return a - b; });

                function control(label, page, current, disabled) {
                    return '<li class="page-item' + (current ? ' active' : disabled ? ' disabled' : '') + '">'
                        + '<button type="button" class="page-link" data-page="' + page + '"'
                        + (current ? ' aria-current="page"' : '') + (disabled ? ' disabled' : '') + '>'
                        + label + '</button></li>';
                }

                var html = control('Prev', quPage - 1, false, quPage <= 1);
                pages.forEach(function(page, index) {
                    if (index > 0 && page - pages[index - 1] > 1) {
                        html += '<li class="page-item disabled" aria-hidden="true"><span class="page-link">…</span></li>';
                    }
                    html += control(page, page, page === quPage, page === quPage);
                });
                html += control('Next', quPage + 1, false, quPage >= quLastPage);
                $('#quickUpdatePagination').html(html);
            }

            function loadQuickUpdateProducts(page) {
                if (quLoading || $('#quBulkUpdateBtn').prop('disabled')) return;
                captureDrafts();
                quLoading = true;
                var requestedPage = page || 1;
                var $body = $('#quickUpdateProductsBody');
                destroyBrandSelects($body);
                destroyCategorySelects($body);
                $body.html('<tr><td colspan="' + tableColspan() + '" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin me-1"></i> Loading…</td></tr>');
                $('#quickUpdatePagination button').prop('disabled', true);

                var dateParams = getQuickUpdateDateParams();
                $.ajax({
                    url: '/api/getAllProduct',
                    method: 'GET',
                    data: {
                        page: requestedPage,
                        per_page: quPerPage,
                        search: ($('#quickUpdateSearch').val() || '').trim(),
                        include_category: 0,
                        category_id: $('#quickUpdateCategory').val() || '',
                        sub_branch_id: localStorage.getItem('selectedSubAdminId') || '',
                        quick_update: 1,
                        list_columns: 1,
                        date_field: dateParams.date_field,
                        date_filter: dateParams.date_filter,
                        date_from: dateParams.date_from,
                        date_to: dateParams.date_to
                    },
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        quLoading = false;
                        if (!res || !res.status) {
                            $body.html('<tr><td colspan="' + tableColspan() + '" class="text-center text-danger py-4">Failed to load products.</td></tr>');
                            return;
                        }
                        var rows = Array.isArray(res.data) ? res.data : [];
                        var pagination = res.pagination || {};
                        quPage = Number(pagination.current_page) || requestedPage;
                        quLastPage = Number(pagination.last_page) || 1;
                        var total = pagination.total != null ? pagination.total : rows.length;

                        Object.keys(quRowData).forEach(function(id) {
                            if (!selectedProductIds.has(id) && !quDrafts[id] && !quMediaDrafts[id]) {
                                delete quRowData[id];
                            }
                        });
                        quRows = rows.map(function(product) {
                            // Keep draft values tied to the original rate and variant data.
                            if (!quDrafts[product.id] || !quRowData[product.id]) {
                                quRowData[product.id] = product;
                            }
                            return quRowData[product.id];
                        });
                        renderRows();

                        $('#quickUpdatePageInfo').text('Page ' + quPage + ' of ' + quLastPage + ' · ' + total + ' products');
                    },
                    error: function(xhr) {
                        quLoading = false;
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to load products.';
                        $body.html('<tr><td colspan="' + tableColspan() + '" class="text-center text-danger py-4">' + escapeHtml(msg) + '</td></tr>');
                    },
                    complete: renderQuickUpdatePagination
                });
            }

            initBrandSelect($('#quDetailsBrand'), true);
            initCategorySelect($('#quDetailsCategory'), { allowCreate: true, inModal: true });
            initCategorySelect($('#quickUpdateCategory'), { allowCreate: false, inModal: false });
            renderColumnChooser();
            renderTableHead();
            loadQuickUpdateProducts(1);

            $(document).on('change', '#quickUpdateColumnsList .qu-col-toggle', function() {
                var keys = $('#quickUpdateColumnsList .qu-col-toggle:checked').map(function() { return this.value; }).get();
                applyColumnChange(keys);
            });
            $('#quickUpdateColumnsAll').on('click', function() {
                applyColumnChange(QU_COLUMNS.map(function(c) { return c.key; }));
            });
            $('#quickUpdateColumnsDefault').on('click', function() {
                applyColumnChange(defaultColumnKeys());
            });
            $('#quickUpdateColumnsResetWidths').on('click', function() {
                quColWidths = {};
                saveColumnWidths();
                applyColumnWidths();
            });

            // Drag to resize column widths & double-click to auto-fit
            $(document).on('pointerdown', '#quickUpdateProductsTable thead .qu-col-resizer', function(e) {
                if (e.button !== undefined && e.button !== 0) return;
                e.preventDefault();
                e.stopPropagation();

                var colKey = $(this).attr('data-col-key');
                var col = getRenderedTableColumns().filter(function(c) { return c.key === colKey; })[0];
                if (!col || !col.resizable) return;

                var th = this.closest('th');
                var tableEl = document.getElementById('quickUpdateProductsTable');
                if (!th || !tableEl) return;

                snapshotRenderedWidths();
                applyColumnWidths();

                var startX = e.clientX;
                var startWidth = quColWidths[col.key] || Math.round(th.getBoundingClientRect().width);
                var $resizer = $(this).addClass('is-resizing');
                $('body').addClass('qu-col-resizing');

                var guide = document.createElement('div');
                guide.className = 'qu-col-resize-guide';
                var badge = document.createElement('div');
                badge.className = 'qu-col-resize-badge';
                document.body.appendChild(guide);
                document.body.appendChild(badge);

                function updateGuide(widthPx) {
                    var thRect = th.getBoundingClientRect();
                    var tableRect = tableEl.getBoundingClientRect();
                    var lineX = Math.round(thRect.right) - 1;
                    guide.style.left = lineX + 'px';
                    guide.style.top = Math.max(0, Math.round(tableRect.top)) + 'px';
                    guide.style.height = Math.max(40, Math.round(tableRect.height)) + 'px';
                    badge.style.left = lineX + 'px';
                    badge.style.top = Math.max(28, Math.round(tableRect.top) - 6) + 'px';
                    badge.textContent = widthPx + ' px';
                }

                updateGuide(startWidth);

                function onPointerMove(ev) {
                    var delta = ev.clientX - startX;
                    var nextWidth = Math.max(col.minWidth, Math.min(900, Math.round(startWidth + delta)));
                    if (quColWidths[col.key] !== nextWidth) {
                        quColWidths[col.key] = nextWidth;
                        applyColumnWidths();
                    }
                    updateGuide(nextWidth);
                }

                function onPointerUp() {
                    document.removeEventListener('pointermove', onPointerMove);
                    document.removeEventListener('pointerup', onPointerUp);
                    document.removeEventListener('pointercancel', onPointerUp);
                    $resizer.removeClass('is-resizing');
                    $('body').removeClass('qu-col-resizing');
                    guide.remove();
                    badge.remove();
                    saveColumnWidths();
                }

                document.addEventListener('pointermove', onPointerMove);
                document.addEventListener('pointerup', onPointerUp);
                document.addEventListener('pointercancel', onPointerUp);
            });

            $(document).on('dblclick', '#quickUpdateProductsTable thead .qu-col-resizer', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var colKey = $(this).attr('data-col-key');
                var col = getRenderedTableColumns().filter(function(c) { return c.key === colKey; })[0];
                if (!col || !col.resizable) return;

                snapshotRenderedWidths();
                quColWidths[col.key] = measureAutoFitWidth(col);
                saveColumnWidths();
                applyColumnWidths();
            });
            $(document).on('keydown', '#quickUpdateProductsBody input.qu-cell', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $(this).closest('tr.quick-update-row').find('.qu-save-btn').trigger('click');
                }
            });

            $('#quickUpdateRefreshBtn').on('click', function() {
                loadQuickUpdateProducts(quPage);
            });
            $('#quickUpdatePagination').on('click', 'button[data-page]', function() {
                var page = Number(this.dataset.page);
                if (page >= 1 && page <= quLastPage && page !== quPage) loadQuickUpdateProducts(page);
            });
            function syncQuickUpdateSearchClear() {
                var hasValue = String($('#quickUpdateSearch').val() || '').length > 0;
                $('#quSearchClearBtn').toggleClass('is-visible', hasValue);
                $('#quickUpdateSearch').toggleClass('has-clear', hasValue);
            }
            $('#quickUpdateSearch').on('input', function() {
                syncQuickUpdateSearchClear();
                clearTimeout(quSearchTimer);
                quSearchTimer = setTimeout(function() {
                    clearQuickUpdateSelection();
                    loadQuickUpdateProducts(1);
                }, 350);
            });
            $('#quSearchClearBtn').on('click', function(e) {
                e.preventDefault();
                $('#quickUpdateSearch').val('').trigger('focus');
                syncQuickUpdateSearchClear();
                clearTimeout(quSearchTimer);
                clearQuickUpdateSelection();
                loadQuickUpdateProducts(1);
            });
            syncQuickUpdateSearchClear();
            $('#quickUpdateCategory').on('change', function() {
                clearQuickUpdateSelection();
                loadQuickUpdateProducts(1);
            });
            syncQuickUpdateDateRangeUi();
            $('#quickUpdateDateField, #quickUpdateDateFilter').on('change', function() {
                syncQuickUpdateDateRangeUi();
                if ($('#quickUpdateDateFilter').val() === 'custom'
                    && (!$('#quickUpdateDateFrom').val() || !$('#quickUpdateDateTo').val())) {
                    return;
                }
                clearQuickUpdateSelection();
                loadQuickUpdateProducts(1);
            });
            $('#quickUpdateDateFrom, #quickUpdateDateTo').on('change', function() {
                if ($('#quickUpdateDateFilter').val() !== 'custom') return;
                if (!$('#quickUpdateDateFrom').val() && !$('#quickUpdateDateTo').val()) return;
                clearQuickUpdateSelection();
                loadQuickUpdateProducts(1);
            });

            function markQuickUpdateRowSelected($row) {
                var id = String(($row && $row.data('id')) || '');
                if (!id) return;
                selectedProductIds.add(id);
                $row.find('.qu-product-select').prop('checked', true);
                $row.addClass('qu-row-selected');
                updateQuickUpdateBulkBar();
            }

            function syncQuickMarkup($row, input, amountKey) {
                var entry = input.dataset.entry;
                var prefix = entry === undefined ? '' : 'rate_edits_';
                var field = input.dataset.col.slice(prefix.length);
                var markupKey = amountKey + '_markup';
                if (!['price', amountKey, markupKey].includes(field)) return;
                var id = $row.data('id');
                function read(key) {
                    var value = rowValue(id, $row, prefix + key);
                    return prefix ? Object.fromEntries(quArray(value))[entry] : value;
                }
                var price = read('price');
                var reverse = field === amountKey;
                var wholesale = amountKey === 'wholesale';
                var source = read(reverse ? amountKey : markupKey);
                if (!reverse && (source === '' || price === '' || !(Number(price) >= 0))) return;
                var result = reverse ? quMarkup(price, source, wholesale) : quMarkupAmount(price, source, wholesale);
                var key = prefix + (reverse ? markupKey : amountKey);
                var $target = cellEl($row, key);
                if (prefix) $target = $target.filter(function() { return this.dataset.entry === entry; });
                if ($target.length) {
                    $target.val(result);
                    return;
                }
                // Keep hidden columns in sync when users change their column selection.
                var value = String(result);
                if (prefix) {
                    value = JSON.stringify(quArray(rowValue(id, $row, key)).map(function(pair) {
                        return pair[0] === entry ? [entry, value] : pair;
                    }));
                }
                quDrafts[id] = quDrafts[id] || {};
                quDrafts[id][key] = value;
            }

            $(document).on('input change', '#quickUpdateProductsBody .qu-cell', function() {
                var $row = $(this).closest('tr.quick-update-row');
                var colKey = $(this).data('col');
                if ((colKey === 'mrp_markup' || colKey === 'wholesale_markup') && String($(this).val() || '').trim() === '') {
                    $(this).val('0');
                }
                syncQuickMarkup($row, this, 'mrp');
                syncQuickMarkup($row, this, 'wholesale');
                markQuickUpdateRowSelected($row);
            });

            $(document).on('change', '#quickUpdateProductsBody .qu-media', function() {
                var $row = $(this).closest('tr.quick-update-row');
                var id = $row.data('id');
                var files = Array.from(this.files);
                quMediaDrafts[id] = quMediaDrafts[id] || {};
                quMediaDrafts[id][this.dataset.media] = files;
                $(this).siblings('.qu-media-filenames').text(files.map(function(file) { return file.name; }).join(', '));
                $(this).siblings('.qu-clear-media').prop('hidden', !files.length);
                markQuickUpdateRowSelected($row);
            });

            $(document).on('click', '#quickUpdateProductsBody .qu-clear-media', function() {
                $(this).siblings('.qu-media').val('').trigger('change');
            });

            function addBarcodeFromInput($wrap) {
                var $input = $wrap.find('.qu-barcode-input');
                var val = String($input.val() || '').trim().replace(/[^A-Za-z0-9\-_.\/+]/g, '');
                if (!val) return;
                var codes = getBarcodeCellValue($wrap);
                if (codes.indexOf(val) === -1) {
                    codes.push(val);
                    setBarcodeCellValue($wrap, codes);
                    markQuickUpdateRowSelected($wrap.closest('tr.quick-update-row'));
                }
                $input.val('').focus();
            }

            $(document).on('click', '#quickUpdateProductsBody .qu-barcode-add', function(e) {
                e.preventDefault();
                addBarcodeFromInput($(this).closest('.qu-barcode-wrap'));
            });

            $(document).on('keypress', '#quickUpdateProductsBody .qu-barcode-input', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    addBarcodeFromInput($(this).closest('.qu-barcode-wrap'));
                }
            });

            $(document).on('click', '#quickUpdateProductsBody .qu-barcode-remove', function(e) {
                e.preventDefault();
                var $wrap = $(this).closest('.qu-barcode-wrap');
                var removeCode = String($(this).data('barcode') || '');
                var codes = getBarcodeCellValue($wrap).filter(function(code) {
                    return code !== removeCode;
                });
                setBarcodeCellValue($wrap, codes);
                markQuickUpdateRowSelected($wrap.closest('tr.quick-update-row'));
            });

            $(document).on('click', '#quickUpdateProductsBody .qu-barcode-auto', function(e) {
                e.preventDefault();
                var $btn = $(this);
                if ($btn.prop('disabled')) return;
                var $wrap = $btn.closest('.qu-barcode-wrap');
                var existing = getBarcodeCellValue($wrap);
                $btn.prop('disabled', true);
                $wrap.find('.qu-barcode-error').text('');
                $.ajax({
                    url: '/api/products/generate-barcodes',
                    type: 'POST',
                    data: {
                        count: 1,
                        exclude: existing
                    },
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        var codes = response.barcodes || [];
                        var next = existing.slice();
                        codes.forEach(function(code) {
                            code = String(code || '');
                            if (code && next.indexOf(code) === -1) next.push(code);
                        });
                        setBarcodeCellValue($wrap, next);
                        markQuickUpdateRowSelected($wrap.closest('tr.quick-update-row'));
                        if (!codes.length) {
                            $wrap.find('.qu-barcode-error').text('Could not generate a unique barcode. Try again.');
                        }
                    },
                    error: function() {
                        $wrap.find('.qu-barcode-error').text('Could not generate barcode.');
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            });

            $(document).on('change', '#quickUpdateProductsBody .qu-product-select', function() {
                var id = String($(this).data('id') || '');
                if (!id) return;
                if (this.checked) {
                    selectedProductIds.add(id);
                } else {
                    selectedProductIds.delete(id);
                }
                $(this).closest('tr.quick-update-row').toggleClass('qu-row-selected', this.checked);
                updateQuickUpdateBulkBar();
            });

            $(document).on('change', '#quSelectAll', function() {
                var checked = this.checked;
                $('#quickUpdateProductsBody .qu-product-select').each(function() {
                    var id = String($(this).data('id') || '');
                    if (!id) return;
                    $(this).prop('checked', checked);
                    if (checked) {
                        selectedProductIds.add(id);
                    } else {
                        selectedProductIds.delete(id);
                    }
                    $(this).closest('tr.quick-update-row').toggleClass('qu-row-selected', checked);
                });
                updateQuickUpdateBulkBar();
            });

            $('#quBulkClearBtn').on('click', function() {
                clearQuickUpdateSelection();
            });

            function buildQuickUpdatePayload($row, id) {
                var name = String(rowValue(id, $row, 'name') || '').trim();
                var price = rowValue(id, $row, 'price');
                if (!name) {
                    return { ok: false, message: 'Product name is required.' };
                }
                if (price === '' || isNaN(parseFloat(price))) {
                    return { ok: false, message: 'Valid price is required.' };
                }

                var data = { product_id: id, name: name, price: price };
                var product = quRowData[id];
                var valueFor = function(key) { return rowValue(id, $row, key); };
                var changed = function(key) {
                    return valueFor(key) !== origValue(id, key);
                };
                var rateEdits = {};
                var variantEdits = {};
                QU_COLUMNS.forEach(function(col) {
                    if (col.type === 'readonly' || !changed(col.key) || ['name','price','brand','category','mrp_markup','wholesale_markup'].includes(col.key)) return;
                    var value = valueFor(col.key);
                    if (col.repeat) {
                        var edits = col.repeat === 'rate_edits' ? rateEdits : variantEdits;
                        var old = Object.fromEntries(quArray(col.get(product)));
                        quArray(value).forEach(function(entry) {
                            if (entry[1] === old[entry[0]]) return;
                            edits[entry[0]] = edits[entry[0]] || {};
                            edits[entry[0]][col.property] = entry[1];
                        });
                    } else {
                        data[col.field] = col.multiple ? value.split(',').filter(Boolean) : value;
                    }
                });
                Object.keys(rateEdits).forEach(function(index) {
                    var patch = rateEdits[index];
                    var oldRate = quArray(product.selling_prices)[index];
                    patch.original_name = oldRate.name;
                    delete patch.mrp_markup;
                    delete patch.wholesale_markup;
                });
                if (Object.keys(rateEdits).length) data.rate_edits = rateEdits;
                if (Object.keys(variantEdits).length) data.variant_edits = variantEdits;
                return {
                    ok: true,
                    data: data,
                    media: quMediaDrafts[id] || {},
                    brandVisible: changed('brand'),
                    brandName: changed('brand') ? valueFor('brand') : '',
                    categoryVisible: changed('category'),
                    categoryValue: changed('category') ? valueFor('category') : ''
                };
            }

            function quickUpdateFormData(data, media) {
                var form = new FormData();
                function append(key, value) {
                    if (value && typeof value === 'object' && Object.keys(value).length) {
                        Object.keys(value).forEach(function(index) { append(key + '[' + index + ']', value[index]); });
                    } else {
                        form.append(key, value == null || typeof value === 'object' ? '' : value);
                    }
                }
                Object.keys(data).forEach(function(key) { append(key, data[key]); });
                (media.images || []).forEach(function(file) { form.append('images[]', file); });
                if (media.video && media.video[0]) form.append('video', media.video[0]);
                return form;
            }

            function saveQuickUpdateRow($row, id, built) {
                if (!built.ok) {
                    return $.Deferred().reject({ message: built.message }).promise();
                }
                var data = built.data;
                var brandVisible = built.brandVisible;
                var categoryVisible = built.categoryVisible;
                return ensureBrandId(built.brandName).then(function(brandId) {
                    if (brandVisible) {
                        data.brand_id = brandId;
                    }
                    var categoryPromise = categoryVisible
                        ? ensureCategoryId(built.categoryValue)
                        : $.Deferred().resolve(data.category_id || '').promise();
                    return categoryPromise.then(function(categoryId) {
                        if (categoryVisible) {
                            data.category_id = categoryId || '';
                        }
                        return $.ajax({
                            url: '/api/quick-update-product',
                            method: 'POST',
                            data: quickUpdateFormData(data, built.media),
                            processData: false,
                            contentType: false,
                            headers: {
                                'Authorization': 'Bearer ' + authToken,
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            }
                        }).then(function(res) {
                            if (!res || !res.status) {
                                return $.Deferred().reject({
                                    message: (res && res.message) || 'Update failed.'
                                }).promise();
                            }
                            mergeSavedProduct(id, data, res.data);
                            delete quMediaDrafts[id];
                            syncRowInputs($row, id);
                            if (brandVisible && !brandId) {
                                setBrandValue(cellEl($row, 'brand'), '');
                            }
                            if (categoryVisible && categoryId) {
                                var $cat = cellEl($row, 'category');
                                if ($cat.length && String($cat.val()) !== String(categoryId)) {
                                    if (!$cat.find('option[value="' + String(categoryId).replace(/"/g, '\\"') + '"]').length) {
                                        var known = findCategoryById(categoryId);
                                        $cat.append($('<option></option>').attr('value', categoryId).text(known ? known.name : categoryId));
                                    }
                                    $cat.val(String(categoryId)).trigger('change');
                                }
                            }
                            return res;
                        }, function(xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message)
                                ? xhr.responseJSON.message
                                : 'Update failed.';
                            return $.Deferred().reject({ message: msg }).promise();
                        });
                    });
                });
            }

            $('#quBulkUpdateBtn').on('click', function() {
                var $btn = $(this);
                if (quLoading) return;
                if (!selectedProductIds.size) {
                    Swal.fire({
                        title: 'Nothing to update',
                        text: 'Select products or edit a field to auto-select, then click Update.',
                        icon: 'info',
                        confirmButtonColor: '#ff9f43'
                    });
                    return;
                }

                captureDrafts();
                var pageRows = new Map();
                $('#quickUpdateProductsBody tr.quick-update-row').each(function() {
                    pageRows.set(String($(this).data('id')), $(this));
                });
                var queue = Array.from(selectedProductIds, function(id) {
                    var $row = pageRows.get(id) || $();
                    return {
                        id: id,
                        $row: $row,
                        name: String(rowValue(id, $row, 'name') || id),
                        payload: buildQuickUpdatePayload($row, id)
                    };
                });

                clearTimeout(quSearchTimer);
                $('.qu-page-card').prop('inert', true);
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Updating…');
                $('#quBulkDeleteBtn, #quBulkClearBtn').prop('disabled', true);

                var okCount = 0;
                var failList = [];

                function flashRow($row) {
                    $row.css('background', '#e8f8ef');
                    setTimeout(function() { $row.css('background', ''); }, 900);
                }

                function next(i) {
                    if (i >= queue.length) {
                        $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Update');
                        $('#quBulkDeleteBtn, #quBulkClearBtn').prop('disabled', false);
                        $('.qu-page-card').prop('inert', false);
                        if (!failList.length) {
                            clearQuickUpdateSelection();
                            Swal.fire({
                                title: 'Updated!',
                                text: okCount + ' product' + (okCount === 1 ? '' : 's') + ' updated.',
                                icon: 'success',
                                confirmButtonColor: '#ff9f43'
                            });
                        } else {
                            Swal.fire({
                                title: okCount ? 'Partially updated' : 'Update failed',
                                html: (okCount ? (okCount + ' updated.<br>') : '')
                                    + failList.slice(0, 5).map(function(f) {
                                        return escapeHtml(f.name) + ': ' + escapeHtml(f.message);
                                    }).join('<br>')
                                    + (failList.length > 5 ? '<br>…' : ''),
                                icon: okCount ? 'warning' : 'error',
                                confirmButtonColor: '#ff9f43'
                            });
                            updateQuickUpdateBulkBar();
                        }
                        return;
                    }
                    var item = queue[i];
                    var $row = item.$row;
                    saveQuickUpdateRow($row, item.id, item.payload).done(function() {
                        okCount++;
                        selectedProductIds.delete(item.id);
                        $row.find('.qu-product-select').prop('checked', false);
                        $row.removeClass('qu-row-selected');
                        flashRow($row);
                        next(i + 1);
                    }).fail(function(err) {
                        failList.push({
                            name: item.name,
                            message: (err && err.message) ? err.message : 'Update failed.'
                        });
                        next(i + 1);
                    });
                }
                next(0);
            });

            $('#quBulkDeleteBtn').on('click', function() {
                var ids = Array.from(selectedProductIds);
                if (!ids.length) return;
                Swal.fire({
                    title: 'Move selected to Deleted Products?',
                    text: ids.length + ' product' + (ids.length === 1 ? '' : 's') + ' will move to Deleted Products. You can restore them anytime.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ea5455',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete'
                }).then(function(result) {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: '/api/bulkDeleteProducts',
                        type: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + authToken,
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                            'Accept': 'application/json'
                        },
                        data: {
                            ids: ids,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            clearQuickUpdateSelection();
                            Swal.fire({
                                title: 'Deleted!',
                                text: response.message || 'Moved to Deleted Products',
                                icon: response.status ? 'success' : 'warning',
                                confirmButtonColor: '#ff9f43'
                            });
                            loadQuickUpdateProducts(quPage);
                        },
                        error: function(xhr) {
                            var message = 'Something went wrong!';
                            if (xhr.responseJSON) {
                                message = xhr.responseJSON.error || xhr.responseJSON.message || message;
                            }
                            Swal.fire({
                                title: 'Error!',
                                text: message,
                                icon: 'error',
                                confirmButtonColor: '#ff9f43'
                            });
                        }
                    });
                });
            });

            $(document).on('click', '#quickUpdateProductsBody .qu-save-btn', function() {
                var $btn = $(this);
                var $row = $btn.closest('tr.quick-update-row');
                var id = $row.data('id');
                if (!id) return;

                var built = buildQuickUpdatePayload($row, id);
                if (!built.ok) {
                    Swal.fire('Required', built.message, 'warning');
                    return;
                }

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                saveQuickUpdateRow($row, id, built).done(function() {
                    $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i>Update');
                    $row.css('background', '#e8f8ef');
                    setTimeout(function() { $row.css('background', ''); }, 900);
                }).fail(function(err) {
                    $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i>Update');
                    Swal.fire('Error', (err && err.message) ? err.message : 'Update failed.', 'error');
                });
            });

            function resetQuickUpdateDetailsForm() {
                productRate2.reset();
                $('#quDetailsProductId').val('');
                $('#quDetailsProductHint').text('');
                $('#quDetailsBaseName, #quDetailsBaseSku, #quDetailsBaseBarcode, #quDetailsBaseMrp, #quDetailsBasePrice, #quDetailsBaseWholesale, #quDetailsBasePurchase, #quDetailsBaseQty').val('');
                $('#quDetailsCategory').val('').trigger('change');
                setBrandValue($('#quDetailsBrand'), '');
                $('#quDetailsHsn, #quDetailsProductCode, #quDetailsBatch, #quDetailsSpecificQty, #quDetailsLabelCode, #quDetailsLabelRef, #quDetailsLocation, #quDetailsDescription').val('');
                $('#quDetailsMinStock, #quDetailsCost, #quDetailsLanding, #quDetailsRate2Price, #quDetailsRate2Mrp').val('');
            }

            function fillQuickUpdateDetails(product, $row) {
                $('#quDetailsProductId').val(product.id);
                $('#quDetailsProductHint').text(product.name ? ('— ' + product.name) : '');
                function rowOr(key) {
                    var v = ($row && $row.length) ? cellValue($row, key) : undefined;
                    return v === undefined ? QU_COLUMN_MAP[key].get(product) : v;
                }
                $('#quDetailsBaseName').val(String(rowOr('name') || '').trim());
                $('#quDetailsBaseSku').val(rowOr('sku'));
                $('#quDetailsBaseBarcode').val(rowOr('barcode'));
                $('#quDetailsBaseMrp').val(rowValue(product.id, $row, 'mrp'));
                $('#quDetailsBasePrice').val(rowOr('price'));
                $('#quDetailsBaseWholesale').val(rowValue(product.id, $row, 'wholesale'));
                $('#quDetailsBasePurchase').val(rowOr('purchase'));
                $('#quDetailsBaseQty').val(rowOr('qty'));
                $('#quDetailsCategory').val(rowOr('category') || '').trigger('change');
                setBrandValue($('#quDetailsBrand'), rowOr('brand'));
                $('#quDetailsHsn').val(product.hsn_code || '');
                $('#quDetailsProductCode').val(product.product_code || '');
                $('#quDetailsBatch').val(product.batch_no || '');
                $('#quDetailsSpecificQty').val(product.specific_qty || '');
                $('#quDetailsLabelCode').val(product.label_code || '');
                $('#quDetailsLabelRef').val(product.label_reference || '');
                $('#quDetailsLocation').val(product.item_location || '');
                $('#quDetailsMinStock').val(numOrEmpty(product.minimum_stock_qty));
                $('#quDetailsCost').val(numOrEmpty(product.cost_price));
                $('#quDetailsLanding').val(numOrEmpty(product.landing_cost));
                $('#quDetailsDescription').val(product.description || '');
                productRate2.fill(product, rowOr('barcode'));
                if ($row && $row.length) {
                    QU_COLUMNS.forEach(function(col) {
                        if (!col.modal || col.key === 'brand' || col.key === 'category') return;
                        var v = cellValue($row, col.key);
                        if (v !== undefined) $(col.modal).val(v);
                    });
                }
            }

            $(document).on('click', '#quickUpdateProductsBody .qu-more-btn', function() {
                var $row = $(this).closest('tr.quick-update-row');
                var id = $row.data('id');
                if (!id) return;

                resetQuickUpdateDetailsForm();
                $('#quDetailsLoading').removeClass('d-none');
                var modalEl = document.getElementById('quickUpdateDetailsModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else {
                    $('#quickUpdateDetailsModal').modal('show');
                }

                var hintName = rowValue(id, $row, 'name');
                $('#quDetailsProductHint').text(hintName ? ('— ' + hintName) : '');
                $('#quDetailsProductId').val(id);

                $.ajax({
                    url: '/api/product-view/' + id,
                    method: 'GET',
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        $('#quDetailsLoading').addClass('d-none');
                        var product = (res && res.product) ? res.product : res;
                        if (!product || !product.id) {
                            Swal.fire('Error', 'Could not load product details.', 'error');
                            return;
                        }
                        if (String(product.id) === $('#quDetailsProductId').val()) fillQuickUpdateDetails(product, $row);
                    },
                    error: function(xhr) {
                        $('#quDetailsLoading').addClass('d-none');
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Could not load product details.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            });

            $('#quDetailsSaveBtn').on('click', function() {
                var $btn = $(this);
                var id = $('#quDetailsProductId').val();
                if (!id) return;

                var $row = $('#quickUpdateProductsBody tr.quick-update-row[data-id="' + id + '"]');
                function rowOrBase(key, baseSel) {
                    var v = $row.length ? cellValue($row, key) : undefined;
                    return v === undefined ? $(baseSel).val() : v;
                }
                var name = String(rowOrBase('name', '#quDetailsBaseName') || '').trim();
                var price = rowOrBase('price', '#quDetailsBasePrice');

                if (!name) {
                    Swal.fire('Required', 'Product name is required.', 'warning');
                    return;
                }
                if (price === '' || isNaN(parseFloat(price))) {
                    Swal.fire('Required', 'Valid price is required.', 'warning');
                    return;
                }

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving…');
                ensureBrandId(brandFieldValue($('#quDetailsBrand'))).done(function(brandId) {
                ensureCategoryId($('#quDetailsCategory').val()).done(function(categoryId) {
                var data = {
                        product_id: id,
                        name: name,
                        SKU: rowOrBase('sku', '#quDetailsBaseSku'),
                        barcode: rowOrBase('barcode', '#quDetailsBaseBarcode'),
                        mrp: rowOrBase('mrp', '#quDetailsBaseMrp'),
                        price: price,
                        wholesale_price: rowOrBase('wholesale', '#quDetailsBaseWholesale'),
                        purchase_price: rowOrBase('purchase', '#quDetailsBasePurchase'),
                        quantity: rowOrBase('qty', '#quDetailsBaseQty'),
                        category_id: categoryId || '',
                        brand_id: brandId,
                        hsn_code: $('#quDetailsHsn').val(),
                        product_code: $('#quDetailsProductCode').val(),
                        batch_no: $('#quDetailsBatch').val(),
                        specific_qty: $('#quDetailsSpecificQty').val(),
                        label_code: $('#quDetailsLabelCode').val(),
                        label_reference: $('#quDetailsLabelRef').val(),
                        item_location: $('#quDetailsLocation').val(),
                        minimum_stock_qty: $('#quDetailsMinStock').val(),
                        cost_price: $('#quDetailsCost').val(),
                        landing_cost: $('#quDetailsLanding').val(),
                        description: $('#quDetailsDescription').val(),
                        rate2_price: $('#quDetailsRate2Price').val(),
                        rate2_mrp: $('#quDetailsRate2Mrp').val(),
                        rate2_name: $('#quDetailsRate2Price').data('rate2-name') || 'Rate 2',
                        ...productRate2.generated()
                };
                if ($row.length && cellValue($row, 'name_hindi') !== undefined) {
                    data.name_hindi = cellValue($row, 'name_hindi');
                }
                $.ajax({
                    url: '/api/quick-update-product',
                    method: 'POST',
                    data: data,
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(res) {
                        $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Update Details');
                        if (!res || !res.status) {
                            Swal.fire('Error', (res && res.message) || 'Update failed.', 'error');
                            return;
                        }
                        var detailsEl = document.getElementById('quickUpdateDetailsModal');
                        if (detailsEl && typeof bootstrap !== 'undefined') {
                            bootstrap.Modal.getOrCreateInstance(detailsEl).hide();
                        } else {
                            $('#quickUpdateDetailsModal').modal('hide');
                        }
                        mergeSavedProduct(id, data, res.data);
                        if ($row.length) {
                            syncRowInputs($row, id);
                            $row.css('background', '#e8f8ef');
                            setTimeout(function() { $row.css('background', ''); }, 900);
                        }
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'Details updated',
                            showConfirmButton: false,
                            timer: 1600
                        });
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Update Details');
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Update failed.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
                }).fail(function(err) {
                    $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Update Details');
                    Swal.fire('Category', (err && err.message) ? err.message : 'Could not create category.', 'error');
                });
                }).fail(function(err) {
                    $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Update Details');
                    Swal.fire('Brand', (err && err.message) ? err.message : 'Could not create brand.', 'error');
                });
            });

            // ---- Find & Replace (table draft only; save via bulk Update) ----
            var QU_FR_FIELDS = {
                category: { kind: 'category', label: 'Category', db: 'category_id', col: 'category' },
                brand: { kind: 'brand', label: 'Brand', db: 'brand_id', col: 'brand' },
                name: { kind: 'text', label: 'Name', db: 'name', col: 'name', requireFind: false },
                name_hindi: { kind: 'text', label: 'Hindi Name', db: 'name_hindi', col: 'name_hindi' },
                sku: { kind: 'text', label: 'SKU', db: 'SKU', col: 'sku' },
                barcode: { kind: 'text', label: 'Barcode', db: 'barcode', col: 'barcode' },
                mrp: { kind: 'number', label: 'MRP', db: 'mrp', col: 'mrp' },
                price: { kind: 'number', label: 'Price', db: 'price', col: 'price' },
                purchase: { kind: 'number', label: 'Purchase', db: 'purchase_price', col: 'purchase' },
                qty: { kind: 'number', label: 'Qty', db: 'quantity', col: 'qty' },
                cost_price: { kind: 'number', label: 'Cost Price', db: 'cost_price', col: 'cost_price' },
                landing_cost: { kind: 'number', label: 'Landing Cost', db: 'landing_cost', col: 'landing_cost' },
                minimum_stock_qty: { kind: 'number', label: 'Min Stock Qty', db: 'minimum_stock_qty', col: 'minimum_stock_qty' },
                hsn_code: { kind: 'text', label: 'HSN Code', db: 'hsn_code', col: 'hsn_code' },
                product_code: { kind: 'text', label: 'Product Code', db: 'product_code', col: 'product_code' },
                batch_no: { kind: 'text', label: 'Batch No', db: 'batch_no', col: 'batch_no' },
                specific_qty: { kind: 'text', label: 'Specific Qty', db: 'specific_qty', col: 'specific_qty' },
                label_code: { kind: 'text', label: 'Label Code', db: 'label_code', col: 'label_code' },
                label_reference: { kind: 'text', label: 'Label Reference', db: 'label_reference', col: 'label_reference' },
                item_location: { kind: 'text', label: 'Item Location', db: 'item_location', col: 'item_location' },
                description: { kind: 'text', label: 'Description', db: 'description', col: 'description' }
            };

            function getFrFieldMeta(key) {
                return QU_FR_FIELDS[key] || QU_FR_FIELDS.category;
            }

            function findBrandById(id) {
                id = String(id || '');
                if (!id) return null;
                return quBrands.filter(function(b) { return String(b.id) === id; })[0] || null;
            }

            function syncFindReplaceFieldUi() {
                var field = $('#quFrField').val() || 'category';
                var meta = getFrFieldMeta(field);
                var kind = meta.kind;
                $('#quFindReplaceModal .qu-fr-field-box').each(function() {
                    $(this).toggleClass('d-none', $(this).attr('data-fr-kind') !== kind);
                });
                $('#quFrMatchWrap').toggleClass('d-none', kind !== 'text');
                if (kind === 'text') {
                    $('#quFrFindHint').text('Leave blank to set every product in scope. Or enter text to find (Contains / Exact).');
                    $('#quFrReplaceHint').text('New full value (Exact / blank find), or replacement text (Contains).');
                    $('#quFrFindText').attr('placeholder', 'Find in ' + meta.label + '…');
                    $('#quFrReplaceText').attr('placeholder', 'Replace / set ' + meta.label + '…');
                } else if (kind === 'number') {
                    $('#quFrFindHint').text('Leave blank to set every product in scope. Or enter exact number to find.');
                    $('#quFrReplaceHint').text('New number to set on matching products.');
                    $('#quFrFindNumber').attr('placeholder', 'Find exact ' + meta.label + '…');
                    $('#quFrReplaceNumber').attr('placeholder', 'Set new ' + meta.label + '…');
                } else {
                    $('#quFrFindHint').text('Leave blank to set every product in the chosen scope.');
                    $('#quFrReplaceHint').text('Pick a value, or type a new name to create it.');
                }
                $('#quFrPreview').addClass('d-none').text('');
            }

            function initFindReplaceSelects() {
                if (!$.fn.select2) return;
                var $modal = $('#quFindReplaceModal');
                ['#quFrFindCategory', '#quFrReplaceCategory'].forEach(function(sel) {
                    var $el = $(sel);
                    if ($el.data('select2')) $el.select2('destroy');
                    $el.select2({
                        tags: sel === '#quFrReplaceCategory',
                        placeholder: sel === '#quFrReplaceCategory' ? 'Search or create category' : 'Any / find category',
                        allowClear: true,
                        width: '100%',
                        dropdownParent: $modal,
                        createTag: function(params) {
                            if (sel !== '#quFrReplaceCategory') return null;
                            var term = $.trim(params.term || '');
                            if (!term) return null;
                            if (findCategoryByName(term)) return null;
                            return { id: '__new__:' + term, text: '+ Create "' + term + '"', newTag: true, categoryName: term };
                        }
                    });
                });
                ['#quFrFindBrand', '#quFrReplaceBrand'].forEach(function(sel) {
                    var $el = $(sel);
                    if ($el.data('select2')) $el.select2('destroy');
                    $el.select2({
                        tags: sel === '#quFrReplaceBrand',
                        placeholder: sel === '#quFrReplaceBrand' ? 'Search or create brand' : 'Any / find brand',
                        allowClear: true,
                        width: '100%',
                        dropdownParent: $modal,
                        createTag: function(params) {
                            if (sel !== '#quFrReplaceBrand') return null;
                            var term = $.trim(params.term || '');
                            if (!term) return null;
                            if (findBrandByName(term)) return null;
                            return { id: '__new__:' + term, text: '+ Create "' + term + '"', newTag: true, brandName: term };
                        }
                    });
                });

                $('#quFrReplaceCategory').off('select2:select.quFrCat').on('select2:select.quFrCat', function(e) {
                    var data = e.params && e.params.data ? e.params.data : null;
                    if (!data || !(data.newTag || String(data.id || '').indexOf('__new__:') === 0)) return;
                    var name = String(data.categoryName || String(data.id || '').replace(/^__new__:/, '')).trim();
                    var $this = $(this);
                    $this.prop('disabled', true);
                    ensureCategoryId(name).done(function(id) {
                        $this.find('option[value^="__new__:"]').remove();
                        if (!$this.find('option[value="' + String(id).replace(/"/g, '\\"') + '"]').length) {
                            $this.append($('<option></option>').attr('value', id).text(name));
                        }
                        $this.val(String(id)).trigger('change');
                    }).fail(function(err) {
                        $this.find('option[value^="__new__:"]').remove();
                        $this.val('').trigger('change');
                        Swal.fire('Category', (err && err.message) || 'Could not create category.', 'error');
                    }).always(function() {
                        $this.prop('disabled', false);
                    });
                });

                $('#quFrReplaceBrand').off('select2:select.quFrBrand').on('select2:select.quFrBrand', function(e) {
                    var data = e.params && e.params.data ? e.params.data : null;
                    if (!data || !(data.newTag || String(data.id || '').indexOf('__new__:') === 0)) return;
                    var name = String(data.brandName || String(data.id || '').replace(/^__new__:/, '')).trim();
                    var $this = $(this);
                    $this.prop('disabled', true);
                    ensureBrandId(name).done(function(id) {
                        $this.find('option[value^="__new__:"]').remove();
                        if (!$this.find('option[value="' + String(id).replace(/"/g, '\\"') + '"]').length) {
                            $this.append($('<option></option>').attr('value', id).text(name));
                        }
                        rememberBrand({ id: id, name: name });
                        $this.val(String(id)).trigger('change');
                    }).fail(function(err) {
                        $this.find('option[value^="__new__:"]').remove();
                        $this.val('__none__').trigger('change');
                        Swal.fire('Brand', (err && err.message) || 'Could not create brand.', 'error');
                    }).always(function() {
                        $this.prop('disabled', false);
                    });
                });
            }

            function getFindReplaceValues() {
                var field = $('#quFrField').val() || 'category';
                var meta = getFrFieldMeta(field);
                var scope = $('#quFrScope').val() || 'selected';
                var findValue = '';
                var replaceValue = '';
                if (meta.kind === 'category') {
                    findValue = String($('#quFrFindCategory').val() || '');
                    replaceValue = String($('#quFrReplaceCategory').val() || '');
                } else if (meta.kind === 'brand') {
                    findValue = String($('#quFrFindBrand').val() || '');
                    replaceValue = String($('#quFrReplaceBrand').val() || '');
                } else if (meta.kind === 'number') {
                    findValue = String($('#quFrFindNumber').val() || '').trim();
                    replaceValue = String($('#quFrReplaceNumber').val() || '').trim();
                } else {
                    findValue = String($('#quFrFindText').val() || '').trim();
                    replaceValue = String($('#quFrReplaceText').val() || '');
                }
                return {
                    field: field,
                    meta: meta,
                    scope: scope,
                    findValue: findValue,
                    replaceValue: replaceValue,
                    matchMode: $('#quFrMatchMode').val() || 'contains'
                };
            }

            function resolveReplaceValue(opts) {
                var deferred = $.Deferred();
                if (opts.field === 'category' && String(opts.replaceValue || '').indexOf('__new__:') === 0) {
                    ensureCategoryId(opts.replaceValue).done(function(id) {
                        opts.replaceValue = String(id || '');
                        deferred.resolve(opts);
                    }).fail(function(err) { deferred.reject(err); });
                    return deferred.promise();
                }
                if (opts.field === 'brand') {
                    var raw = String(opts.replaceValue || '');
                    if (raw.indexOf('__new__:') === 0 || (raw && raw !== '__none__' && !/^\d+$/.test(raw))) {
                        var name = raw.replace(/^__new__:/, '');
                        ensureBrandId(name).done(function(id) {
                            opts.replaceValue = String(id || '');
                            rememberBrand({ id: id, name: name });
                            deferred.resolve(opts);
                        }).fail(function(err) { deferred.reject(err); });
                        return deferred.promise();
                    }
                }
                deferred.resolve(opts);
                return deferred.promise();
            }

            function rowMatchesFind($row, opts) {
                var meta = opts.meta || getFrFieldMeta(opts.field);
                var findValue = String(opts.findValue || '');
                if (meta.kind === 'category') {
                    if (!findValue) return true;
                    var catVal = String(cellValue($row, 'category') || '');
                    if (findValue === '__none__') return !catVal;
                    return catVal === findValue;
                }
                if (meta.kind === 'brand') {
                    if (!findValue) return true;
                    var brandName = String(cellValue($row, 'brand') || '').trim();
                    if (findValue === '__none__') return !brandName;
                    var known = findBrandById(findValue);
                    if (known) return brandName.toLowerCase() === String(known.name || '').trim().toLowerCase();
                    return brandName.toLowerCase() === findValue.toLowerCase();
                }
                if (meta.kind === 'number') {
                    if (!findValue) return true;
                    var numVal = String(cellValue($row, meta.col) || '').trim();
                    if (numVal === '') return false;
                    return parseFloat(numVal) === parseFloat(findValue);
                }
                // text
                if (!findValue) return true;
                var textVal = String(cellValue($row, meta.col) || '');
                if (meta.col === 'barcode') {
                    textVal = String(cellValue($row, 'barcode') || '');
                }
                if (opts.matchMode === 'exact') {
                    return textVal.trim().toLowerCase() === findValue.toLowerCase();
                }
                return textVal.toLowerCase().indexOf(findValue.toLowerCase()) !== -1;
            }

            function getFindReplaceTargetRows(opts) {
                var $rows = $('#quickUpdateProductsBody tr.quick-update-row');
                if (opts.scope === 'selected') {
                    $rows = $rows.filter(function() {
                        return selectedProductIds.has(String($(this).data('id') || ''));
                    });
                }
                return $rows.filter(function() {
                    return rowMatchesFind($(this), opts);
                });
            }

            function applyFindReplaceToRow($row, opts) {
                var meta = opts.meta || getFrFieldMeta(opts.field);
                var col = meta.col;
                if (meta.kind === 'category') {
                    if (!isColumnVisible('category')) return false;
                    var $cat = cellEl($row, 'category');
                    if (!$cat.length) return false;
                    var catId = String(opts.replaceValue || '');
                    if (catId && !$cat.find('option[value="' + catId.replace(/"/g, '\\"') + '"]').length) {
                        var knownCat = findCategoryById(catId);
                        $cat.append($('<option></option>').attr('value', catId).text(knownCat ? knownCat.name : catId));
                    }
                    $cat.val(catId).trigger('change');
                    return true;
                }
                if (meta.kind === 'brand') {
                    if (!isColumnVisible('brand')) return false;
                    var $brand = cellEl($row, 'brand');
                    if (!$brand.length) return false;
                    var brandVal = String(opts.replaceValue || '');
                    if (!brandVal || brandVal === '__none__') {
                        setBrandValue($brand, '');
                    } else {
                        var brand = findBrandById(brandVal) || findBrandByName(brandVal);
                        setBrandValue($brand, brand ? brand.name : brandVal);
                    }
                    return true;
                }
                if (meta.kind === 'number') {
                    if (!isColumnVisible(col)) return false;
                    var $num = cellEl($row, col);
                    if (!$num.length) return false;
                    $num.val(String(opts.replaceValue || '')).trigger('change');
                    return true;
                }
                // text / barcode
                if (!isColumnVisible(col)) return false;
                var findText = String(opts.findValue || '');
                var replaceText = String(opts.replaceValue || '');
                if (col === 'barcode') {
                    var $wrap = $row.find('.qu-barcode-wrap');
                    if (!$wrap.length) return false;
                    var oldBarcode = String(cellValue($row, 'barcode') || '');
                    var newBarcode = oldBarcode;
                    if (!findText || opts.matchMode === 'exact') {
                        newBarcode = replaceText;
                    } else {
                        var reBar = new RegExp(findText.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'ig');
                        newBarcode = oldBarcode.replace(reBar, replaceText);
                    }
                    if (newBarcode === oldBarcode && findText) return false;
                    setBarcodeCellValue($wrap, parseBarcodeList(newBarcode));
                    markQuickUpdateRowSelected($row);
                    return true;
                }
                var $el = cellEl($row, col);
                if (!$el.length) return false;
                var oldVal = String($el.val() || '');
                var newVal = oldVal;
                if (!findText || opts.matchMode === 'exact') {
                    newVal = replaceText;
                } else {
                    var re = new RegExp(findText.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'ig');
                    newVal = oldVal.replace(re, replaceText);
                }
                if (newVal === oldVal && findText) return false;
                $el.val(newVal).trigger('change');
                return true;
            }

            var quFrReviewState = { opts: null, items: [] };

            function syncFindReplaceApplyButton() {
                var scope = $('#quFrScope').val() || 'selected';
                if (scope === 'filtered') {
                    $('#quFrApplyBtn').html('<i class="fas fa-list-check me-1"></i> Review items');
                } else {
                    $('#quFrApplyBtn').html('<i class="fas fa-check me-1"></i> Apply to table');
                }
            }

            function buildFindReplaceApiPayload(opts, dryRun, includeItems, overrideIds) {
                var productIds = [];
                if (Array.isArray(overrideIds)) {
                    productIds = overrideIds;
                } else if (opts.scope === 'selected') {
                    productIds = Array.from(selectedProductIds);
                } else if (opts.scope === 'page') {
                    $('#quickUpdateProductsBody tr.quick-update-row').each(function() {
                        var id = String($(this).data('id') || '');
                        if (id) productIds.push(id);
                    });
                }
                var dateParams = getFindReplaceDateParams();
                return {
                    field: opts.field,
                    scope: Array.isArray(overrideIds) ? 'selected' : (opts.scope === 'filtered' ? 'filtered' : opts.scope),
                    find_value: opts.findValue,
                    replace_value: opts.replaceValue,
                    match_mode: opts.matchMode || 'contains',
                    dry_run: dryRun ? 1 : 0,
                    include_items: includeItems ? 1 : 0,
                    product_ids: productIds,
                    search: ($('#quickUpdateSearch').val() || '').trim(),
                    category_id: $('#quickUpdateCategory').val() || '',
                    date_field: dateParams.date_field,
                    date_filter: dateParams.date_filter,
                    date_from: dateParams.date_from,
                    date_to: dateParams.date_to,
                    sub_branch_id: localStorage.getItem('selectedSubAdminId') || '',
                    selectedSubAdminId: localStorage.getItem('selectedSubAdminId') || ''
                };
            }

            function updateFrReviewSaveCount() {
                var n = $('#quFrReviewBody .qu-fr-review-check:checked').length;
                $('#quFrReviewSaveCount').text(n);
                $('#quFrReviewSaveBtn').prop('disabled', n === 0);
                var totalVisible = $('#quFrReviewBody tr:visible .qu-fr-review-check').length;
                var checkedVisible = $('#quFrReviewBody tr:visible .qu-fr-review-check:checked').length;
                $('#quFrReviewCheckAll').prop('checked', totalVisible > 0 && checkedVisible === totalVisible);
                $('#quFrReviewCheckAll').prop('indeterminate', checkedVisible > 0 && checkedVisible < totalVisible);
            }

            function renderFrReviewRows(items) {
                var html = '';
                (items || []).forEach(function(item) {
                    html += '<tr data-id="' + item.id + '">'
                        + '<td><input type="checkbox" class="qu-fr-review-check" value="' + item.id + '" checked></td>'
                        + '<td>' + escapeHtml(item.name || '') + '</td>'
                        + '<td>' + escapeHtml(item.SKU || '—') + '</td>'
                        + '<td>' + escapeHtml(item.current || '—') + '</td>'
                        + '<td><strong>' + escapeHtml(item.next || '—') + '</strong></td>'
                        + '<td><button type="button" class="btn btn-sm btn-outline-danger qu-fr-review-remove" title="Remove from update">Remove</button></td>'
                        + '</tr>';
                });
                $('#quFrReviewBody').html(html || '<tr><td colspan="6" class="text-center text-muted py-3">No items</td></tr>');
                updateFrReviewSaveCount();
            }

            function openFrReviewModal(opts, res) {
                quFrReviewState.opts = opts;
                quFrReviewState.items = Array.isArray(res.items) ? res.items.slice() : [];
                var matched = res.matched || quFrReviewState.items.length;
                var note = matched + ' matched';
                if (res.items_truncated) {
                    note += ' · showing first ' + (res.items_limit || quFrReviewState.items.length) + ' for review';
                }
                $('#quFrReviewSummary').text(note + '. Uncheck or Remove rows to skip them.');
                $('#quFrReviewNote').text(
                    res.items_truncated
                        ? ('Only the first ' + (res.items_limit || 2000) + ' matches are listed. Narrow search/filter to review the rest.')
                        : 'Uncheck or remove rows you do not want to update. Only checked rows will be saved.'
                );
                $('#quFrReviewSearch').val('');
                renderFrReviewRows(quFrReviewState.items);

                var frEl = document.getElementById('quFindReplaceModal');
                if (frEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(frEl).hide();
                } else {
                    $('#quFindReplaceModal').modal('hide');
                }
                var reviewEl = document.getElementById('quFrReviewModal');
                if (reviewEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(reviewEl).show();
                } else {
                    $('#quFrReviewModal').modal('show');
                }
            }

            function runFindReplaceWholeData(apply) {
                var opts = getFindReplaceValues();
                if (opts.meta && opts.meta.kind === 'number' && opts.replaceValue === '') {
                    Swal.fire('Required', 'Enter a number in Replace with.', 'warning');
                    return;
                }
                var $previewBtn = $('#quFrPreviewBtn');
                var $applyBtn = $('#quFrApplyBtn');
                $previewBtn.prop('disabled', true);
                $applyBtn.prop('disabled', true);

                resolveReplaceValue(opts).done(function(ready) {
                    var payload = buildFindReplaceApiPayload(ready, true, !!apply);
                    $.ajax({
                        url: '/api/quick-update-find-replace',
                        method: 'POST',
                        data: payload,
                        headers: {
                            'Authorization': 'Bearer ' + authToken,
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                            'Accept': 'application/json'
                        },
                        success: function(res) {
                            $previewBtn.prop('disabled', false);
                            syncFindReplaceApplyButton();
                            $applyBtn.prop('disabled', false);
                            if (!res || !res.status) {
                                Swal.fire('Error', (res && res.message) || 'Preview failed.', 'error');
                                return;
                            }
                            var matched = res.matched || 0;
                            $('#quFrPreview').removeClass('d-none').text(
                                matched
                                    ? (matched + ' product' + (matched === 1 ? '' : 's') + ' match across whole data (all pages).')
                                    : (res.message || 'No matching products in whole data.')
                            );
                            if (!apply) return;
                            if (!matched) {
                                Swal.fire('No matches', res.message || 'No matching products found.', 'info');
                                return;
                            }
                            if (!Array.isArray(res.items) || !res.items.length) {
                                Swal.fire('Error', 'Could not load item list for review.', 'error');
                                return;
                            }
                            openFrReviewModal(ready, res);
                        },
                        error: function(xhr) {
                            $previewBtn.prop('disabled', false);
                            syncFindReplaceApplyButton();
                            $applyBtn.prop('disabled', false);
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Preview failed.';
                            Swal.fire('Error', msg, 'error');
                        }
                    });
                }).fail(function(err) {
                    $previewBtn.prop('disabled', false);
                    syncFindReplaceApplyButton();
                    $applyBtn.prop('disabled', false);
                    Swal.fire('Error', (err && err.message) || 'Could not prepare replace values.', 'error');
                });
            }

            function saveFrReviewSelection() {
                var opts = quFrReviewState.opts;
                if (!opts) return;
                var ids = $('#quFrReviewBody .qu-fr-review-check:checked').map(function() {
                    return String(this.value);
                }).get();
                if (!ids.length) {
                    Swal.fire('Nothing selected', 'Keep at least one item checked, or cancel.', 'info');
                    return;
                }
                var $btn = $('#quFrReviewSaveBtn');
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving…');
                var payload = buildFindReplaceApiPayload(opts, false, false, ids);
                // Reviewed IDs already matched; clear find so selected ids are updated as a set
                if (opts.meta && (opts.meta.kind === 'category' || opts.meta.kind === 'brand' || opts.meta.kind === 'number')) {
                    payload.find_value = '';
                } else if (opts.meta && opts.meta.kind === 'text') {
                    // Keep find for contains text-replace; for exact/blank-find treat as set on selected ids
                    if (!opts.findValue || opts.matchMode === 'exact') {
                        payload.find_value = '';
                        payload.match_mode = 'exact';
                    }
                }
                $.ajax({
                    url: '/api/quick-update-find-replace',
                    method: 'POST',
                    data: payload,
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    success: function(saveRes) {
                        $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Update <span id="quFrReviewSaveCount">' + ids.length + '</span> items');
                        if (!saveRes || !saveRes.status) {
                            Swal.fire('Error', (saveRes && saveRes.message) || 'Update failed.', 'error');
                            return;
                        }
                        var reviewEl = document.getElementById('quFrReviewModal');
                        if (reviewEl && typeof bootstrap !== 'undefined') {
                            bootstrap.Modal.getOrCreateInstance(reviewEl).hide();
                        } else {
                            $('#quFrReviewModal').modal('hide');
                        }
                        clearQuickUpdateSelection();
                        loadQuickUpdateProducts(quPage);
                        Swal.fire({
                            title: 'Saved',
                            text: saveRes.message || (ids.length + ' items updated.'),
                            icon: 'success',
                            confirmButtonColor: '#ff9f43'
                        });
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false).html('<i class="fas fa-save me-1"></i> Update <span id="quFrReviewSaveCount">' + ids.length + '</span> items');
                        updateFrReviewSaveCount();
                        var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Update failed.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }

            function runFindReplaceDraft(apply) {
                var opts = getFindReplaceValues();
                if (opts.scope === 'filtered') {
                    runFindReplaceWholeData(apply);
                    return;
                }
                if (opts.meta?.col && !QU_COLUMN_MAP[opts.meta.col]) {
                    Swal.fire('Choose Whole data', 'This field is available through the Whole data scope in Find & Replace.', 'info');
                    return;
                }
                if (opts.meta && opts.meta.kind === 'number' && opts.replaceValue === '') {
                    Swal.fire('Required', 'Enter a number in Replace with.', 'warning');
                    return;
                }
                if (opts.scope === 'selected' && !selectedProductIds.size) {
                    Swal.fire('Nothing selected', 'Select items first, or choose Whole page / Whole data.', 'info');
                    return;
                }
                var $previewBtn = $('#quFrPreviewBtn');
                var $applyBtn = $('#quFrApplyBtn');
                $previewBtn.prop('disabled', true);
                $applyBtn.prop('disabled', true);

                resolveReplaceValue(opts).done(function(ready) {
                    var meta = ready.meta || getFrFieldMeta(ready.field);
                    if (meta.col && !isColumnVisible(meta.col) && meta.kind !== 'category' && meta.kind !== 'brand') {
                        $previewBtn.prop('disabled', false);
                        $applyBtn.prop('disabled', false);
                        Swal.fire('Column hidden', 'Turn on the "' + meta.label + '" column first (Columns button), or use Whole data.', 'info');
                        return;
                    }
                    var $targets = getFindReplaceTargetRows(ready);
                    var count = $targets.length;
                    $previewBtn.prop('disabled', false);
                    $applyBtn.prop('disabled', false);

                    if (!apply) {
                        $('#quFrPreview').removeClass('d-none').text(
                            count
                                ? (count + ' row' + (count === 1 ? '' : 's') + ' will be filled and selected. Click Update on the orange bar to save.')
                                : 'No matching rows on this page.'
                        );
                        return;
                    }

                    if (!count) {
                        Swal.fire('No matches', 'No matching rows on this page.', 'info');
                        return;
                    }

                    var changed = 0;
                    $targets.each(function() {
                        var $row = $(this);
                        if (applyFindReplaceToRow($row, ready)) {
                            changed++;
                        }
                        markQuickUpdateRowSelected($row);
                        $row.css('background', '#fff7e6');
                        setTimeout(function() { $row.css('background', ''); }, 1200);
                    });
                    captureDrafts();

                    var modalEl = document.getElementById('quFindReplaceModal');
                    if (modalEl && typeof bootstrap !== 'undefined') {
                        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                    } else {
                        $('#quFindReplaceModal').modal('hide');
                    }

                    Swal.fire({
                        title: 'Ready to save',
                        html: (changed || count) + ' row' + ((changed || count) === 1 ? '' : 's')
                            + ' filled and selected.<br>Now click <b>Update</b> on the orange bar to save.',
                        icon: 'success',
                        confirmButtonColor: '#ff9f43'
                    });
                }).fail(function(err) {
                    $previewBtn.prop('disabled', false);
                    $applyBtn.prop('disabled', false);
                    Swal.fire('Error', (err && err.message) || 'Could not prepare replace values.', 'error');
                });
            }

            $('#quFrField').on('change', syncFindReplaceFieldUi);
            $('#quFrScope').on('change', function() {
                syncFindReplaceApplyButton();
                $('#quFrPreview').addClass('d-none').text('');
            });
            $('#quFrDateFilter').on('change', function() {
                syncFindReplaceDateRangeUi();
                $('#quFrPreview').addClass('d-none').text('');
            });
            $('#quFrDateField, #quFrDateFrom, #quFrDateTo').on('change', function() {
                $('#quFrPreview').addClass('d-none').text('');
            });
            $('#quFindReplaceBtn').on('click', function() {
                syncFindReplaceFieldUi();
                initFindReplaceSelects();
                // Prefill FR date filters from the page filters
                $('#quFrDateField').val($('#quickUpdateDateField').val() || 'created');
                $('#quFrDateFilter').val($('#quickUpdateDateFilter').val() || '');
                $('#quFrDateFrom').val($('#quickUpdateDateFrom').val() || '');
                $('#quFrDateTo').val($('#quickUpdateDateTo').val() || '');
                syncFindReplaceDateRangeUi();
                if (selectedProductIds.size > 0) {
                    $('#quFrScope').val('selected');
                } else {
                    $('#quFrScope').val('filtered');
                }
                syncFindReplaceApplyButton();
                var modalEl = document.getElementById('quFindReplaceModal');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                } else {
                    $('#quFindReplaceModal').modal('show');
                }
            });
            $('#quFrPreviewBtn').on('click', function() { runFindReplaceDraft(false); });
            $('#quFrApplyBtn').on('click', function() { runFindReplaceDraft(true); });

            $(document).on('change', '#quFrReviewBody .qu-fr-review-check', updateFrReviewSaveCount);
            $('#quFrReviewCheckAll').on('change', function() {
                var checked = this.checked;
                $('#quFrReviewBody tr:visible .qu-fr-review-check').prop('checked', checked);
                updateFrReviewSaveCount();
            });
            $('#quFrReviewSelectAll').on('click', function() {
                $('#quFrReviewBody .qu-fr-review-check').prop('checked', true);
                updateFrReviewSaveCount();
            });
            $('#quFrReviewClear').on('click', function() {
                $('#quFrReviewBody .qu-fr-review-check').prop('checked', false);
                updateFrReviewSaveCount();
            });
            $('#quFrReviewRemoveUnchecked').on('click', function() {
                $('#quFrReviewBody tr').has('.qu-fr-review-check:not(:checked)').remove();
                quFrReviewState.items = quFrReviewState.items.filter(function(item) {
                    return $('#quFrReviewBody tr[data-id="' + item.id + '"]').length > 0;
                });
                updateFrReviewSaveCount();
            });
            $(document).on('click', '#quFrReviewBody .qu-fr-review-remove', function() {
                $(this).closest('tr').remove();
                updateFrReviewSaveCount();
            });
            $('#quFrReviewSearch').on('input', function() {
                var q = String($(this).val() || '').trim().toLowerCase();
                $('#quFrReviewBody tr').each(function() {
                    var $tr = $(this);
                    if (!$tr.data('id')) return;
                    var text = ($tr.text() || '').toLowerCase();
                    $tr.toggle(!q || text.indexOf(q) !== -1);
                });
                updateFrReviewSaveCount();
            });
            $('#quFrReviewSaveBtn').on('click', saveFrReviewSelection);
        });
    </script>
@endpush
