<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesOrderColumns
{
    public const LABELS = [
        'order_number' => 'Order Number',
        'date' => 'Date',
        'time' => 'Time',
        'customer' => 'Customer Name',
        'total' => 'Total Amount',
        'remaining' => 'Remaining Amount',
        'status' => 'Status',
        'payment_status' => 'Payment Status',
        'payment_method' => 'Payment Method',
        'staff' => 'Assigned Staff',
        'order_type' => 'Order Type',
        'biller' => 'Biller',
        'irn' => 'E-Invoice IRN',
    ];

    public const AMOUNTS = ['total', 'remaining'];

    public static function selected(Request $request): array
    {
        $validated = $request->validate([
            'columns' => ['sometimes', 'required', 'array', 'min:1'],
            'columns.*' => ['required', 'string', Rule::in(array_keys(self::LABELS))],
        ]);

        $keys = $validated['columns'] ?? [
            'order_number', 'date', 'time', 'customer', 'total', 'remaining',
            'payment_status', 'payment_method',
        ];

        return array_intersect_key(self::LABELS, array_flip($keys));
    }

    public static function value(Order $order, string $column, string $dateFormat): string|float
    {
        return match ($column) {
            'order_number' => $order->order_number ?? 'N/A',
            'date' => $order->created_at?->format($dateFormat) ?? 'N/A',
            'time' => $order->created_at?->format('h:i A') ?? 'N/A',
            'customer' => order_is_transfer($order)
                ? (order_transfer_destination_label($order) ?: 'Branch')
                : ($order->user->name ?? 'N/A'),
            'total' => (float) ($order->total_amount ?? 0),
            'remaining' => (float) ($order->remaining_amount ?? 0),
            'status' => ucwords(str_replace('_', ' ', $order->quotation_status ?: 'sales')),
            'payment_status' => $order->payment_status ?? 'N/A',
            'payment_method' => $order->payment_method ?? 'N/A',
            'staff' => $order->staff->name ?? 'Unassigned',
            'order_type' => ucwords(str_replace('_', ' ', $order->order_type ?: 'self_pickup')),
            'biller' => $order->creator->name ?? 'Admin',
            'irn' => $order->irn ?: 'N/A',
        };
    }
}
