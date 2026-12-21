<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sales Pool Report PDF</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 8mm;
        }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #333333;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        .pdf-wrapper {
            width: 100%;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .company-title {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1b2850;
            margin: 0 0 3px 0;
        }

        .company-details {
            font-size: 10px;
            color: #555555;
            line-height: 1.3;
        }

        .divider {
            height: 2px;
            background-color: #ff9f43;
            border: none;
            margin: 8px 0 14px 0;
        }

        .report-title {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            color: #1b2850;
            margin-bottom: 8px;
        }

        .filter-banner {
            background-color: #f8fafc;
            border: 1px solid #eef2f7;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 10px;
        }

        .filter-banner table {
            width: 100%;
            border-collapse: collapse;
        }

        .filter-banner td {
            padding: 2px 4px;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #e2e8f0;
            padding: 6px 8px;
            font-size: 10.5px;
        }

        .report-table thead tr {
            background-color: #ff9f43;
            color: #ffffff;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9.5px;
            letter-spacing: 0.3px;
        }

        .report-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .rank-cell {
            font-weight: bold;
            color: #ff9f43;
            text-align: center;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .badge {
            background-color: #ff9f43;
            color: #ffffff;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 9px;
            display: inline-block;
        }

        .badge-blue {
            background-color: #38bdf8;
            color: #ffffff;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 9px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="pdf-wrapper">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td style="width: 130px;">
                    @php
                        $logoSrc = function_exists('local_image_to_base64')
                            ? local_image_to_base64($settings?->logo)
                            : null;
                    @endphp
                    @if (!empty($logoSrc))
                        <img src="{{ $logoSrc }}" alt="Logo" style="max-height: 55px; width: auto;">
                    @endif
                </td>
                <td class="text-end">
                    <div class="company-title">{{ $settings?->name ?? 'Inventory & Billing' }}</div>
                    <div class="company-details">
                        {{ $settings?->address ?? '' }}<br>
                        Phone: {{ $settings?->phone ?? '' }} | Email: {{ $settings?->email ?? '' }}
                    </div>
                </td>
            </tr>
        </table>

        <div class="divider"></div>

        <!-- Title -->
        <div class="report-title">
            Sales Pool Report - {{ ($type ?? 'hot_items') === 'hot_customers' ? 'Hot Customers' : 'Hot Selling Items' }}
        </div>

        <!-- Filter Banner -->
        <div class="filter-banner">
            <table>
                <tr>
                    <td><strong>From Date:</strong> {{ \Carbon\Carbon::parse($fromDate)->format('d-m-Y') }}</td>
                    <td><strong>To Date:</strong> {{ \Carbon\Carbon::parse($toDate)->format('d-m-Y') }}</td>
                    <td><strong>Customer:</strong> {{ $selectedCustomerName ?? 'All Customers' }}</td>
                    <td class="text-end"><strong>Generated:</strong> {{ date('d-m-Y H:i') }}</td>
                </tr>
            </table>
        </div>

        @if (($type ?? 'hot_items') === 'hot_customers')
            <!-- HOT CUSTOMERS TABLE -->
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 7%;" class="text-center">RANK</th>
                        <th style="width: 25%;">CUSTOMER NAME</th>
                        <th style="width: 13%;" class="text-center">TOTAL BILLS</th>
                        <th style="width: 15%;" class="text-center">QTY PURCHASED</th>
                        <th style="width: 20%;" class="text-end">TOTAL SPENT</th>
                        <th style="width: 20%;">TOP PURCHASED ITEM</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hotCustomers as $index => $cust)
                        <tr>
                            <td class="rank-cell">#{{ $index + 1 }}</td>
                            <td style="font-weight: bold; color: #1b2850;">{{ $cust->customer_name }}</td>
                            <td class="text-center"><span class="badge-blue">{{ $cust->total_bills }}</span></td>
                            <td class="text-center" style="font-weight: bold;">
                                {{ number_format($cust->total_qty ?? 0, ($cust->total_qty ?? 0) == (int)($cust->total_qty ?? 0) ? 0 : 2) }}
                            </td>
                            <td class="text-end" style="font-weight: bold; color: #10b981;">
                                {{ $currencySymbol ?? '₹' }} {{ number_format($cust->total_spent, 2) }}
                            </td>
                            <td style="color: #334155;">{{ $cust->top_purchased_item }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center" style="padding: 20px;">No customer data found for the selected filter criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <!-- HOT SELLING ITEMS TABLE -->
            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width: 7%;" class="text-center">RANK</th>
                        <th style="width: 28%;">PRODUCT NAME</th>
                        <th style="width: 18%;">CATEGORY</th>
                        <th style="width: 13%;">SKU</th>
                        <th style="width: 12%;" class="text-center">QTY SOLD</th>
                        <th style="width: 14%;" class="text-end">AMOUNT</th>
                        <th style="width: 8%;" class="text-center">BILLS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hotItems as $index => $item)
                        <tr>
                            <td class="rank-cell">#{{ $index + 1 }}</td>
                            <td style="font-weight: bold; color: #1b2850;">{{ $item->product_name ?? 'N/A' }}</td>
                            <td style="color: #64748b;">{{ $item->category_name ?? 'Default Category' }}</td>
                            <td style="color: #64748b;">{{ $item->product_sku ?? 'N/A' }}</td>
                            <td class="text-center" style="font-weight: bold;">
                                {{ number_format($item->total_qty, $item->total_qty == (int)$item->total_qty ? 0 : 2) }}
                            </td>
                            <td class="text-end" style="font-weight: bold; color: #1b2850;">
                                {{ $currencySymbol ?? '₹' }} {{ number_format($item->total_amount, 2) }}
                            </td>
                            <td class="text-center"><span class="badge">{{ $item->bills_count }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 20px;">No sales data found for the selected filter criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</body>
</html>
