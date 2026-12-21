<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OnlineStoreOrder;
use App\Models\OnlineStoreOrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StorefrontController extends Controller
{
    protected function storeSetting(string $slug): Setting
    {
        $setting = Setting::where('online_store_slug', $slug)
            ->where('online_store_enabled', 1)
            ->first();

        if (! $setting) {
            abort(404, 'This online store is not available.');
        }

        return $setting;
    }

    public function index(string $slug)
    {
        $setting = $this->storeSetting($slug);
        $categories = Category::query()
            ->where('isDeleted', 0)
            ->when($setting->branch_id, fn ($q) => $q->where('branch_id', $setting->branch_id))
            ->orderBy('name')
            ->get(['id', 'name']);

        $tilesDesktop = (int) ($setting->online_store_tiles_desktop ?? 5);
        $tilesMobile = (int) ($setting->online_store_tiles_mobile ?? 2);
        $tilesDesktop = max(1, min(5, $tilesDesktop ?: 5));
        $tilesMobile = max(1, min(5, $tilesMobile ?: 2));

        return view('storefront.index', [
            'setting' => $setting,
            'slug' => $slug,
            'categories' => $categories,
            'currency' => $setting->currency_symbol ?: '₹',
            'currencyPosition' => $setting->currency_position ?: 'left',
            'tilesDesktop' => $tilesDesktop,
            'tilesMobile' => $tilesMobile,
        ]);
    }

    public function products(Request $request, string $slug)
    {
        $setting = $this->storeSetting($slug);
        $search = trim((string) $request->input('search', ''));
        $categoryId = (int) $request->input('category_id', 0);

        $query = Product::query()
            ->select(['id', 'name', 'SKU', 'price', 'mrp', 'selling_prices', 'description', 'quantity', 'images', 'video', 'category_id', 'product_code', 'barcode'])
            ->where('isDeleted', 0)
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('products', 'online_store_active'),
                fn ($q) => $q->where('online_store_active', 1)
            )
            ->when($setting->branch_id, fn ($q) => $q->where('branch_id', $setting->branch_id))
            ->when($categoryId > 0, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', function ($q) use ($search) {
                $q->matchingSearch($search, false);
            });

        if ($search !== '' && method_exists(Product::class, 'scopeOrderBySearchRelevance')) {
            $query->orderBySearchRelevance($search);
        } else {
            $query->orderBy('name');
        }

        $products = $query->limit(60)->get()->map(function (Product $product) {
            $raw = $product->image_url;
            $images = [];
            if (is_array($raw)) {
                $images = array_values(array_filter(array_map(function ($url) {
                    return trim((string) $url);
                }, $raw)));
            } elseif (is_string($raw) && trim($raw) !== '') {
                $images = [trim($raw)];
            }
            $image = $images[0] ?? '';

            $online = $product->onlineStorePricing();
            $price = (float) ($online['price'] ?? $product->price);
            $mrp = isset($online['mrp']) ? $online['mrp'] : null;

            $description = trim(strip_tags((string) ($product->description ?? '')));

            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->SKU ?: $product->product_code ?: $product->barcode,
                'price' => $price,
                'mrp' => ($mrp !== null && $mrp > $price) ? (float) $mrp : null,
                'description' => $description !== '' ? $description : null,
                'quantity' => (float) $product->quantity,
                'image' => $image,
                'images' => $images,
                'video' => $product->video_url,
            ];
        });

        return response()->json([
            'status' => true,
            'products' => $products,
        ]);
    }

    public function cart(string $slug)
    {
        $setting = $this->storeSetting($slug);

        return view('storefront.cart', [
            'setting' => $setting,
            'slug' => $slug,
            'currency' => $setting->currency_symbol ?: '₹',
            'currencyPosition' => $setting->currency_position ?: 'left',
        ]);
    }

    public function place(Request $request, string $slug)
    {
        $setting = $this->storeSetting($slug);

        $validator = Validator::make($request->all(), [
            'customer_name' => 'required|string|max:191',
            'customer_phone' => 'required|string|max:20',
            'customer_address' => 'required|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.qty' => 'required|numeric|min:0.001',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $phone = normalize_customer_phone($request->customer_phone);
        if (strlen($phone) < 10) {
            return response()->json([
                'status' => false,
                'message' => 'Enter a valid 10-digit mobile number.',
            ], 422);
        }

        $productIds = collect($request->items)->pluck('id')->unique()->filter()->values();
        $products = Product::query()
            ->whereIn('id', $productIds)
            ->where('isDeleted', 0)
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('products', 'online_store_active'),
                fn ($q) => $q->where('online_store_active', 1)
            )
            ->when($setting->branch_id, fn ($q) => $q->where('branch_id', $setting->branch_id))
            ->get()
            ->keyBy('id');

        if ($products->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'No valid products in cart.',
            ], 422);
        }

        $lines = [];
        $subtotal = 0;
        $itemCount = 0;
        foreach ($request->items as $row) {
            $product = $products->get((int) $row['id']);
            if (! $product) {
                continue;
            }
            $qty = (float) $row['qty'];
            $price = (float) ($product->onlineStorePricing()['price'] ?? $product->price);
            $lineTotal = round($price * $qty, 2);
            $subtotal += $lineTotal;
            $itemCount += $qty;
            $lines[] = [
                'product' => $product,
                'qty' => $qty,
                'price' => $price,
                'total' => $lineTotal,
            ];
        }

        if ($lines === []) {
            return response()->json([
                'status' => false,
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $order = DB::transaction(function () use ($setting, $request, $phone, $lines, $subtotal, $itemCount) {
            $order = OnlineStoreOrder::create([
                'branch_id' => $setting->branch_id,
                'order_number' => OnlineStoreOrder::nextNumber($setting->branch_id),
                'customer_name' => trim($request->customer_name),
                'customer_phone' => $phone,
                'customer_address' => trim($request->customer_address),
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'item_count' => $itemCount,
                'payment_method' => 'cod',
                'status' => 'new',
            ]);

            foreach ($lines as $line) {
                OnlineStoreOrderItem::create([
                    'online_store_order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'sku' => $line['product']->SKU ?: $line['product']->product_code,
                    'quantity' => $line['qty'],
                    'price' => $line['price'],
                    'total_amount' => $line['total'],
                ]);
            }

            return $order;
        });

        return response()->json([
            'status' => true,
            'message' => 'Order placed successfully.',
            'order_number' => $order->order_number,
            'redirect' => route('storefront.thanks', ['slug' => $slug, 'order' => $order->order_number]),
        ]);
    }

    public function thanks(string $slug, string $order)
    {
        $setting = $this->storeSetting($slug);
        $onlineOrder = OnlineStoreOrder::where('order_number', $order)
            ->where('branch_id', $setting->branch_id)
            ->first();

        return view('storefront.thanks', [
            'setting' => $setting,
            'slug' => $slug,
            'order' => $onlineOrder,
            'currency' => $setting->currency_symbol ?: '₹',
        ]);
    }
}
