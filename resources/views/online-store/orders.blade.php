@extends('layout.app')
@section('title', 'Manage Orders')

@section('content')
<style>
    .os-admin-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
    .os-admin-filters a {
        display: inline-flex; align-items: center; height: 34px; padding: 0 12px; border-radius: 999px;
        border: 1px solid #e5e7eb; color: #374151; text-decoration: none; font-size: 13px; font-weight: 600; background: #fff;
    }
    .os-admin-filters a.active { background: #ff9f43; border-color: #ff9f43; color: #fff; }
    .os-m-card { display: none; }
    @media (max-width: 767.98px) {
        .os-table-wrap { display: none; }
        .os-m-card { display: block; background: #fff; border-radius: 12px; padding: 12px; margin-bottom: 10px; box-shadow: 0 1px 3px rgba(16,24,40,.08); }
        .os-m-top { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
        .os-m-actions { display: flex; gap: 8px; margin-top: 10px; }
        .os-m-actions .btn { flex: 1; }
    }
</style>
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>Manage Orders</h4>
        <h6>Orders placed from your Online Store</h6>
    </div>
    @if (!empty($storeEnabled) && !empty($storeUrl))
        <div class="page-btn">
            <a class="btn btn-outline-secondary" href="{{ $storeUrl }}" target="_blank" rel="noopener">Open store</a>
            <a class="btn btn-success" href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener">Share on WhatsApp</a>
        </div>
    @endif
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card">
    <div class="card-body">
        <form method="get" class="mb-3" style="max-width:320px;">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Search order, name or phone">
        </form>
        <div class="os-admin-filters">
            <a class="{{ $status === 'new' ? 'active' : '' }}" href="{{ route('online-store.list', ['status' => 'new']) }}">New</a>
            <a class="{{ $status === 'converted' ? 'active' : '' }}" href="{{ route('online-store.list', ['status' => 'converted']) }}">Converted</a>
            <a class="{{ $status === 'cancelled' ? 'active' : '' }}" href="{{ route('online-store.list', ['status' => 'cancelled']) }}">Cancelled</a>
            <a class="{{ $status === 'all' ? 'active' : '' }}" href="{{ route('online-store.list', ['status' => 'all']) }}">All</a>
        </div>

        <div class="table-responsive os-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order->order_number }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td>{{ $order->customer_phone }}</td>
                            <td>{{ $order->items_count }}</td>
                            <td>₹{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td>{{ ucfirst($order->status) }}</td>
                            <td>{{ optional($order->created_at)->format('d M Y h:i A') }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('online-store.view', $order->id) }}">View</a>
                                @if ($order->status === 'new' && app('hasPermission')(2, 'add'))
                                    <a class="btn btn-sm btn-submit" href="{{ route('online-store.convert', $order->id) }}">Convert to bill</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center">No online orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @foreach ($orders as $order)
            <div class="os-m-card">
                <div class="os-m-top">
                    <strong>{{ $order->order_number }}</strong>
                    <span>{{ ucfirst($order->status) }}</span>
                </div>
                <div>{{ $order->customer_name }} · {{ $order->customer_phone }}</div>
                <div class="text-muted">{{ $order->items_count }} items · ₹{{ number_format((float) $order->total_amount, 2) }}</div>
                <div class="os-m-actions">
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('online-store.view', $order->id) }}">View</a>
                    @if ($order->status === 'new' && app('hasPermission')(2, 'add'))
                        <a class="btn btn-sm btn-submit" href="{{ route('online-store.convert', $order->id) }}">Convert to bill</a>
                    @endif
                </div>
            </div>
        @endforeach

        {{ $orders->links() }}
    </div>
</div>
</div>
@endsection
