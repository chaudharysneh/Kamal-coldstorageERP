<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductCatalogBranchSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductCatalogSyncController extends Controller
{
    private function resolveBranchId(): int
    {
        $user = Auth::user();
        $selectedSubAdminId = session('selectedSubAdminId');

        if ($user->role === 'staff' && $user->branch_id) {
            return (int) $user->branch_id;
        }

        if ($user->role === 'admin' && ! empty($selectedSubAdminId)) {
            return (int) $selectedSubAdminId;
        }

        return (int) $user->id;
    }

    public function index()
    {
        $currentBranchId = $this->resolveBranchId();

        $branches = User::query()
            ->whereIn('role', ['admin', 'sub-admin'])
            ->where('isDeleted', 0)
            ->orderByRaw("CASE WHEN LOWER(role) = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $productCount = Product::query()
            ->where('branch_id', $currentBranchId)
            ->where('isDeleted', 0)
            ->count();

        $otherBranchCount = $branches->where('id', '!=', $currentBranchId)->count();

        return view('settings.product-catalog-sync', [
            'currentBranchId' => $currentBranchId,
            'branches' => $branches,
            'productCount' => $productCount,
            'otherBranchCount' => $otherBranchCount,
        ]);
    }

    public function syncChunk(Request $request, ProductCatalogBranchSync $sync)
    {
        $user = Auth::user();
        if (! in_array(strtolower((string) $user->role), ['admin', 'sub-admin'], true)) {
            return response()->json([
                'status' => false,
                'message' => 'Only admin / branch admin can run this sync.',
            ], 403);
        }

        $sourceBranchId = (int) ($request->input('source_branch_id') ?: $this->resolveBranchId());
        if ($sourceBranchId <= 0) {
            return response()->json(['status' => false, 'message' => 'Invalid source branch.'], 422);
        }

        $sourceExists = User::query()
            ->where('id', $sourceBranchId)
            ->whereIn('role', ['admin', 'sub-admin'])
            ->where('isDeleted', 0)
            ->exists();

        if (! $sourceExists) {
            return response()->json(['status' => false, 'message' => 'Source branch not found.'], 404);
        }

        $mode = strtolower((string) $request->input('mode', 'different'));
        $onlyDifferent = $mode !== 'all';
        $afterId = max(0, (int) $request->input('after_id', 0));
        $limit = max(20, min(150, (int) $request->input('limit', 100)));

        @set_time_limit(120);

        $chunk = $sync->syncChunk($sourceBranchId, $afterId, $limit, $onlyDifferent);

        return response()->json([
            'status' => true,
            'mode' => $onlyDifferent ? 'different' : 'all',
            'data' => $chunk,
        ]);
    }
}
