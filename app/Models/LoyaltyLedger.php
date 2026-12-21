<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class LoyaltyLedger extends Model
{
    public const TYPE_EARN = 'earn';
    public const TYPE_REDEEM = 'redeem';
    public const TYPE_REVERSE_EARN = 'reverse_earn';
    public const TYPE_REVERSE_REDEEM = 'reverse_redeem';

    protected $table = 'loyalty_ledgers';

    protected $fillable = [
        'branch_id',
        'customer_id',
        'order_id',
        'type',
        'points',
        'amount',
        'expires_at',
        'note',
        'created_by',
    ];

    protected $casts = [
        'points' => 'decimal:2',
        'amount' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public static function ensureTable(): void
    {
        if (Schema::hasTable('loyalty_ledgers')) {
            return;
        }

        try {
            Schema::create('loyalty_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('branch_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedBigInteger('order_id')->nullable()->index();
                $table->string('type', 30);
                $table->decimal('points', 12, 2)->default(0);
                $table->decimal('amount', 12, 2)->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->string('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        } catch (\Throwable $e) {
            Log::error('Could not create loyalty_ledgers table', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
