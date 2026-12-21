@extends('layout.app')
@section('title', $order->order_number)

@section('content')
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>{{ $order->order_number }}</h4>
        <h6>Online store order</h6>
    </div>
    <div class="page-btn">
        <a href="{{ route('online-store.list') }}" class="btn btn-secondary">Back</a>
        @if ($order->status === 'new' && app('hasPermission')(2, 'add'))
            <a href="{{ route('online-store.convert', $order->id) }}" class="btn btn-submit">Convert to bill</a>
        @endif
        @if ($order->status === 'new')
            <form method="post" action="{{ route('online-store.cancel', $order->id) }}" class="d-inline" onsubmit="return confirm('Cancel this online order?');">
                @csrf
                <button type="submit" class="btn btn-danger">Cancel</button>
            </form>
        @endif
        @if ($order->converted_order_id)
            <a href="{{ route('sales.details', $order->converted_order_id) }}" class="btn btn-outline-primary">Open bill</a>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-4"><strong>Customer</strong><div>{{ $order->customer_name }}</div></div>
            <div class="col-md-4"><strong>Phone</strong><div>{{ $order->customer_phone }}</div></div>
            <div class="col-md-4"><strong>Status</strong><div>{{ ucfirst($order->status) }}</div></div>
            <div class="col-md-12 mt-2"><strong>Address</strong><div>{{ $order->customer_address }}</div></div>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>SKU</th>
                        <th>Qty</th>
                        <th>Rate</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ $item->sku }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }}</td>
                            <td>₹{{ number_format((float) $item->price, 2) }}</td>
                            <td>₹{{ number_format((float) $item->total_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Total</th>
                        <th>₹{{ number_format((float) $order->total_amount, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="text-muted mb-0">Payment: Cash on Delivery</p>
    </div>
</div>
</div>
@endsection
