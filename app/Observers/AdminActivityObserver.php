<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductInventory;
use App\Models\ProductVariant;
use App\Models\PurchaseInvoice;
use App\Models\RowMaterial;
use App\Models\RowMaterialInventory;
use App\Models\RowMaterialPurchaseInvoice;
use App\Services\ActivityDevice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AdminActivityObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'Added', array_keys($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $action = $model->wasChanged('isDeleted')
            ? ((int) $model->isDeleted === 1 ? 'Deleted' : 'Restored')
            : 'Updated';

        $this->record($model, $action, array_keys($model->getChanges()));
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'Deleted', []);
    }

    private function record(Model $model, string $action, array $fields): void
    {
        $request = request();
        $user = $request->user();
        if ($user?->role !== 'admin' || !$request->route()) {
            return;
        }

        $stockFields = ['quantity', 'qty', 'initial_stock', 'current_stock'];
        [$type, $reference, $values] = match ($model::class) {
            Product::class => [array_diff($fields, ['updated_at', 'updated_by', 'last_updated_by', ...$stockFields]) === []
                ? 'Stock' : 'Product', $model->SKU ?: $model->name, ['SKU', 'name', 'price', ...$stockFields]],
            ProductVariant::class => ['Stock', $model->barcode ?: 'Product #' . $model->product_id, ['qty']],
            ProductInventory::class => ['Stock', 'Product #' . $model->product_id, $stockFields],
            RowMaterial::class => ['Material', $model->name, ['name', ...$stockFields]],
            RowMaterialInventory::class => ['Stock', 'Material #' . $model->row_material_id, $stockFields],
            Order::class => ['Sale / Bill', $model->getRawOriginal('order_number') ?: $model->order_number,
                ['payment_status', 'delivery_status', 'quotation_status', 'grand_total', 'total_amount']],
            PurchaseInvoice::class, RowMaterialPurchaseInvoice::class => ['Purchase', $model->invoice_number ?: $model->bill_no,
                ['status', 'grand_total', 'total_amount']],
        };

        $fields = array_diff($fields, ['updated_at', 'updated_by', 'last_updated_by']);
        if ($action === 'Updated' && ($fields === [] || ($type === 'Stock' && !array_intersect($fields, $stockFields)))) {
            return;
        }

        $db = $model->getConnection();
        $sessionName = $request->hasSession() ? $request->session()->get('admin_activity_session_name') : null;
        $token = $request->bearerToken();
        $fingerprint = $token ? hash('sha256', $token) : null;
        if ($sessionName === null && $fingerprint) {
            $sessionName = $db->table('admin_activity_tokens')->where('token_hash', $fingerprint)
                ->where('user_id', $user->id)->where('expires_at', '>', now())->value('session_name');
        }
        if (($sessionName === null || $sessionName === '') && $request->hasSession()) {
            $fingerprint = hash('sha256', $request->session()->getId());
        }

        $branchId = $model->branch_id;
        if (!$branchId && $model instanceof ProductVariant) {
            $branchId = $db->table('products')->where('id', $model->product_id)->value('branch_id');
        }
        $changes = [];
        $attributes = $model->getAttributes();
        foreach (Arr::only($attributes, array_intersect($fields, $values)) as $field => $value) {
            if (is_scalar($value) || $value === null) {
                $changes[$field] = ['from' => $model->getRawOriginal($field), 'to' => $value];
            }
        }

        $db->table('admin_activity_logs')->insert([
            'user_id' => $user->id,
            'branch_id' => $branchId ?: ($request->hasSession() ? $request->session()->get('selectedSubAdminId') : null) ?: $user->id,
            'session_name' => $sessionName !== null && $sessionName !== ''
                ? $sessionName
                : ($fingerprint ? 'Unnamed session ' . substr($fingerprint, 0, 8) : 'Unnamed session'),
            'device_label' => ActivityDevice::label($request),
            'ip_address' => $request->ip(),
            'action' => $action,
            'record_type' => $type,
            'record_id' => $model->getKey(),
            'reference' => $reference ? Str::limit((string) $reference, 240) : null,
            'changes' => $changes ? json_encode($changes, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) : null,
            'created_at' => now(),
        ]);
    }
}
