@extends('layout.app')

@section('title', 'Store Reports')

@section('content')
<style>
    .os-report-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 18px;
    }
    @media (min-width: 992px) {
        .os-report-stats { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    }
    .os-report-stat {
        background: #fff;
        border: 1px solid #eef0f4;
        border-radius: 12px;
        padding: 14px 16px;
    }
    .os-report-stat .label { font-size: 12px; color: #667085; font-weight: 600; }
    .os-report-stat .value { font-size: 20px; font-weight: 700; color: #092C4C; margin-top: 4px; }
</style>
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>Store Reports</h4>
        <h6>Online Store order summary and top selling items</h6>
    </div>
    @if (!empty($storeEnabled) && !empty($storeUrl))
        <div class="page-btn">
            <a class="btn btn-outline-secondary" href="{{ $storeUrl }}" target="_blank" rel="noopener">Open store</a>
        </div>
    @endif
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-sm-4 col-md-3">
                <label class="form-label mb-1" style="font-size:12px;font-weight:600;">From</label>
                <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-4 col-md-3">
                <label class="form-label mb-1" style="font-size:12px;font-weight:600;">To</label>
                <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
            </div>
            <div class="col-sm-4 col-md-3">
                <button type="submit" class="btn btn-sm btn-submit">Apply</button>
            </div>
        </form>
    </div>
</div>

<div class="os-report-stats">
    <div class="os-report-stat">
        <div class="label">Orders</div>
        <div class="value">{{ $summary['orders'] }}</div>
    </div>
    <div class="os-report-stat">
        <div class="label">New</div>
        <div class="value">{{ $summary['new'] }}</div>
    </div>
    <div class="os-report-stat">
        <div class="label">Converted</div>
        <div class="value">{{ $summary['converted'] }}</div>
    </div>
    <div class="os-report-stat">
        <div class="label">Cancelled</div>
        <div class="value">{{ $summary['cancelled'] }}</div>
    </div>
    <div class="os-report-stat">
        <div class="label">Amount</div>
        <div class="value">₹{{ number_format($summary['amount'], 2) }}</div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="mb-3" style="font-weight:700;">Daily orders</h5>
                <div class="table-responsive">
                    <table class="table table-sm mb-0" style="font-size:13px;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Orders</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daily as $row)
                                <tr>
                                    <td>{{ $row->day }}</td>
                                    <td>{{ $row->orders }}</td>
                                    <td>₹{{ number_format((float) $row->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted text-center py-3">No data in this range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="mb-3" style="font-weight:700;">Top items</h5>
                <div class="table-responsive">
                    <table class="table table-sm mb-0" style="font-size:13px;">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($topItems as $item)
                                <tr>
                                    <td>
                                        {{ $item->product_name }}
                                        @if ($item->sku)
                                            <br><small class="text-muted">{{ $item->sku }}</small>
                                        @endif
                                    </td>
                                    <td>{{ rtrim(rtrim(number_format((float) $item->qty, 3, '.', ''), '0'), '.') }}</td>
                                    <td>₹{{ number_format((float) $item->amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted text-center py-3">No items sold in this range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection
