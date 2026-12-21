@extends('layout.app')

@section('title', 'Sales Pool Report')

@section('content')
@php
    $getInitials = function($name) {
        $name = trim($name ?? '');
        if (empty($name)) return 'NA';
        $words = preg_split('/\s+/', $name);
        if (count($words) >= 2) {
            return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        return strtoupper(substr($name, 0, min(2, strlen($name))));
    };
@endphp

<style>
    /* Responsive View Switching */
    .pool-mobile-list {
        display: none;
    }

    @media (min-width: 768px) {
        #salesPoolTabContent .table-responsive {
            display: block !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch;
        }
        .pool-mobile-list {
            display: none !important;
        }
    }

    @media (max-width: 767.98px) {
        #salesPoolTabContent .table-responsive {
            display: none !important;
        }
        .pool-mobile-list {
            display: block !important;
            padding: 12px 10px;
            background: #f8fafc;
        }
        .content {
            padding: 12px 10px !important;
        }
        .pagination-controls {
            padding: 12px !important;
        }
    }

    @media (max-width: 576px) {
        #salesPoolTab .nav-link {
            font-size: 11px !important;
            padding: 10px 6px !important;
            letter-spacing: 0 !important;
        }
    }

    /* Mobile Card Styling */
    .lead-mobile-card {
        background: #ffffff;
        border: 1px solid #eef2f6;
        border-radius: 14px;
        padding: 14px 16px;
        margin-bottom: 12px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
        position: relative;
    }

    .lead-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .lead-avatar-wrap {
        flex-shrink: 0;
    }

    .lead-avatar-initial {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #fef0e5;
        color: #e67e22;
        font-weight: 700;
        font-size: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        text-transform: uppercase;
    }

    .lead-info-wrap {
        flex: 1;
        min-width: 0;
        margin-left: 10px;
    }

    .lead-mobile-name {
        display: inline-block;
        font-size: 15px;
        font-weight: 700;
        color: #1b2850;
        line-height: 1.3;
        text-transform: uppercase;
        word-break: break-word;
    }

    .lead-mobile-code {
        font-size: 11px;
        font-weight: 600;
        color: #94a3b8;
        margin-top: 2px;
        line-height: 1.2;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .lead-actions-wrap {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .lead-card-divider {
        border-top: 1px dashed #e2e8f0;
        margin: 12px 0 10px 0;
    }

    .lead-card-footer {
        display: flex;
        align-items: flex-start;
        width: 100%;
        gap: 8px;
    }

    .lead-field-col {
        flex: 1 1 0;
        width: 33.333%;
        min-width: 0;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .lead-field-col .field-label {
        display: block;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 500;
        margin-bottom: 3px;
        line-height: 1.2;
        text-align: center;
        width: 100%;
    }

    .lead-field-col .field-value {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        text-align: center;
        font-size: 12px;
        font-weight: 700;
        color: #1e293b;
        line-height: 1.3;
        min-height: 24px;
    }

    .lead-card-comment {
        margin-top: 8px;
        padding-top: 6px;
        border-top: 1px dashed #f1f5f9;
        font-size: 11.5px;
        color: #64748b;
        line-height: 1.4;
    }

    /* Dark theme support */
    :root[data-theme="dark"] .lead-mobile-card {
        background: #1e293b;
        border-color: #334155;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.2);
    }

    :root[data-theme="dark"] .lead-mobile-name {
        color: #f8fafc;
    }

    :root[data-theme="dark"] .lead-field-col .field-value {
        color: #f1f5f9;
    }

    :root[data-theme="dark"] .lead-card-comment {
        color: #94a3b8;
        border-top-color: #334155;
    }

    :root[data-theme="dark"] .pool-mobile-list {
        background: #0f172a;
    }

    /* Custom Pagination Styling */
    .pagination .page-item .page-link {
        background-color: #5d6d7e;
        color: #fff;
        border: none;
        margin: 0 3px;
        padding: 4px 10px;
        border-radius: 6px;
        font-weight: bold;
    }

    .pagination .page-item:first-child .page-link,
    .pagination .page-item:last-child .page-link {
        background-color: #fff;
        color: #6c757d;
        border: 1px solid #dee2e6;
    }

    .pagination .page-item:first-child .page-link:hover,
    .pagination .page-item:last-child .page-link:hover {
        background-color: #f8f9fa;
        color: #495057;
        border-color: #dee2e6;
    }

    .pagination .page-item.active .page-link {
        background-color: #ff9f43 !important;
        color: #fff;
    }

    .pagination .page-item .page-link:hover {
        background-color: #4a5766;
        color: #fff;
    }

    .pagination .page-item.active .page-link:hover {
        background-color: #e68a35 !important;
    }

    .pagination .page-item.disabled .page-link {
        background-color: #fff !important;
        color: #dee2e6 !important;
        border: 1px solid #dee2e6 !important;
        cursor: not-allowed !important;
        pointer-events: none !important;
    }
</style>
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header mb-4">
        <div class="d-flex justify-content-between align-items-center w-100">
            <div>
                <h3 class="page-title text-bold" style="font-weight: 700; color: #1b2850;">
                    Sales Pool Report
                </h3>
            </div>
            <div class="d-flex gap-2 ms-auto">
                <button id="exportExcelBtn" class="btn btn-sm btn-success">
                    <i class="fas fa-file-excel me-1"></i> Excel
                </button>
                <button id="exportPdfBtn" class="btn btn-sm btn-danger">
                    <i class="fas fa-file-pdf me-1"></i> PDF
                </button>
                <a href="{{ route('sales.list') }}" class="btn" style="background: #1b2850; color: #fff;">
                    <i class="fa fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card mb-4 border-0 shadow-sm" style="border-radius: 10px;">
        <div class="card-body p-4">
            <form action="{{ route('sales-pool-report.index') }}" method="GET">
                <div class="row align-items-end g-3">
                    <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                        <label class="form-label text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">FROM DATE</label>
                        <input type="date" name="from_date" class="form-control" value="{{ $fromDate }}" style="height: 42px; border-radius: 6px;">
                    </div>
                    <div class="col-lg-3 col-md-4 col-sm-6 col-6">
                        <label class="form-label text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">TO DATE</label>
                        <input type="date" name="to_date" class="form-control" value="{{ $toDate }}" style="height: 42px; border-radius: 6px;">
                    </div>
                    <div class="col-lg-4 col-md-4 col-sm-8 col-6">
                        <label class="form-label text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">CUSTOMER</label>
                        <select name="customer_id" class="form-select select" style="height: 42px; border-radius: 6px;">
                            <option value="all" {{ empty($selectedCustomer) || $selectedCustomer == 'all' ? 'selected' : '' }}>All Customers</option>
                            @foreach ($customers as $cust)
                                <option value="{{ $cust->id }}" {{ $selectedCustomer == $cust->id ? 'selected' : '' }}>
                                    {{ $cust->name }} {{ $cust->phone ? '('.$cust->phone.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-12 col-sm-4 text-end col-6">
                        <button type="submit" class="btn text-white w-100 fw-bold d-flex align-items-center justify-content-center gap-2" style="height: 42px; background-color: #ff9f43; border: none; border-radius: 6px;">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 10px; border-left: 5px solid #ff9f43 !important;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.5px;">TOTAL BILLS</div>
                    <div class="h2 fw-bold mb-1" style="color: #1b2850;">{{ number_format($totalBills) }}</div>
                    <div class="text-muted small" style="font-size: 12px;">Confirmed sales orders</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 10px; border-left: 5px solid #ff9f43 !important;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.5px;">TOTAL QTY SOLD</div>
                    <div class="h2 fw-bold mb-1" style="color: #1b2850;">{{ number_format($totalQtySold, $totalQtySold == (int)$totalQtySold ? 0 : 2) }}</div>
                    <div class="text-muted small" style="font-size: 12px;">Units sold</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 10px; border-left: 5px solid #ff9f43 !important;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.5px;">TOTAL SALES</div>
                    <div class="h2 fw-bold mb-1" style="color: #1b2850;">{{ $currencySymbol ?? '₹' }} {{ number_format($totalSales, 2) }}</div>
                    <div class="text-muted small" style="font-size: 12px;">Total bill value</div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6 col-6">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 10px; border-left: 5px solid #ff9f43 !important;">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 11px; letter-spacing: 0.5px;">TOP CUSTOMER</div>
                    <div class="fw-bold mb-1 text-truncate" style="color: #1b2850; font-size: 17px; line-height: 1.3;" title="{{ $topCustomerName }}">
                        {{ $topCustomerName }}
                    </div>
                    <div class="text-muted small" style="font-size: 12px;">Total Spent: <span class="fw-bold" style="color: #1b2850;">{{ $currencySymbol ?? '₹' }} {{ number_format($topCustomerSpent, 2) }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs Container -->
    <div class="card border-0 shadow-sm" style="border-radius: 10px; overflow: hidden;">
        <div class="card-header bg-light border-bottom-0 p-0">
            <ul class="nav nav-tabs nav-justified border-bottom-0" id="salesPoolTab" role="tablist" style="background-color: #f8fafc;">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold text-uppercase py-3" id="hot-items-tab" data-bs-toggle="tab" data-bs-target="#hot-items" type="button" role="tab" aria-controls="hot-items" aria-selected="true" style="font-size: 12px; letter-spacing: 0.5px;">
                        <i class="fas fa-fire me-2"></i> HOT SELLING ITEMS
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold text-uppercase py-3" id="hot-customers-tab" data-bs-toggle="tab" data-bs-target="#hot-customers" type="button" role="tab" aria-controls="hot-customers" aria-selected="false" style="font-size: 12px; letter-spacing: 0.5px;">
                        <i class="fas fa-star me-2"></i> HOT CUSTOMERS
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-0">
            <div class="tab-content" id="salesPoolTabContent">
                <!-- HOT SELLING ITEMS TAB -->
                <div class="tab-pane fade show active" id="hot-items" role="tabpanel" aria-labelledby="hot-items-tab">
                    {{-- Mobile Cards List --}}
                    <div class="pool-mobile-list" id="hot-items-mobile-list">
                        @forelse ($hotItems as $index => $item)
                            <div class="lead-mobile-card pool-card-item">
                                <div class="lead-card-header">
                                    <div class="lead-avatar-wrap">
                                        <div class="lead-avatar-initial">{{ $getInitials($item->product_name ?? 'Product') }}</div>
                                    </div>
                                    <div class="lead-info-wrap">
                                        <span class="lead-mobile-name">
                                            {{ $item->product_name ?? 'N/A' }}
                                        </span>
                                        <div class="lead-mobile-code">
                                            #{{ $index + 1 }} RANK &bull; {{ strtoupper($item->category_name ?? 'DEFAULT CATEGORY') }}
                                        </div>
                                    </div>
                                    <div class="lead-actions-wrap">
                                        <span class="badge fw-bold" style="background: #fff3e8; color: #ff9f43; border: 1px solid #ffd8b3; font-size: 12px; padding: 5px 9px; border-radius: 6px;">
                                            #{{ $index + 1 }}
                                        </span>
                                    </div>
                                </div>
                                <div class="lead-card-divider"></div>
                                <div class="lead-card-footer">
                                    <div class="lead-field-col">
                                        <span class="field-label">Total Sales</span>
                                        <div class="field-value" style="color: #1b2850; font-weight: 700;">
                                            {{ $currencySymbol ?? '₹' }} {{ number_format($item->total_amount, 2) }}
                                        </div>
                                    </div>
                                    <div class="lead-field-col">
                                        <span class="field-label">Qty Sold</span>
                                        <div class="field-value">
                                            <span class="badge" style="background-color: #e0f2fe; color: #0284c7; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                                                {{ number_format($item->total_qty, $item->total_qty == (int)$item->total_qty ? 0 : 2) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="lead-field-col">
                                        <span class="field-label">Orders</span>
                                        <div class="field-value">
                                            <span class="badge" style="background-color: #ff9f43; color: #ffffff; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                                                {{ $item->bills_count }} Bills
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="lead-card-comment">
                                    <strong style="color: #475569;"><i class="fas fa-layer-group text-primary me-1"></i>Category:</strong> {{ $item->category_name ?? 'Default Category' }}
                                </div>
                                @if (!empty($item->product_sku) && $item->product_sku !== 'N/A')
                                    <div class="lead-card-comment" style="border-top: none; padding-top: 3px; margin-top: 3px;">
                                        <strong style="color: #475569;"><i class="fas fa-barcode text-secondary me-1"></i>SKU:</strong> {{ $item->product_sku }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-5 text-muted bg-white rounded-3 border my-3">
                                <i class="fas fa-box-open fa-2x mb-2 text-muted"></i>
                                <p class="mb-0 fw-semibold">No sales data found for the selected filter criteria.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Desktop Table View --}}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead style="background-color: #f8fafc; border-top: 1px solid #eef2f7; border-bottom: 2px solid #eef2f7;">
                                <tr class="text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                                    <th class="ps-4" style="width: 80px;">RANK</th>
                                    <th>PRODUCT NAME</th>
                                    <th>CATEGORY</th>
                                    <th>SKU</th>
                                    <th class="text-center">QTY SOLD</th>
                                    <th class="text-end">AMOUNT</th>
                                    <th class="text-center pe-4" style="width: 100px;">BILLS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($hotItems as $index => $item)
                                    <tr>
                                        <td class="ps-4 fw-bold" style="color: #ff9f43;">
                                            #{{ $index + 1 }}
                                        </td>
                                        <td class="fw-semibold" style="color: #1b2850;">
                                            {{ $item->product_name ?? 'N/A' }}
                                        </td>
                                        <td class="text-muted">
                                            {{ $item->category_name ?? 'Default Category' }}
                                        </td>
                                        <td class="text-muted">
                                            {{ $item->product_sku ?? 'N/A' }}
                                        </td>
                                        <td class="text-center fw-bold">
                                            {{ number_format($item->total_qty, $item->total_qty == (int)$item->total_qty ? 0 : 2) }}
                                        </td>
                                        <td class="text-end fw-bold" style="color: #1b2850;">
                                            {{ $currencySymbol ?? '₹' }} {{ number_format($item->total_amount, 2) }}
                                        </td>
                                        <td class="text-center pe-4">
                                            <span class="badge fw-bold px-2 py-1" style="background-color: #ff9f43; color: #ffffff; border-radius: 4px; font-size: 12px;">
                                                {{ $item->bills_count }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="fas fa-box-open fa-2x mb-2 text-muted"></i>
                                            <p class="mb-0">No sales data found for the selected filter criteria.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- HOT CUSTOMERS TAB -->
                <div class="tab-pane fade" id="hot-customers" role="tabpanel" aria-labelledby="hot-customers-tab">
                    {{-- Mobile Cards List --}}
                    <div class="pool-mobile-list" id="hot-customers-mobile-list">
                        @forelse ($hotCustomers as $index => $cust)
                            <div class="lead-mobile-card pool-card-item">
                                <div class="lead-card-header">
                                    <div class="lead-avatar-wrap">
                                        <div class="lead-avatar-initial">{{ $getInitials($cust->customer_name ?? 'Customer') }}</div>
                                    </div>
                                    <div class="lead-info-wrap">
                                        <span class="lead-mobile-name">
                                            {{ $cust->customer_name ?? 'Customer' }}
                                        </span>
                                        <div class="lead-mobile-code">
                                            #{{ $index + 1 }} RANK &bull; {{ $cust->total_bills }} CONFIRMED BILLS
                                        </div>
                                    </div>
                                    <div class="lead-actions-wrap">
                                        <span class="badge fw-bold" style="background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; font-size: 12px; padding: 5px 9px; border-radius: 6px;">
                                            #{{ $index + 1 }}
                                        </span>
                                    </div>
                                </div>
                                <div class="lead-card-divider"></div>
                                <div class="lead-card-footer">
                                    <div class="lead-field-col">
                                        <span class="field-label">Total Spent</span>
                                        <div class="field-value" style="color: #10b981; font-weight: 700;">
                                            {{ $currencySymbol ?? '₹' }} {{ number_format($cust->total_spent, 2) }}
                                        </div>
                                    </div>
                                    <div class="lead-field-col">
                                        <span class="field-label">Qty Purchased</span>
                                        <div class="field-value">
                                            <span class="badge" style="background-color: #e0f2fe; color: #0284c7; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                                                {{ number_format($cust->total_qty ?? 0, ($cust->total_qty ?? 0) == (int)($cust->total_qty ?? 0) ? 0 : 2) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="lead-field-col">
                                        <span class="field-label">Total Bills</span>
                                        <div class="field-value">
                                            <span class="badge" style="background-color: #38bdf8; color: #ffffff; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                                                {{ $cust->total_bills }} Bills
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                @if (!empty($cust->top_purchased_item) && $cust->top_purchased_item !== 'N/A')
                                    <div class="lead-card-comment">
                                        <strong style="color: #475569;"><i class="fas fa-star text-warning me-1"></i>Top Item:</strong> {{ $cust->top_purchased_item }}
                                    </div>
                                @endif
                                @if (!empty($cust->customer_phone))
                                    <div class="lead-card-comment" style="border-top: none; padding-top: 3px; margin-top: 3px;">
                                        <strong style="color: #475569;"><i class="fas fa-phone text-success me-1"></i>Phone:</strong> {{ $cust->customer_phone }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-5 text-muted bg-white rounded-3 border my-3">
                                <i class="fas fa-users-slash fa-2x mb-2 text-muted"></i>
                                <p class="mb-0 fw-semibold">No customer data found for the selected filter criteria.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Desktop Table View --}}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead style="background-color: #f8fafc; border-top: 1px solid #eef2f7; border-bottom: 2px solid #eef2f7;">
                                <tr class="text-uppercase text-muted" style="font-size: 11px; letter-spacing: 0.5px;">
                                    <th class="ps-4" style="width: 80px;">RANK</th>
                                    <th>CUSTOMER NAME</th>
                                    <th class="text-center" style="width: 120px;">TOTAL BILLS</th>
                                    <th class="text-center">QTY PURCHASED</th>
                                    <th class="text-end">TOTAL AMOUNT SPENT</th>
                                    <th class="ps-4">TOP PURCHASED ITEM</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($hotCustomers as $index => $cust)
                                    <tr>
                                        <td class="ps-4 fw-bold" style="color: #ff9f43;">
                                            #{{ $index + 1 }}
                                        </td>
                                        <td class="fw-semibold" style="color: #1b2850;">
                                            {{ $cust->customer_name }}
                                        </td>
                                        <td class="text-center">
                                            <span class="badge fw-bold px-2 py-1" style="background-color: #38bdf8; color: #ffffff; border-radius: 4px; font-size: 12px;">
                                                {{ $cust->total_bills }}
                                            </span>
                                        </td>
                                        <td class="text-center fw-bold">
                                            {{ number_format($cust->total_qty ?? 0, ($cust->total_qty ?? 0) == (int)($cust->total_qty ?? 0) ? 0 : 2) }}
                                        </td>
                                        <td class="text-end fw-bold" style="color: #10b981;">
                                            {{ $currencySymbol ?? '₹' }} {{ number_format($cust->total_spent, 2) }}
                                        </td>
                                        <td class="ps-4 fw-semibold" style="color: #334155;">
                                            {{ $cust->top_purchased_item }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <i class="fas fa-users-slash fa-2x mb-2 text-muted"></i>
                                            <p class="mb-0">No customer data found for the selected filter criteria.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pagination Controls Footer -->
        <div class="pagination-controls d-flex flex-column flex-md-row justify-content-between align-items-center p-3 border-top" style="background-color: #ffffff;">
            <div class="d-flex align-items-center mb-3 mb-md-0">
                <span class="me-2" style="font-size: 14px; color: #555;">Show per page :</span>
                <select id="per-page-select" class="form-select form-select-sm" style="width: auto; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="10" selected>10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <span class="ms-3" style="font-size: 14px; color: #555;">
                    <span id="pagination-from">0</span> - <span id="pagination-to">0</span> of <span id="pagination-total">0</span> items
                </span>
            </div>
            <nav aria-label="Page navigation">
                <ul class="pagination pagination-sm mb-0" id="pagination-numbers">
                </ul>
            </nav>
        </div>
    </div>
</div>

<style>
    .nav-tabs .nav-link {
        color: #6c757d !important;
        border: none !important;
        border-bottom: 3px solid transparent !important;
        background: transparent !important;
        border-radius: 0 !important;
    }
    .nav-tabs .nav-link:hover {
        color: #ff9f43 !important;
    }
    .nav-tabs .nav-link.active {
        color: #ff9f43 !important;
        border-bottom: 3px solid #ff9f43 !important;
        background: #ffffff !important;
    }
    .pagination-controls .pagination .page-link {
        color: #1b2850 !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 4px !important;
        margin: 0 2px !important;
        font-weight: 600 !important;
        font-size: 13px !important;
    }
    .pagination-controls .pagination .page-item.active .page-link {
        background-color: #ff9f43 !important;
        border-color: #ff9f43 !important;
        color: #ffffff !important;
    }
    .pagination-controls .pagination .page-item.disabled .page-link {
        color: #cbd5e1 !important;
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function getActiveTabType() {
        const activeTab = document.querySelector('#salesPoolTab .nav-link.active');
        if (activeTab && activeTab.id === 'hot-customers-tab') {
            return 'hot_customers';
        }
        return 'hot_items';
    }

    function triggerExport(exportUrl) {
        const fromDate = document.querySelector('input[name="from_date"]')?.value || '';
        const toDate = document.querySelector('input[name="to_date"]')?.value || '';
        const customerId = document.querySelector('select[name="customer_id"]')?.value || 'all';
        const type = getActiveTabType();

        const params = new URLSearchParams({
            from_date: fromDate,
            to_date: toDate,
            customer_id: customerId,
            type: type
        });

        window.location.href = exportUrl + '?' + params.toString();
    }

    const excelBtn = document.getElementById('exportExcelBtn');
    if (excelBtn) {
        excelBtn.addEventListener('click', function() {
            triggerExport("{{ route('sales.pool_report.excel') }}");
        });
    }

    const pdfBtn = document.getElementById('exportPdfBtn');
    if (pdfBtn) {
        pdfBtn.addEventListener('click', function() {
            triggerExport("{{ route('sales.pool_report.pdf') }}");
        });
    }

    let currentPage = 1;
    let perPage = parseInt(document.getElementById('per-page-select')?.value || '10');

    function getActivePane() {
        const activeTabBtn = document.querySelector('#salesPoolTab .nav-link.active') || document.querySelector('#salesPoolTab .nav-link');
        if (activeTabBtn) {
            const targetId = activeTabBtn.getAttribute('data-bs-target') || activeTabBtn.getAttribute('data-target') || activeTabBtn.getAttribute('href');
            if (targetId && targetId.startsWith('#')) {
                const pane = document.querySelector(targetId);
                if (pane) return pane;
            }
        }
        return document.querySelector('#salesPoolTabContent .tab-pane.active')
            || document.querySelector('#salesPoolTabContent .tab-pane.show')
            || document.querySelector('#salesPoolTabContent .tab-pane');
    }

    function buildPaginationButtons(current, total) {
        let html = '';
        const prevDisabled = current === 1 ? 'disabled' : '';
        html += `<li class="page-item ${prevDisabled}">
            <a class="page-link" href="javascript:void(0)" data-page="${current - 1}">Previous</a>
        </li>`;

        if (total <= 7) {
            for (let i = 1; i <= total; i++) {
                const active = i === current ? 'active' : '';
                html += `<li class="page-item ${active}"><a class="page-link" href="javascript:void(0)" data-page="${i}">${i}</a></li>`;
            }
        } else {
            let startPage = Math.max(1, current - 2);
            let endPage = Math.min(total, current + 2);

            if (current <= 3) {
                endPage = 5;
            } else if (current >= total - 2) {
                startPage = total - 4;
            }

            if (startPage > 1) {
                html += `<li class="page-item ${current === 1 ? 'active' : ''}"><a class="page-link" href="javascript:void(0)" data-page="1">1</a></li>`;
                if (startPage > 2) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }

            for (let i = startPage; i <= endPage; i++) {
                const active = i === current ? 'active' : '';
                html += `<li class="page-item ${active}"><a class="page-link" href="javascript:void(0)" data-page="${i}">${i}</a></li>`;
            }

            if (endPage < total) {
                if (endPage < total - 1) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
                html += `<li class="page-item ${current === total ? 'active' : ''}"><a class="page-link" href="javascript:void(0)" data-page="${total}">${total}</a></li>`;
            }
        }

        const nextDisabled = current === total ? 'disabled' : '';
        html += `<li class="page-item ${nextDisabled}">
            <a class="page-link" href="javascript:void(0)" data-page="${current + 1}">Next</a>
        </li>`;

        return html;
    }

    function renderPagination() {
        const pane = getActivePane();
        if (!pane) return;

        const table = pane.querySelector('table');
        let dataRows = [];
        if (table && table.querySelector('tbody')) {
            const allRows = Array.from(table.querySelector('tbody').querySelectorAll('tr'));
            dataRows = allRows.filter(tr => {
                const tds = tr.querySelectorAll('td');
                if (tds.length <= 1) return false;
                if (tds[0].hasAttribute('colspan')) return false;
                return true;
            });
        }

        const mobileList = pane.querySelector('.pool-mobile-list');
        let cardItems = [];
        if (mobileList) {
            cardItems = Array.from(mobileList.querySelectorAll('.pool-card-item'));
        }

        const totalItems = Math.max(dataRows.length, cardItems.length);

        const fromSpan = document.getElementById('pagination-from');
        const toSpan = document.getElementById('pagination-to');
        const totalSpan = document.getElementById('pagination-total');
        const paginationUl = document.getElementById('pagination-numbers');

        if (totalItems === 0) {
            if (fromSpan) fromSpan.textContent = '0';
            if (toSpan) toSpan.textContent = '0';
            if (totalSpan) totalSpan.textContent = '0';
            if (paginationUl) paginationUl.innerHTML = '';
            return;
        }

        const totalPages = Math.ceil(totalItems / perPage);
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * perPage;
        const endIdx = Math.min(startIdx + perPage, totalItems);

        dataRows.forEach((row, idx) => {
            row.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
        });

        cardItems.forEach((card, idx) => {
            card.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
        });

        if (fromSpan) fromSpan.textContent = (startIdx + 1).toString();
        if (toSpan) toSpan.textContent = endIdx.toString();
        if (totalSpan) totalSpan.textContent = totalItems.toString();

        if (paginationUl) {
            paginationUl.innerHTML = buildPaginationButtons(currentPage, totalPages);
        }
    }

    const perPageSelect = document.getElementById('per-page-select');
    if (perPageSelect) {
        perPageSelect.addEventListener('change', function() {
            perPage = parseInt(this.value);
            currentPage = 1;
            renderPagination();
        });
    }

    const paginationUl = document.getElementById('pagination-numbers');
    if (paginationUl) {
        paginationUl.addEventListener('click', function(e) {
            const targetLink = e.target.closest('a.page-link');
            if (!targetLink) return;
            const parentLi = targetLink.closest('li.page-item');
            if (parentLi && parentLi.classList.contains('disabled')) return;

            const page = parseInt(targetLink.getAttribute('data-page'));
            if (!isNaN(page) && page !== currentPage) {
                currentPage = page;
                renderPagination();
            }
        });
    }

    const tabButtons = document.querySelectorAll('#salesPoolTab button');
    tabButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            setTimeout(function() {
                currentPage = 1;
                renderPagination();
            }, 50);
        });
    });

    if (window.jQuery) {
        window.jQuery('#salesPoolTab button[data-bs-toggle="tab"], #salesPoolTab a[data-toggle="tab"]').on('shown.bs.tab', function() {
            currentPage = 1;
            renderPagination();
        });
    }

    renderPagination();
    setTimeout(renderPagination, 100);
});
</script>
@endsection
