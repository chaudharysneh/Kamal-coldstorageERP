@extends('layout.app')

@section('title', 'Payment-In')

@section('content')
    <style>
        .pi-page .card {
            border: 1px solid #edf1f5;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        }
        .pi-page label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
        }
        .pi-balance-box {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }
        .pi-balance-box .item {
            flex: 1 1 140px;
            background: #f8fafc;
            border: 1px solid #edf1f5;
            border-radius: 10px;
            padding: 10px 12px;
        }
        .pi-balance-box .item small {
            display: block;
            font-size: 11px;
            color: #6b7280;
            font-weight: 600;
        }
        .pi-balance-box .item b {
            font-size: 16px;
            color: #1b2850;
        }
        .pi-settle {
            border: 1px dashed #ff9f43;
            border-radius: 10px;
            background: #fff8f0;
            padding: 12px 14px;
            margin-bottom: 16px;
        }
        .pi-settle .choices {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            font-size: 13px;
            font-weight: 600;
            color: #1b2850;
        }
        .pi-settle .choices label {
            display: flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            cursor: pointer;
            color: #1b2850;
            font-size: 13px;
        }
        .pi-page .form-group { margin-bottom: 0; }
        .pi-page .form-control {
            height: 40px !important;
            border-radius: 8px;
            border-color: #e5e7eb;
        }
        .pi-customer-typeahead {
            position: relative;
            width: 100%;
        }
        .pi-customer-clear {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #9ca3af;
            font-size: 16px;
            line-height: 1;
            padding: 0;
            display: none;
            cursor: pointer;
        }
        .pi-customer-typeahead.has-value .pi-customer-clear {
            display: inline-flex;
        }
        .pi-customer-typeahead.has-value #pi_customer_search {
            padding-right: 32px;
        }
        .pi-customer-suggest {
            position: fixed;
            z-index: 10850;
            display: none;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
            max-height: 260px;
            overflow-y: auto;
            padding: 4px 0;
        }
        .pi-customer-suggest-item {
            display: flex;
            flex-direction: column;
            gap: 1px;
            padding: 8px 12px;
            cursor: pointer;
            line-height: 1.25;
        }
        .pi-customer-suggest-item:hover,
        .pi-customer-suggest-item.is-active {
            background: #fff7ed;
        }
        .pi-customer-suggest-name {
            font-size: 13px;
            font-weight: 700;
            color: #1b2850;
        }
        .pi-customer-suggest-phone {
            font-size: 12px;
            color: #6b7280;
        }
        .pi-customer-suggest-empty {
            padding: 10px 12px;
            font-size: 12px;
            color: #6b7280;
        }
        .pi-bills-wrap {
            display: none;
            border: 1px solid #edf1f5;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 16px;
        }
        .pi-bills-wrap.is-visible { display: block; }
        .pi-bills-wrap table { margin: 0; width: 100%; }
        .pi-bills-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            background: #f8fafc;
            font-size: 13px;
            font-weight: 700;
            color: #1b2850;
            border-bottom: 1px solid #edf1f5;
        }
        .pi-select-all {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            font-size: 12px;
            font-weight: 600;
            color: #475467;
            cursor: pointer;
        }
        .pi-check-col {
            width: 36px;
        }
        .pi-bills-wrap tbody td input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
        }
        .pi-bills-wrap tbody tr:has(.pi-bill-check) {
            cursor: pointer;
        }
        .pi-bills-wrap tbody tr:has(.pi-bill-check:checked) {
            background: #fff8f0;
        }
        .pi-bill-link {
            color: #ff9f43;
            font-weight: 700;
            text-decoration: none;
        }
        .pi-bill-link:hover {
            color: #e8892d;
            text-decoration: underline;
        }
        .pi-bills-wrap thead th {
            background: #f8fafc;
            font-size: 11px;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 700;
        }
        .pi-hint { font-size: 12px; color: #6b7280; margin-top: 6px; }
        .pi-receipt-list,
        .pi-save-bar { display: none; }
        @media (max-width: 767.98px) {
            .pi-bills-wrap { overflow-x: auto; }
        }

        @media (max-width: 1024.98px) {
            body:has(.pi-page) {
                padding-bottom: 88px !important;
            }
            body:has(.pi-page) .floating-calculator-wrapper {
                bottom: 88px !important;
                right: 8px !important;
            }
            .pi-page {
                padding: 8px 10px 12px !important;
            }
            .pi-page .page-header {
                margin: 0 0 10px !important;
                padding: 0 !important;
            }
            .pi-page .page-title h4 {
                font-size: 18px;
                font-weight: 700;
                margin: 0;
            }
            .pi-page .card {
                border-radius: 14px;
                margin-bottom: 12px;
                box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
            }
            .pi-page .card-body {
                padding: 12px !important;
            }
            .pi-recent-card h5 {
                font-size: 15px;
                font-weight: 700;
                margin-bottom: 10px !important;
            }
            .pi-page .row.g-3 {
                --bs-gutter-x: 10px;
                --bs-gutter-y: 10px;
            }
            .pi-page label {
                font-size: 11px;
                margin-bottom: 4px;
            }
            .pi-page .form-control,
            .pi-page .select2-container .select2-selection--single {
                height: 42px !important;
                font-size: 14px;
                border-radius: 10px;
            }
            .pi-page .select2-container--default .select2-selection--single .select2-selection__rendered {
                line-height: 40px !important;
                font-size: 14px;
            }
            .pi-page .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 40px !important;
            }
            .pi-balance-box {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 8px;
                margin: 12px 0 10px;
            }
            .pi-balance-box .item {
                flex: none;
                min-width: 0;
                padding: 8px 10px;
                border-radius: 10px;
            }
            .pi-balance-box .item small {
                font-size: 10px;
                text-transform: uppercase;
                letter-spacing: .02em;
            }
            .pi-balance-box .item b {
                font-size: 14px;
            }
            .pi-settle {
                padding: 10px;
                margin-bottom: 12px;
            }
            .pi-settle .choices {
                flex-direction: column;
                gap: 8px;
            }
            .pi-settle .choices label {
                width: 100%;
                background: #fff;
                border: 1px solid #f3d5b3;
                border-radius: 8px;
                padding: 8px 10px;
            }
            .pi-bills-wrap {
                margin-bottom: 12px;
            }
            .pi-bills-wrap thead {
                display: none;
            }
            .pi-bills-wrap table,
            .pi-bills-wrap tbody,
            .pi-bills-wrap tr,
            .pi-bills-wrap td {
                display: block;
                width: 100%;
            }
            .pi-bills-wrap tbody tr {
                padding: 10px 12px;
                border-bottom: 1px solid #edf1f5;
            }
            .pi-bills-wrap tbody tr:last-child {
                border-bottom: 0;
            }
            .pi-bills-wrap tbody td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
                padding: 2px 0;
                border: 0;
                font-size: 13px;
                font-weight: 600;
                color: #1b2850;
            }
            .pi-bills-wrap tbody td::before {
                content: attr(data-label);
                font-size: 11px;
                font-weight: 600;
                color: #8b93a7;
            }
            .pi-bills-wrap tbody td[colspan]::before {
                display: none;
            }
            .pi-page .pi-save-inline {
                display: none !important;
            }
            .pi-save-bar {
                display: block;
                position: fixed;
                left: 12px;
                right: 12px;
                bottom: 12px;
                z-index: 1040;
            }
            .pi-save-bar .btn-submit {
                width: 100%;
                height: 46px;
                border-radius: 10px;
                font-weight: 700;
            }
            .pi-recent-card .table-responsive {
                display: none !important;
            }
            .pi-receipt-list {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            .pi-receipt-card {
                border: 1px solid #edf1f5;
                border-radius: 12px;
                padding: 10px 12px;
                background: #fff;
            }
            .pi-receipt-top {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 8px;
            }
            .pi-receipt-name {
                font-size: 14px;
                font-weight: 700;
                color: #1b2850;
                min-width: 0;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .pi-receipt-date {
                font-size: 11px;
                color: #8b93a7;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .pi-receipt-meta {
                display: flex;
                align-items: center;
                gap: 8px;
                margin: 6px 0 8px;
            }
            .pi-receipt-mode {
                display: inline-block;
                font-size: 11px;
                font-weight: 700;
                padding: 2px 8px;
                border-radius: 999px;
                background: #e7f8ef;
                color: #12a150;
                text-transform: uppercase;
            }
            .pi-receipt-mode.is-online {
                background: #e6f0ff;
                color: #2f6fd8;
            }
            .pi-receipt-no {
                font-size: 11px;
                color: #8b93a7;
            }
            .pi-receipt-amounts {
                display: grid;
                grid-template-columns: 1fr 1fr 1fr;
                gap: 8px;
            }
            .pi-receipt-amounts small {
                display: block;
                font-size: 10px;
                color: #8b93a7;
                font-weight: 600;
            }
            .pi-receipt-amounts b {
                display: block;
                font-size: 13px;
                color: #1b2850;
            }
            .pi-empty {
                text-align: center;
                color: #8b93a7;
                font-size: 13px;
                padding: 16px 8px;
            }
        }

        @media (max-width: 991.98px) {
            body:has(.pi-page) {
                padding-bottom: calc(132px + env(safe-area-inset-bottom, 0px)) !important;
            }
            body:has(.pi-page) .floating-calculator-wrapper {
                bottom: calc(132px + env(safe-area-inset-bottom, 0px)) !important;
            }
            .pi-save-bar {
                bottom: calc(68px + env(safe-area-inset-bottom, 0px));
            }
        }

        @media (min-width: 768px) and (max-width: 1024.98px) {
            .pi-page {
                padding: 10px 14px 16px !important;
            }
            .pi-balance-box {
                grid-template-columns: repeat(3, 1fr);
            }
            .pi-receipt-list {
                display: grid;
                grid-template-columns: 1fr 1fr;
            }
            .pi-settle .choices {
                flex-direction: row;
            }
            .pi-settle .choices label {
                flex: 1 1 0;
            }
        }
    </style>

    <div class="content pi-page">
        <div class="page-header">
            <div class="page-title">
                <h4>Payment-In</h4>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <form method="POST" action="{{ route('paymentin.store') }}" id="paymentInForm">
                    @csrf
                    <div class="row g-3">
                        <div class="col-lg-4 col-md-6 col-12">
                            <div class="form-group">
                                <label>Customer</label>
                                <div class="pi-customer-typeahead{{ !empty($oldCustomerId) ? ' has-value' : '' }}" id="piCustomerWrap">
                                    <input type="text" id="pi_customer_search" class="form-control"
                                        value="{{ $oldCustomerLabel ?? '' }}"
                                        placeholder="Type customer name or phone"
                                        autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">
                                    <input type="hidden" name="customer_id" id="pi_customer_id" value="{{ $oldCustomerId ?? '' }}" required>
                                    <button type="button" class="pi-customer-clear" id="piCustomerClear" title="Clear" aria-label="Clear customer">&times;</button>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-2 col-md-6 col-6">
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" name="payment_date" class="form-control" value="{{ now('Asia/Kolkata')->toDateString() }}">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-6">
                            <div class="form-group">
                                <label>Received Amount</label>
                                <input type="number" name="amount" id="pi_amount" class="form-control" min="0.01" step="0.01" required placeholder="0.00">
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-12">
                            <div class="form-group">
                                <label>Payment Mode</label>
                                <select name="payment_method" id="pi_method" class="form-control" required>
                                    <option value="cash">Cash</option>
                                    <option value="online">Online</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6" id="piBankWrap" style="display:none;">
                            <div class="form-group">
                                <label>Bank</label>
                                <select name="bank_id" id="pi_bank_id" class="form-control">
                                    <option value="">Select Bank</option>
                                    @foreach ($banks as $bank)
                                        <option value="{{ $bank->id }}">{{ $bank->bank_name }}{{ $bank->account_number ? ' ('.$bank->account_number.')' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-8 col-md-6">
                            <div class="form-group">
                                <label>Remarks</label>
                                <input type="text" name="remarks" class="form-control" maxlength="500" placeholder="Optional">
                            </div>
                        </div>
                    </div>

                    <div class="pi-balance-box mt-3">
                        <div class="item">
                            <small>Current balance</small>
                            <b id="piCurrentBalance">{{ $currencySymbol }}0.00</b>
                        </div>
                        <div class="item">
                            <small>Old pending bills</small>
                            <b id="piPendingTotal">{{ $currencySymbol }}0.00</b>
                        </div>
                        <div class="item">
                            <small>Will settle bills</small>
                            <b id="piSettleAmt">{{ $currencySymbol }}0.00</b>
                        </div>
                        <div class="item">
                            <small>Will add to balance</small>
                            <b id="piDepositAmt">{{ $currencySymbol }}0.00</b>
                        </div>
                        <div class="item">
                            <small>After this</small>
                            <b id="piAfterBalance">{{ $currencySymbol }}0.00</b>
                        </div>
                    </div>

                    <div class="pi-bills-wrap" id="piBillsWrap">
                        <div class="pi-bills-head">
                            <span>Pending bills</span>
                            <label class="pi-select-all">
                                <input type="checkbox" id="piSelectAllBills">
                                Select all
                            </label>
                        </div>
                        <div class="pi-hint px-3 pt-2" id="piSettleHint">Tick bills to settle them. If none are ticked, the amount is added to customer balance.</div>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th class="pi-check-col"></th>
                                        <th>Bill No</th>
                                        <th>Date</th>
                                        <th>Bill Total</th>
                                        <th>Pending</th>
                                    </tr>
                                </thead>
                                <tbody id="piBillsBody">
                                    <tr><td colspan="5" class="text-center text-muted">Select a customer</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-submit pi-save-inline">Save Payment-In</button>
                </form>
            </div>
        </div>

        <div class="card pi-recent-card">
            <div class="card-body">
                <h5 class="mb-3">Recent Payment-In</h5>
                <div class="pi-receipt-list">
                    @forelse ($receipts as $row)
                        <div class="pi-receipt-card">
                            <div class="pi-receipt-top">
                                <span class="pi-receipt-name">{{ optional($row->customer)->name ?: 'Customer' }}</span>
                                <span class="pi-receipt-date">{{ optional($row->payment_date)->format('d M, y') }}</span>
                            </div>
                            <div class="pi-receipt-meta">
                                <span class="pi-receipt-mode{{ strtolower((string) $row->payment_method) === 'online' ? ' is-online' : '' }}">{{ strtoupper($row->payment_method) }}</span>
                                <span class="pi-receipt-no">{{ $row->receipt_number }}</span>
                            </div>
                            <div class="pi-receipt-amounts">
                                <div>
                                    <small>Amount</small>
                                    <b>{{ $currencyPosition === 'left' ? $currencySymbol : '' }}{{ number_format((float) $row->amount, 2) }}{{ $currencyPosition === 'right' ? $currencySymbol : '' }}</b>
                                </div>
                                <div>
                                    <small>Settled</small>
                                    <b>{{ $currencyPosition === 'left' ? $currencySymbol : '' }}{{ number_format((float) $row->settled_amount, 2) }}{{ $currencyPosition === 'right' ? $currencySymbol : '' }}</b>
                                </div>
                                <div>
                                    <small>To balance</small>
                                    <b>{{ $currencyPosition === 'left' ? $currencySymbol : '' }}{{ number_format((float) $row->deposit_amount, 2) }}{{ $currencyPosition === 'right' ? $currencySymbol : '' }}</b>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="pi-empty">No Payment-In yet</div>
                    @endforelse
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Receipt</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Mode</th>
                                <th>Amount</th>
                                <th>Settled</th>
                                <th>Added to balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($receipts as $row)
                                <tr>
                                    <td>{{ $row->receipt_number }}</td>
                                    <td>{{ optional($row->payment_date)->format('d-M-Y') }}</td>
                                    <td>{{ optional($row->customer)->name }}</td>
                                    <td>{{ strtoupper($row->payment_method) }}</td>
                                    <td>{{ $currencyPosition === 'left' ? $currencySymbol : '' }}{{ number_format((float)$row->amount, 2) }}{{ $currencyPosition === 'right' ? $currencySymbol : '' }}</td>
                                    <td>{{ $currencyPosition === 'left' ? $currencySymbol : '' }}{{ number_format((float)$row->settled_amount, 2) }}{{ $currencyPosition === 'right' ? $currencySymbol : '' }}</td>
                                    <td>{{ $currencyPosition === 'left' ? $currencySymbol : '' }}{{ number_format((float)$row->deposit_amount, 2) }}{{ $currencyPosition === 'right' ? $currencySymbol : '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No Payment-In yet</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="pi-save-bar">
            <button type="submit" form="paymentInForm" class="btn btn-submit">Save Payment-In</button>
        </div>
    </div>
@endsection

@push('js')
<script>
$(document).ready(function () {
    const currencySymbol = @json($currencySymbol);
    const currencyPosition = @json($currencyPosition);
    let currentBalance = 0;
    let pendingTotal = 0;
    let pendingOrders = [];

    function money(n) {
        const v = Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        return currencyPosition === 'left' ? (currencySymbol + v) : (v + currencySymbol);
    }

    function escHtml(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    }

    function selectedPendingTotal() {
        let sum = 0;
        pendingOrders.forEach(function (row) {
            if ($('.pi-bill-check[value="' + row.id + '"]').is(':checked')) {
                sum += parseFloat(row.remaining_amount) || 0;
            }
        });
        return sum;
    }

    function refreshSummary() {
        const amount = Math.max(0, parseFloat($('#pi_amount').val()) || 0);
        const selectedTotal = selectedPendingTotal();
        const settleAmt = Math.min(amount, selectedTotal);
        const depositAmt = Math.max(0, amount - settleAmt);
        const checkedCount = $('.pi-bill-check:checked').length;
        $('#piCurrentBalance').text(money(currentBalance));
        $('#piPendingTotal').text(money(pendingTotal));
        $('#piSettleAmt').text(money(settleAmt));
        $('#piDepositAmt').text(money(depositAmt));
        $('#piAfterBalance').text(money(currentBalance + depositAmt));
        $('#piSettleHint').text(checkedCount
            ? 'Selected bills will be settled first. Extra amount is added to customer balance.'
            : 'Tick bills to settle them. If none are ticked, the amount is added to customer balance.');
        $('#piBillsWrap').toggleClass('is-visible', pendingOrders.length > 0);
        const $all = $('#piSelectAllBills');
        if ($all.length) {
            const totalChecks = $('.pi-bill-check').length;
            $all.prop('checked', totalChecks > 0 && checkedCount === totalChecks);
        }
    }

    function renderBills() {
        const $body = $('#piBillsBody').empty();
        $('#piSelectAllBills').prop('checked', false);
        if (!pendingOrders.length) {
            $body.append('<tr><td colspan="5" class="text-center text-muted">No pending bills</td></tr>');
            return;
        }
        pendingOrders.forEach(function (row) {
            const billNo = escHtml(row.order_number || '-');
            const billHtml = row.id
                ? '<a class="pi-bill-link" href="/sales-details/' + encodeURIComponent(row.id) + '" target="_blank" rel="noopener">' + billNo + '</a>'
                : billNo;
            $body.append(
                '<tr>' +
                    '<td data-label="Select" class="pi-check-col"><input type="checkbox" class="pi-bill-check" name="settle_order_ids[]" value="' + row.id + '"></td>' +
                    '<td data-label="Bill No">' + billHtml + '</td>' +
                    '<td data-label="Date">' + escHtml(row.order_date || '-') + '</td>' +
                    '<td data-label="Bill Total">' + money(row.total_amount) + '</td>' +
                    '<td data-label="Pending">' + money(row.remaining_amount) + '</td>' +
                '</tr>'
            );
        });
    }

    function loadCustomer(id) {
        currentBalance = 0;
        pendingTotal = 0;
        pendingOrders = [];
        if (!id) {
            renderBills();
            refreshSummary();
            return;
        }
        $.get(@json(url('/payment-in/customer')) + '/' + encodeURIComponent(id), function (res) {
            if (!res || !res.status) return;
            currentBalance = parseFloat(res.balance) || 0;
            pendingTotal = parseFloat(res.pending_total) || 0;
            pendingOrders = res.orders || [];
            renderBills();
            refreshSummary();
        });
    }

    function setCustomerWrapState() {
        $('#piCustomerWrap').toggleClass('has-value', !!$('#pi_customer_id').val());
    }

    function clearCustomer() {
        $('#pi_customer_id').val('');
        $('#pi_customer_search').val('');
        setCustomerWrapState();
        hideSuggest();
        loadCustomer('');
    }

    function bindCustomer(id, name, phone) {
        const label = String(name || '').trim() + (phone ? ' - ' + phone : '');
        $('#pi_customer_id').val(id || '');
        $('#pi_customer_search').val(label);
        setCustomerWrapState();
        hideSuggest();
        loadCustomer(id);
    }

    var lookupTimer = null;
    var searchXhr = null;
    var activeIndex = -1;
    var lastResults = [];
    var $input = $('#pi_customer_search');
    var $suggest = $('#piCustomerSuggest');
    if (!$suggest.length) {
        $suggest = $('<div id="piCustomerSuggest" class="pi-customer-suggest" role="listbox"></div>').appendTo('body');
    }

    function hideSuggest() {
        $suggest.hide().empty();
        activeIndex = -1;
    }

    function positionSuggest() {
        var input = $input.get(0);
        if (!input) return;
        var rect = input.getBoundingClientRect();
        $suggest.css({
            top: (rect.bottom + 2) + 'px',
            left: rect.left + 'px',
            width: Math.max(rect.width, 260) + 'px'
        });
    }

    function renderSuggest(rows, term) {
        lastResults = rows || [];
        var html = '';
        lastResults.forEach(function (row, index) {
            html += '<div class="pi-customer-suggest-item" data-index="' + index + '" role="option">'
                + '<span class="pi-customer-suggest-name">' + escHtml(row.name || 'Customer') + '</span>'
                + (row.phone ? '<span class="pi-customer-suggest-phone">' + escHtml(row.phone) + '</span>' : '')
                + '</div>';
        });
        if (!html) {
            html = '<div class="pi-customer-suggest-empty">No customer found for "' + escHtml(term) + '"</div>';
            $suggest.html(html).show();
            positionSuggest();
            activeIndex = -1;
            return;
        }
        $suggest.html(html).show();
        positionSuggest();
        activeIndex = 0;
        $suggest.children('.pi-customer-suggest-item').eq(0).addClass('is-active');
    }

    function searchCustomers(term) {
        if (searchXhr && searchXhr.readyState !== 4) {
            searchXhr.abort();
        }
        var payload = { search: term, limit: 20 };
        var sid = localStorage.getItem('selectedSubAdminId');
        if (sid && sid !== 'null' && sid !== 'undefined') {
            payload.selectedSubAdminId = sid;
        }
        searchXhr = $.ajax({
            url: '/api/pos-customers',
            method: 'GET',
            dataType: 'json',
            data: payload,
            headers: {
                'Authorization': 'Bearer ' + (localStorage.getItem('authToken') || ''),
                'Accept': 'application/json'
            },
            success: function (res) {
                renderSuggest((res && res.data) ? res.data : [], term);
            },
            error: function () {
                hideSuggest();
            }
        });
    }

    $input.on('input', function () {
        var term = String($(this).val() || '').trim();
        $('#pi_customer_id').val('');
        setCustomerWrapState();
        currentBalance = 0;
        pendingTotal = 0;
        pendingOrders = [];
        renderBills();
        refreshSummary();
        clearTimeout(lookupTimer);
        if (term.length < 1) {
            hideSuggest();
            return;
        }
        lookupTimer = setTimeout(function () {
            searchCustomers(term);
        }, 220);
    });

    $input.on('keydown', function (e) {
        var $items = $suggest.children('.pi-customer-suggest-item');
        if (!$suggest.is(':visible') || !$items.length) {
            if (e.key === 'Escape') hideSuggest();
            return;
        }
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = Math.min($items.length - 1, activeIndex + 1);
            $items.removeClass('is-active').eq(activeIndex).addClass('is-active');
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = Math.max(0, activeIndex - 1);
            $items.removeClass('is-active').eq(activeIndex).addClass('is-active');
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (activeIndex >= 0 && lastResults[activeIndex]) {
                var row = lastResults[activeIndex];
                bindCustomer(row.id, row.name, row.phone || '');
            }
        } else if (e.key === 'Escape') {
            hideSuggest();
        }
    });

    $suggest.on('mousedown', '.pi-customer-suggest-item', function (e) {
        e.preventDefault();
    });
    $suggest.on('click', '.pi-customer-suggest-item', function () {
        var idx = Number($(this).data('index'));
        if (lastResults[idx]) {
            bindCustomer(lastResults[idx].id, lastResults[idx].name, lastResults[idx].phone || '');
        }
    });

    $input.on('blur', function () {
        setTimeout(hideSuggest, 150);
    });
    $(window).on('resize scroll', function () {
        if ($suggest.is(':visible')) positionSuggest();
    });

    $('#piCustomerClear').on('click', function () {
        clearCustomer();
        $input.trigger('focus');
    });

    $('#paymentInForm').on('submit', function (e) {
        if (!$('#pi_customer_id').val()) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Select customer',
                text: 'Type and pick a customer from the list.',
                confirmButtonColor: '#ff9f43'
            });
            $input.trigger('focus');
        }
    });

    $('#pi_amount').on('input change', refreshSummary);
    $(document).on('change', '.pi-bill-check', refreshSummary);
    $(document).on('click', '#piBillsBody tr', function (e) {
        if ($(e.target).is('input, a, label, button')) {
            return;
        }
        const $cb = $(this).find('.pi-bill-check');
        if (!$cb.length) {
            return;
        }
        $cb.prop('checked', !$cb.prop('checked')).trigger('change');
    });
    $('#piSelectAllBills').on('change', function () {
        $('.pi-bill-check').prop('checked', $(this).is(':checked'));
        refreshSummary();
    });
    $('#pi_method').on('change', function () {
        $('#piBankWrap').toggle($(this).val() === 'online');
    });

    if ($('#pi_customer_id').val()) {
        loadCustomer($('#pi_customer_id').val());
    }
    refreshSummary();
});
</script>
@endpush
