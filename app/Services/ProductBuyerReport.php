<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ProductBuyerReport
{
    private static function buyers(int $productId, int $branchId): Builder
    {
        // A bill can contain multiple variants or rates and multiple partial returns.
        // Sum each side independently so the joins never multiply quantities.
        $sold = DB::table('order_items')
            ->where('product_id', $productId)
            ->where('isDeleted', 0)
            ->whereRaw('COALESCE(is_rental, 0) = 0')
            ->groupBy('order_id')
            ->selectRaw('order_id, SUM(quantity) AS qty, SUM(quantity * price) AS total_price');

        $returned = DB::table('sales_return_items as ri')
            ->join('sales_returns as sr', 'sr.id', '=', 'ri.sales_return_id')
            ->where('ri.product_id', $productId)
            ->groupBy('sr.order_id')
            ->selectRaw('sr.order_id, SUM(ri.quantity) AS qty');

        // Group by account, falling back to the imported party for unlinked sales.
        $partition = 'PARTITION BY o.user_id, CASE WHEN o.user_id IS NULL THEN TRIM(o.import_party_name) END';
        $invoices = DB::table('orders as o')
            ->joinSub($sold, 'sold', 'sold.order_id', '=', 'o.id')
            ->leftJoinSub($returned, 'returned', 'returned.order_id', '=', 'o.id')
            ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->where('o.branch_id', $branchId)
            ->where('o.isDeleted', 0)
            ->where(fn ($q) => $q->where('o.quotation_status', 'sales')->orWhereNull('o.quotation_status'))
            ->whereNull('o.transfer_to_branch_id')
            ->selectRaw("o.id AS last_order_id, o.order_number AS last_order_number, o.created_at AS last_purchase,
                o.payment_status AS payment_status,
                u.customer_code, u.phone,
                COALESCE(NULLIF(TRIM(u.name), ''), NULLIF(TRIM(u.company_name), ''),
                    NULLIF(TRIM(o.import_party_name), ''), 'Walk-in customer') AS buyer_name,
                COUNT(*) OVER ($partition) AS invoice_count,
                SUM(sold.qty) OVER ($partition) AS purchased_qty,
                SUM(sold.total_price) OVER ($partition) AS total_price,
                SUM(COALESCE(returned.qty, 0)) OVER ($partition) AS returned_qty,
                ROW_NUMBER() OVER ($partition ORDER BY o.created_at DESC, o.id DESC) AS latest");

        return DB::query()->fromSub($invoices, 'buyers')
            ->selectRaw('buyers.*, purchased_qty - returned_qty AS net_qty')
            ->where('latest', 1);
    }

    public static function countForProduct(int $productId, int $branchId): int
    {
        return self::buyers($productId, $branchId)->count();
    }

    public static function forProduct(
        int $productId, int $branchId, string $search = '', int $start = 0,
        int $length = 10, int $column = 6, string $direction = 'desc'
    ): LengthAwarePaginator
    {
        $sort = ['last_purchase', 'buyer_name', 'net_qty', 'total_price', 'phone', 'payment_status', 'last_order_number'][$column] ?? 'last_purchase';
        $length = in_array($length, [10, 25, 50, 100], true) ? $length : 10;

        return self::buyers($productId, $branchId)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';
                $query->where(fn ($q) => $q->where('buyer_name', 'like', $like)
                    ->orWhere('customer_code', 'like', $like)->orWhere('phone', 'like', $like)
                    ->orWhere('last_order_number', 'like', $like));
            })
            ->orderBy($sort, $direction === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('last_order_id')
            ->paginate($length, ['*'], 'page', 1 + intdiv(max(0, $start), $length));
    }
}
