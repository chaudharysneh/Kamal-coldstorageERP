<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RentalReturn;
use App\Models\User;
use App\Services\StaffPermission;
use App\Services\StorageOutwardBilling;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Milon\Barcode\DNS2D;

class StorageOutwardController extends Controller
{
    private function findOrder(Request $request, int $id, bool $lock = false): Order
    {
        $user = $request->user();
        abort_unless(StaffPermission::check(2, 'view', $user), 403);
        $query = Order::whereKey($id)->whereNotNull('storage_reference')
            ->where('quotation_status', 'rental')->where('isDeleted', 0);
        if ($user->role === 'admin') {
            $branches = User::where('role', 'sub-admin')->where('created_by', $user->id)->pluck('id');
            $query->whereIn('branch_id', $branches->push($user->id));
        } else {
            $branch = $user->role === 'sub-admin' ? $user->id : $user->branch_id;
            abort_unless($branch, 403);
            $query->where('branch_id', $branch);
        }

        return $query->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }

    private function code(Order $order, int $product): string
    {
        return "CS:{$order->id}:{$product}:{$order->storage_reference}";
    }

    private function label(string $prefix, int $serial): string
    {
        return sprintf('%s:%02d', $prefix, $serial);
    }

    public function labels(Request $request, int $id)
    {
        $order = $this->findOrder($request, $id);
        $order->load(['user', 'orderItems.product']);
        $request->validate(['first' => 'sometimes|integer|min:1|max:2147483647']);
        $first = $request->integer('first', 1);
        $offset = 0;
        $labels = [];
        foreach ($order->orderItems->groupBy('product_id') as $product => $lines) {
            $quantity = (int) $lines->sum('quantity');
            $prefix = $this->code($order, $product);
            $name = $lines->first()->product->name ?? 'Product #'.$product;
            $dates = Carbon::parse($lines->min('rent_start_at'))->format('d/m/Y').' - '
                .Carbon::parse($lines->max('rent_end_at'))->format('d/m/Y');
            for ($i = max(1, $first - $offset); $i <= $quantity && count($labels) < 504; $i++) {
                $labels[] = [
                    'product' => $name.' ('.$quantity.')', 'dates' => $dates,
                    'qr' => (new DNS2D)->getBarcodePNG($this->label($prefix, $i), 'QRCODE,M', 5, 5),
                ];
            }
            $offset += $quantity;
        }
        abort_if(!$labels, 404);
        $next = $first + count($labels);
        $nextUrl = $next <= $offset ? route('storage.labels', ['id' => $id, 'first' => $next]) : null;

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('sales.storage-labels', compact('order', 'labels', 'nextUrl'))
            ->setPaper('a4')->stream("rental-{$id}-labels-{$first}.pdf")
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $id)
    {
        $order = $this->findOrder($request, $id);
        if ($request->has('first')) {
            $range = $request->validate([
                'product' => 'required|integer|min:1',
                'first' => 'required|integer|min:1',
                'count' => 'required|integer|min:1|max:50',
            ]);
            $last = $range['first'] + $range['count'] - 1;
            abort_if($last > $order->orderItems()->where('product_id', $range['product'])->sum('quantity'), 422);
            $prefix = $this->code($order, $range['product']);
            $images = [];
            for ($i = $range['first']; $i <= $last; $i++) {
                $images[] = (new DNS2D)->getBarcodePNG($this->label($prefix, $i), 'QRCODE,M', 5, 5);
            }
            return response()->json($images)->header('Cache-Control', 'private, no-store');
        }
        $order->load(['user', 'creator', 'orderItems.product']);
        $returns = RentalReturn::with('items')->where('order_id', $id)->orderBy('id')->get();
        $invoices = Order::whereIn('storage_outward_id', $returns->pluck('id'))
            ->where('branch_id', $order->branch_id)->get()->keyBy('storage_outward_id');
        $staff = User::whereIn('id', $returns->pluck('returned_by'))->pluck('name', 'id');
        $batches = [];
        foreach ($order->orderItems->groupBy('product_id') as $product => $lines) {
            $code = $this->code($order, $product);
            $total = (int) $lines->sum('quantity');
            $remaining = $total;
            $history = $used = [];
            foreach ($returns as $return) {
                $qty = (int) $return->items->where('product_id', $product)->sum('qty_returned');
                if (!$qty) continue;
                $remaining -= $qty;
                foreach ($return->storage_labels ?? [] as $label) {
                    $used[] = (int) substr($label, strlen($code) + 1);
                }
                $at = $return->outward_at ? Carbon::parse($return->outward_at, 'Asia/Kolkata') : $return->created_at;
                $history[] = [$at, $qty, $remaining, $staff[$return->returned_by] ?? 'Staff #'.$return->returned_by,
                    $invoices->get($return->id)];
            }
            $batches[] = [
                'id' => $product, 'code' => $code, 'total' => $total, 'remaining' => $remaining,
                'name' => $lines->first()->product->name ?? 'Product #'.$product,
                'start' => $lines->min('rent_start_at'), 'end' => $lines->max('rent_end_at'),
                'used' => $used,
                'qr' => base64_encode((new DNS2D)->getBarcodeSVG($this->label($code, 1), 'QRCODE,M', 4, 4)),
                'history' => $history,
            ];
        }

        return response()->view('sales.storage-outward', compact('order', 'batches'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, int $id)
    {
        abort_unless(StaffPermission::check(2, 'edit', $request->user()), 403);
        $data = $request->validate([
            'outward_at' => 'required|date_format:Y-m-d\TH:i',
            'preview' => 'required|boolean',
            'confirmed_total' => 'required_if:preview,false|numeric|min:0',
            'product' => 'required|integer|min:1', 'quantity' => 'required|integer|min:1|max:2147483647',
            'remaining' => 'required|integer|min:1',
            'labels' => 'required|array|min:1',
            'labels.*' => 'required|string|max:120',
        ]);

        return DB::transaction(function () use ($request, $id, $data) {
            $order = $this->findOrder($request, $id, true);
            $lines = $order->orderItems()->orderBy('id')->lockForUpdate()->get();
            $batch = $lines->where('product_id', $data['product']);
            abort_if($batch->isEmpty(), 404);
            $prefix = $this->code($order, $data['product']);
            $totalBags = (int) $batch->sum('quantity');
            $labels = array_values($data['labels']);
            abort_if(count($labels) !== (int) $data['quantity'], 422, 'Scan each bag separately.');
            $seen = [];
            foreach ($labels as $label) {
                $serial = (int) substr($label, strlen($prefix) + 1);
                abort_if($serial < 1 || $serial > $totalBags || $label !== $this->label($prefix, $serial),
                    422, 'Wrong storage label.');
                abort_if(isset($seen[$label]), 422, 'Already scanned. Try a different QR.');
                $seen[$label] = true;
            }
            // Read current committed labels after acquiring the order lock.
            $previous = RentalReturn::where('order_id', $id)->whereNotNull('storage_labels')
                ->lockForUpdate()->get(['storage_labels']);
            foreach ($previous as $movement) {
                abort_if(array_intersect($labels, $movement->storage_labels), 409, 'Already scanned. Try a different QR.');
            }
            $balance = fn ($row) => (int) $row->quantity - (int) $row->rental_quantity;
            $remaining = $batch->sum($balance);
            abort_if($remaining !== (int) $data['remaining'], 409, 'Balance changed. Reload before confirming.');
            $qty = (int) $data['quantity'];
            abort_if($qty > $remaining, 422, 'Quantity exceeds the remaining stock.');

            $at = Carbon::createFromFormat('!Y-m-d\TH:i', $data['outward_at'], 'Asia/Kolkata');
            $mode = DB::table('settings')->where('branch_id', $order->branch_id)->value('rental_billing_mode') ?? 'utilised';
            $complete = $lines->sum($balance) === $qty;
            $allocations = $charges = [];
            foreach ($batch as $line) {
                $take = min($qty, $balance($line));
                if ($take <= 0) continue;
                $allocations[] = [$line, $take];
                $charge = StorageOutwardBilling::charge($line, $take, $at, $mode);
                if ($charge) $charges[] = $charge;
                $qty -= $take;
                if (!$qty) break;
            }
            $rent = round(array_sum(array_column($charges, 'total_amount')), 2);
            $labour = StorageOutwardBilling::labour($order, count($labels));
            $labourTotal = round(array_sum(array_map(fn ($row) => $row['qty'] * $row['price'], $labour)), 2);
            $total = round($rent + $labourTotal, 2);
            if ($request->boolean('preview')) {
                return response()->json(['total' => $total, 'rent' => $rent, 'labour' => $labourTotal]);
            }
            abort_if(!isset($data['confirmed_total']) || (float) $data['confirmed_total'] !== $total,
                409, 'Outward charges changed. Please review and confirm again.');
            $return = new RentalReturn([
                'order_id' => $order->id, 'branch_id' => $order->branch_id,
                'returned_by' => $request->user()->id, 'return_date' => $at->toDateString(),
                'outward_at' => $at->toDateTimeString(),
                'remarks' => 'Cold storage outward', 'is_full_return' => $complete,
            ]);
            $return->storage_labels = $labels;
            $return->save();
            // A product may occupy more than one rate or variant line on the same bill.
            foreach ($allocations as [$line, $take]) {
                $return->items()->create([
                    'order_item_id' => $line->id, 'product_id' => $line->product_id,
                    'variant_id' => $line->product_variant_id, 'qty_returned' => $take, 'condition' => 'good',
                ]);
                $line->rental_quantity = (int) $line->rental_quantity + $take;
                $line->save();
            }
            if ($total > 0) {
                StorageOutwardBilling::invoice($order, $return, $charges, $total, $labour);
            }
            $order->return_status = $complete ? 'fully_returned' : 'partially_returned';
            $order->save();

            return response()->json(['remaining' => $remaining - (int) $data['quantity']]);
        });
    }
}
