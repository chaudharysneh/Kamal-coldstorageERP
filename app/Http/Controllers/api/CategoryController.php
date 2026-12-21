<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Models\User;

class CategoryController extends Controller
{
    /* -------------------------------------------------
     | 🔹 Helpers
     -------------------------------------------------*/

    private function resolveBranchId(Request $request)
    {
        $user = Auth::guard('api')->user();
        $role = strtolower($user->role);

        return match ($role) {
            'sub-admin' => $user->id,
            'staff'     => $user->branch_id,
            'admin'     => $request->selectedSubAdminId ?: $user->id,
            default     => $user->id,
        };
    }

    /* -------------------------------------------------
     | 🔹 Get All Categories
     -------------------------------------------------*/
    // public function getAllCategory(Request $request)
    // {
    //     $branchId = $this->resolveBranchId($request);

    //     $categories = Category::where('isDeleted', 0)
    //         ->where('branch_id', $branchId)
    //         ->latest('id')
    //         ->get();

    //     return response()->json([
    //         'status' => true,
    //         'data'   => $categories,
    //     ], 200);
    // }
    public function getAllCategory(Request $request)
    {
        $branchId = $this->resolveBranchId($request);

        // Pagination params
        $perPage = $request->input('per_page', 10);
        $page = $request->input('page', 1);

        // Search keyword
        $search = $request->input('search');

        // Base query
        $query = Category::where('isDeleted', 0)
            ->where('branch_id', $branchId)
            ->with(['subcategories' => function ($subQuery) {
                $subQuery->where('isDeleted', 0)->orderBy('name');
            }]);

        // ✅ Apply search filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%");
            });
        }

        // Pagination
        $categories = $query
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'status' => true,
            'data' => $categories->items(),
            'pagination' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
                'next_page_url' => $categories->nextPageUrl(),
                'prev_page_url' => $categories->previousPageUrl(),
            ]
        ], 200);
    }

    /* -------------------------------------------------
     | 🔹 Create Category
     -------------------------------------------------*/
    public function addcategory(Request $request)
    {
        $branchId = $request->sub_admin_id ?? $this->resolveBranchId($request);

        if (is_string($request->subcategories)) {
            $request->merge([
                'subcategories' => json_decode($request->subcategories, true) ?? [],
            ]);
        }

        $validated = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->where(function ($query) use ($branchId) {
                    return $query->where('branch_id', $branchId)->where('isDeleted', 0);
                }),
            ],
            // 'image'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp',
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,jpg,png,webp,gif',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'max:2048' // 2MB limit
            ],
            'sub_admin_id' => 'nullable|numeric',
            'subcategories' => 'nullable|array',
            'subcategories.*' => 'required|string|max:255',
        ])->validate();

        // Image upload
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('img/category', 'public');
        }

        $category = Category::create([
            'name'      => $validated['name'],
            'image'     => $imagePath,
            'branch_id' => $validated['sub_admin_id'] ?? $branchId,
        ]);

        $subcategories = collect($request->input('subcategories', []))
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => strtolower($name))
            ->values();

        foreach ($subcategories as $name) {
            Subcategory::create([
                'category_id' => $category->id,
                'branch_id' => $category->branch_id,
                'name' => $name,
            ]);
        }

        return response()->json([
            'status'   => true,
            'category' => $category,
        ], 200);
    }

    public function getSubcategories(Request $request)
    {
        $branchId = $request->sub_admin_id ?? $this->resolveBranchId($request);
        $categoryId = (int) $request->category_id;

        $subcategories = Subcategory::where('isDeleted', 0)
            ->where('branch_id', $branchId)
            ->where('category_id', $categoryId)
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $subcategories,
        ], 200);
    }

    public function addSubcategory(Request $request)
    {
        $branchId = $request->sub_admin_id ?? $this->resolveBranchId($request);

        $validated = Validator::make($request->all(), [
            'category_id' => 'required|numeric|exists:categories,id',
            'name' => 'required|string|max:255',
            'sub_admin_id' => 'nullable|numeric',
        ], [
            'category_id.exists' => 'The selected category is invalid.',
        ])->validate();

        $category = Category::where('id', $validated['category_id'])
            ->where('branch_id', $branchId)
            ->where('isDeleted', 0)
            ->firstOrFail();

        $exists = Subcategory::where('category_id', $category->id)
            ->where('branch_id', $branchId)
            ->where('isDeleted', 0)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($validated['name']))])
            ->exists();

        if ($exists) {
            return response()->json([
                'status' => false,
                'message' => 'This subcategory already exists.',
            ], 422);
        }

        $subcategory = Subcategory::create([
            'category_id' => $category->id,
            'branch_id' => $branchId,
            'name' => trim($validated['name']),
        ]);

        return response()->json([
            'status' => true,
            'subcategory' => $subcategory,
        ], 200);
    }

    /* -------------------------------------------------
     | 🔹 Update Category
     -------------------------------------------------*/
    public function updatecategory(Request $request)
    {
        $category = Category::findOrFail($request->category_id);
        $branchId = $category->branch_id;

        if (is_string($request->subcategories)) {
            $request->merge([
                'subcategories' => json_decode($request->subcategories, true) ?? [],
            ]);
        }

        $validated = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')
                    ->where(function ($query) use ($branchId) {
                        return $query->where('branch_id', $branchId)->where('isDeleted', 0);
                    })
                    ->ignore($request->category_id),
            ],
            // 'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp',
            'image' => [
                'nullable',
                'image',
                'mimes:jpeg,jpg,png,webp,gif',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif',
                'max:2048' // 2MB limit
            ],
            'subcategories' => 'nullable|array',
            'subcategories.*.id' => 'nullable|numeric',
            'subcategories.*.name' => 'required|string|max:255',
        ])->validate();

        // Image update
        if ($request->hasFile('image')) {
            if ($category->image && Storage::disk('public')->exists($category->image)) {
                Storage::disk('public')->delete($category->image);
            }

            $category->image = $request->file('image')->store('img/category', 'public');
        }

        $category->update([
            'name' => $validated['name'],
        ]);

        if ($request->has('subcategories')) {
            $submittedSubcategories = collect($validated['subcategories'] ?? [])
                ->map(function ($item) {
                    return [
                        'id' => !empty($item['id']) ? (int) $item['id'] : null,
                        'name' => trim((string) ($item['name'] ?? '')),
                    ];
                })
                ->filter(fn ($item) => $item['name'] !== '')
                ->unique(fn ($item) => strtolower($item['name']))
                ->values();

            $submittedIds = $submittedSubcategories
                ->pluck('id')
                ->filter()
                ->all();

            $existingSubcategoriesQuery = Subcategory::where('category_id', $category->id)
                ->where('isDeleted', 0);

            if ($submittedIds) {
                $existingSubcategoriesQuery->whereNotIn('id', $submittedIds);
            }

            $existingSubcategoriesQuery->update(['isDeleted' => 1]);

            foreach ($submittedSubcategories as $item) {
                if ($item['id']) {
                    Subcategory::where('id', $item['id'])
                        ->where('category_id', $category->id)
                        ->update([
                            'name' => $item['name'],
                            'isDeleted' => 0,
                        ]);
                } else {
                    Subcategory::create([
                        'category_id' => $category->id,
                        'branch_id' => $branchId,
                        'name' => $item['name'],
                    ]);
                }
            }
        }

        return response()->json([
            'status'   => true,
            'category' => $category->fresh(),
        ], 200);
    }

    /* -------------------------------------------------
     | 🔹 Delete Category (Safe)
     -------------------------------------------------*/
    public function deleteCategory($id)
    {
        $category = Category::findOrFail($id);

        $hasProducts = Product::where('category_id', $id)
            ->where('isDeleted', 0)
            ->exists();

        if ($hasProducts) {
            return response()->json([
                'status'  => false,
                'message' => 'This category is associated with products and cannot be deleted.',
            ], 400);
        }

        $category->update(['isDeleted' => 1]);

        return response()->json([
            'status'  => true,
            'message' => 'Category deleted successfully',
        ], 200);
    }
}
