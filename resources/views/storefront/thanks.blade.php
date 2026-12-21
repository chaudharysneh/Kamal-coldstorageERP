@extends('storefront.layout')
@section('title', 'Order placed')

@section('content')
<div class="os-wrap" style="max-width:560px;text-align:center;padding-top:60px;">
    <div style="font-size:42px;margin-bottom:12px;">✅</div>
    <h1 style="margin:0 0 8px;">Order placed</h1>
    <p class="os-muted">Thank you{{ $order ? ', ' . $order->customer_name : '' }}. We will confirm your Cash on Delivery order shortly.</p>
    @if ($order)
        <p style="font-weight:700;margin:18px 0;">Order {{ $order->order_number }}</p>
        <p>To Pay: {{ $currency }}{{ number_format((float) $order->total_amount, 2) }}</p>
    @endif
    <a class="os-back" href="{{ route('storefront.index', $slug) }}">Back to store</a>
</div>
@endsection
