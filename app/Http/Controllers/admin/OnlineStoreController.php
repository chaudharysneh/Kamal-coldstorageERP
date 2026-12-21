<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\OnlineStoreOrder;
use App\Models\OnlineStoreOrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class OnlineStoreController extends Controller
{
    protected function branchId(?Request $request = null): ?int
    {
        $user = Auth::guard('api')->user() ?: Auth::user();
        if (! $user) {
            return null;
        }

        $selectedSubAdminId = $request?->input('selectedSubAdminId') ?: session('selectedSubAdminId');
        if ($selectedSubAdminId === 'null' || $selectedSubAdminId === 'undefined') {
            $selectedSubAdminId = null;
        }

        if ($user->role === 'admin' && ! empty($selectedSubAdminId)) {
            return (int) $selectedSubAdminId;
        }
        if ($user->role === 'staff' && $user->branch_id) {
            return (int) $user->branch_id;
        }

        return (int) $user->id;
    }

    protected function scopedOrders(?int $branchId)
    {
        $query = OnlineStoreOrder::query();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query;
    }

    protected function storeContext(?int $branchId): array
    {
        $setting = $branchId ? Setting::where('branch_id', $branchId)->first() : Setting::first();
        $enabled = (bool) ($setting->online_store_enabled ?? false);
        $slug = (string) ($setting->online_store_slug ?? '');
        $storeUrl = $enabled && $slug !== '' ? online_store_public_url($slug) : '';
        $shareText = $enabled && $setting ? online_store_share_text($setting) : '';

        return compact('setting', 'enabled', 'slug', 'storeUrl', 'shareText');
    }

    public function dashboard(Request $request)
    {
        $branchId = $this->branchId($request);
        $ctx = $this->storeContext($branchId);
        $orders = $this->scopedOrders($branchId);

        $stats = [
            'new' => (clone $orders)->where('status', 'new')->count(),
            'converted' => (clone $orders)->where('status', 'converted')->count(),
            'cancelled' => (clone $orders)->where('status', 'cancelled')->count(),
            'total' => (clone $orders)->count(),
            'revenue' => (float) (clone $orders)->where('status', '!=', 'cancelled')->sum('total_amount'),
            'products' => Product::query()
                ->where('isDeleted', 0)
                ->when(
                    Schema::hasColumn('products', 'online_store_active'),
                    fn ($q) => $q->where('online_store_active', 1)
                )
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->count(),
        ];

        $recentOrders = $this->scopedOrders($branchId)
            ->latest('id')
            ->limit(8)
            ->get();

        return view('online-store.dashboard', [
            'setting' => $ctx['setting'],
            'storeEnabled' => $ctx['enabled'],
            'storeSlug' => $ctx['slug'],
            'storeUrl' => $ctx['storeUrl'],
            'shareText' => $ctx['shareText'],
            'stats' => $stats,
            'recentOrders' => $recentOrders,
        ]);
    }

    public function items(Request $request)
    {
        $branchId = $this->branchId($request);
        $ctx = $this->storeContext($branchId);
        $search = trim((string) $request->input('q', ''));
        $filter = $request->input('filter', 'all');
        $hasActiveCol = Schema::hasColumn('products', 'online_store_active');

        $base = Product::query()
            ->where('isDeleted', 0)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $counts = [
            'all' => (clone $base)->count(),
            'active' => $hasActiveCol ? (clone $base)->where('online_store_active', 1)->count() : (clone $base)->count(),
            'inactive' => $hasActiveCol ? (clone $base)->where('online_store_active', 0)->count() : 0,
        ];

        $query = (clone $base)
            ->when($hasActiveCol && $filter === 'active', fn ($q) => $q->where('online_store_active', 1))
            ->when($hasActiveCol && $filter === 'inactive', fn ($q) => $q->where('online_store_active', 0))
            ->when($search !== '', function ($q) use ($search) {
                if (method_exists(Product::class, 'scopeMatchingSearch')) {
                    $q->matchingSearch($search, false);
                } else {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('name', 'like', '%' . $search . '%')
                            ->orWhere('SKU', 'like', '%' . $search . '%')
                            ->orWhere('barcode', 'like', '%' . $search . '%');
                    });
                }
            })
            ->orderBy('name');

        $products = $query->paginate(20)->withQueryString();

        return view('online-store.items', [
            'products' => $products,
            'search' => $search,
            'filter' => $filter,
            'counts' => $counts,
            'storeEnabled' => $ctx['enabled'],
            'storeUrl' => $ctx['storeUrl'],
        ]);
    }

    public function toggleItem(Request $request, int $id)
    {
        if (! Schema::hasColumn('products', 'online_store_active')) {
            return response()->json([
                'status' => false,
                'message' => 'Please run migrations to enable Online Store item status.',
            ], 422);
        }

        $branchId = $this->branchId($request);
        $product = Product::query()
            ->where('id', $id)
            ->where('isDeleted', 0)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->firstOrFail();

        $active = $request->has('active')
            ? in_array((string) $request->input('active'), ['1', 'true', 'on'], true)
            : ! (bool) $product->online_store_active;

        $product->online_store_active = $active;
        $product->save();

        return response()->json([
            'status' => true,
            'message' => $active ? 'Product enabled for Online Store.' : 'Product disabled for Online Store.',
            'online_store_active' => (bool) $product->online_store_active,
        ]);
    }

    public function bulkToggleItems(Request $request)
    {
        if (! Schema::hasColumn('products', 'online_store_active')) {
            return response()->json([
                'status' => false,
                'message' => 'Please run migrations to enable Online Store item status.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'active' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $branchId = $this->branchId($request);
        $active = in_array((string) $request->input('active'), ['1', 'true', 'on'], true);
        $ids = collect($request->input('ids', []))->map(fn ($id) => (int) $id)->filter()->unique()->values();

        $updated = Product::query()
            ->whereIn('id', $ids)
            ->where('isDeleted', 0)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->update(['online_store_active' => $active ? 1 : 0]);

        return response()->json([
            'status' => true,
            'message' => $active
                ? ($updated . ' product' . ($updated === 1 ? '' : 's') . ' activated for Online Store.')
                : ($updated . ' product' . ($updated === 1 ? '' : 's') . ' deactivated for Online Store.'),
            'updated' => $updated,
            'online_store_active' => $active,
        ]);
    }

    public function reports(Request $request)
    {
        $branchId = $this->branchId($request);
        $ctx = $this->storeContext($branchId);
        $from = $request->input('from', now()->subDays(30)->toDateString());
        $to = $request->input('to', now()->toDateString());

        $base = $this->scopedOrders($branchId)
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);

        $summary = [
            'orders' => (clone $base)->count(),
            'new' => (clone $base)->where('status', 'new')->count(),
            'converted' => (clone $base)->where('status', 'converted')->count(),
            'cancelled' => (clone $base)->where('status', 'cancelled')->count(),
            'amount' => (float) (clone $base)->where('status', '!=', 'cancelled')->sum('total_amount'),
        ];

        $daily = (clone $base)
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as orders'), DB::raw("SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END) as amount"))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('day', 'desc')
            ->limit(31)
            ->get();

        $topItems = OnlineStoreOrderItem::query()
            ->select('product_name', 'sku', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(total_amount) as amount'))
            ->whereIn('online_store_order_id', (clone $base)->select('id'))
            ->groupBy('product_name', 'sku')
            ->orderByDesc('qty')
            ->limit(15)
            ->get();

        return view('online-store.reports', [
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'daily' => $daily,
            'topItems' => $topItems,
            'storeEnabled' => $ctx['enabled'],
            'storeUrl' => $ctx['storeUrl'],
        ]);
    }

    public function orders(Request $request)
    {
        $branchId = $this->branchId($request);
        $status = $request->input('status', 'new');
        $search = trim((string) $request->input('q', ''));

        $query = $this->scopedOrders($branchId)->withCount('items')->latest('id');
        if (in_array($status, ['new', 'converted', 'cancelled'], true)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%')
                    ->orWhere('customer_phone', 'like', '%' . $search . '%');
            });
        }

        $orders = $query->paginate(20)->withQueryString();
        $ctx = $this->storeContext($branchId);

        return view('online-store.orders', [
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'storeEnabled' => $ctx['enabled'],
            'storeUrl' => $ctx['storeUrl'],
            'shareText' => $ctx['shareText'],
        ]);
    }

    public function show(int $id)
    {
        $order = $this->scopedOrders($this->branchId())->with(['items.product', 'convertedOrder'])->findOrFail($id);

        return view('online-store.show', [
            'order' => $order,
        ]);
    }

    public function cancel(int $id)
    {
        $order = $this->scopedOrders($this->branchId())->findOrFail($id);
        if ($order->status === 'converted') {
            return back()->with('error', 'This order is already converted to a bill.');
        }
        $order->status = 'cancelled';
        $order->save();

        return back()->with('success', 'Online order cancelled.');
    }

    public function convert(int $id)
    {
        $order = $this->scopedOrders($this->branchId())->with('items')->findOrFail($id);
        if ($order->status === 'cancelled') {
            return back()->with('error', 'Cancelled orders cannot be converted.');
        }
        if ($order->status === 'converted' && $order->converted_order_id) {
            return redirect()->route('sales.details', $order->converted_order_id);
        }

        return redirect()->route('sales.add', [
            'sale_type' => 'sales',
            'online_order_id' => $order->id,
        ]);
    }

    public function settings(Request $request)
    {
        return redirect()->route('online-store.dashboard');
    }

    public function updateSettings(Request $request)
    {
        $user = Auth::guard('api')->user() ?: Auth::user();
        if (! $user) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'online_store_enabled' => 'nullable',
            'online_store_slug' => 'nullable|string|max:80',
            'online_store_tiles_desktop' => 'nullable|integer|min:1|max:5',
            'online_store_tiles_mobile' => 'nullable|integer|min:1|max:5',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        $branchId = $this->branchId($request);
        $settings = Setting::firstOrNew(['branch_id' => $branchId]);

        $enabled = in_array((string) $request->input('online_store_enabled', 0), ['1', 'true', 'on'], true);
        if (Schema::hasColumn('settings', 'online_store_enabled')) {
            $settings->online_store_enabled = $enabled;
        }

        if (Schema::hasColumn('settings', 'online_store_tiles_desktop') && $request->filled('online_store_tiles_desktop')) {
            $settings->online_store_tiles_desktop = max(1, min(5, (int) $request->input('online_store_tiles_desktop')));
        }
        if (Schema::hasColumn('settings', 'online_store_tiles_mobile') && $request->filled('online_store_tiles_mobile')) {
            $settings->online_store_tiles_mobile = max(1, min(5, (int) $request->input('online_store_tiles_mobile')));
        }

        $slug = Str::slug((string) $request->input('online_store_slug', ''));
        if ($enabled) {
            if ($slug === '') {
                $slug = Str::slug((string) ($settings->name ?: 'online-store')) ?: 'online-store';
            }
            $base = $slug;
            $i = 1;
            while (Schema::hasColumn('settings', 'online_store_slug') && Setting::where('online_store_slug', $slug)
                ->when($settings->id ?? null, fn ($q) => $q->where('id', '!=', $settings->id))
                ->exists()) {
                $slug = $base . '-' . $i;
                $i++;
            }
            if (Schema::hasColumn('settings', 'online_store_slug')) {
                $settings->online_store_slug = $slug;
            }
        } elseif ($slug !== '' && Schema::hasColumn('settings', 'online_store_slug')) {
            $settings->online_store_slug = $slug;
        }

        $settings->save();
        if ($enabled) {
            ensure_online_store_slug($settings);
            $settings->refresh();
        }

        $url = $enabled ? online_store_public_url($settings->online_store_slug) : '';

        return response()->json([
            'status' => true,
            'message' => $enabled ? 'Online Store is on. Share the link with customers.' : 'Online Store is off.',
            'settings' => $settings,
            'store_url' => $url,
            'share_text' => $enabled ? online_store_share_text($settings) : '',
        ]);
    }
}
