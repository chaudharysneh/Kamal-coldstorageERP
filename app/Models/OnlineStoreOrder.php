<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineStoreOrder extends Model
{
    protected $fillable = [
        'branch_id',
        'order_number',
        'customer_name',
        'customer_phone',
        'customer_address',
        'subtotal',
        'total_amount',
        'item_count',
        'payment_method',
        'status',
        'converted_order_id',
        'converted_at',
        'remarks',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'item_count' => 'integer',
        'converted_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OnlineStoreOrderItem::class, 'online_store_order_id');
    }

    public function convertedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public static function nextNumber(?int $branchId = null): string
    {
        $query = static::query();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }
        $next = ((int) $query->max('id')) + 1;

        return 'OS-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
