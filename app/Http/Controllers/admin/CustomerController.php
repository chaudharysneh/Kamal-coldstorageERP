<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerImportPreviewStore;
use App\Services\CustomerImportService;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function customer_list(Request $request)
    {
        return view('customer/customerlist');
    }
    public function add_customer(Request $request)
    {
        // Auto-generate next sequential customer code (CUST0001, CUST0002, ...)
        $lastCustomer = User::where('role', 'customer')
            ->where('isDeleted', 0)
            ->whereNotNull('customer_code')
            ->where('customer_code', '!=', '')
            ->orderByRaw("LENGTH(customer_code) DESC, customer_code DESC")
            ->first();

        $nextNumber = 1;
        if ($lastCustomer && preg_match('/(\d+)$/', $lastCustomer->customer_code, $m)) {
            $nextNumber = (int)$m[1] + 1;
        }
        $nextCustomerCode = 'CUST' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        return view('customer/addcustomer', compact('nextCustomerCode'));
    }
    public function import_customer(Request $request)
    {
        $branchIds = CustomerImportService::targetBranchIds(auth()->user());

        return view('customer/importcustomer', [
            'branch_labels' => CustomerImportService::branchLabels($branchIds),
        ]);
    }

    public function import_customer_upload(Request $request)
    {
        @set_time_limit(180);

        $request->validate([
            'file' => 'required|file|max:51200',
        ], [
            'file.max' => 'File is too large. Maximum allowed size is 50 MB.',
        ]);

        $user = auth()->user();
        $token = CustomerImportPreviewStore::createPendingFromUpload(
            $request->file('file'),
            (int) $user->id,
            CustomerImportService::targetBranchIds($user)
        );

        return redirect()->route('customer.import.preview', $token);
    }

    public function import_customer_preview(string $token)
    {
        $cached = CustomerImportService::getSession($token, (int) auth()->id());
        if (! $cached) {
            return redirect()
                ->route('customer.import')
                ->with('import_error', 'Import preview expired or not found. Please upload the file again.');
        }

        $branchIds = array_map('intval', $cached['branch_ids'] ?? []);

        return view('customer/importcustomer_preview', [
            'token' => $token,
            'file_name' => (string) ($cached['file_name'] ?? 'Import file'),
            'total_count' => (int) ($cached['total_count'] ?? 0),
            'valid_count' => (int) ($cached['valid_count'] ?? 0),
            'status' => (string) ($cached['status'] ?? 'pending'),
            'per_page' => 100,
            'branch_labels' => CustomerImportService::branchLabels($branchIds),
        ]);
    }

    public function import_customer_process(Request $request, string $token)
    {
        $cached = CustomerImportService::getSession($token, (int) auth()->id());
        if (! $cached) {
            return response()->json([
                'status' => false,
                'message' => 'Import preview expired. Please upload the file again.',
            ], 404);
        }

        return response()->json(CustomerImportService::processPreview($token));
    }

    public function import_customer_status(Request $request, string $token)
    {
        $cached = CustomerImportService::getSession($token, (int) auth()->id());
        if (! $cached) {
            return response()->json([
                'status' => false,
                'message' => 'Import preview expired. Please upload the file again.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'process_status' => (string) ($cached['status'] ?? 'pending'),
            'total_count' => (int) ($cached['total_count'] ?? 0),
            'valid_count' => (int) ($cached['valid_count'] ?? 0),
            'create_count' => (int) ($cached['create_count'] ?? 0),
            'update_count' => (int) ($cached['update_count'] ?? 0),
            'skip_count' => (int) ($cached['skip_count'] ?? 0),
            'processed_rows' => (int) ($cached['processed_rows'] ?? 0),
            'file_name' => (string) ($cached['file_name'] ?? ''),
            'error' => $cached['error'] ?? null,
        ]);
    }

    public function import_customer_rows(Request $request, string $token)
    {
        $cached = CustomerImportService::getSession($token, (int) auth()->id());
        if (! $cached) {
            return response()->json([
                'status' => false,
                'message' => 'Import preview expired. Please upload the file again.',
            ], 404);
        }

        $page = CustomerImportService::previewRowsPage(
            $token,
            (int) $request->query('page', 1),
            (int) $request->query('per_page', 100),
            (string) $request->query('action', 'create'),
            (string) $request->query('search', '')
        );

        return response()->json(array_merge(['status' => true], $page));
    }

    public function import_customer_confirm(Request $request, string $token)
    {
        @set_time_limit(120);

        $selection = [
            'select_all_creates' => in_array($request->input('select_all_creates'), [1, '1', true, 'true'], true),
            'select_all_updates' => in_array($request->input('select_all_updates'), [1, '1', true, 'true'], true),
            'deselected_create_rows' => json_decode((string) $request->input('deselected_create_rows', '[]'), true) ?: [],
            'selected_create_rows' => json_decode((string) $request->input('selected_create_rows', '[]'), true) ?: [],
            'deselected_update_rows' => json_decode((string) $request->input('deselected_update_rows', '[]'), true) ?: [],
            'selected_update_rows' => json_decode((string) $request->input('selected_update_rows', '[]'), true) ?: [],
            'file_offset' => (int) $request->input('file_offset', 0),
            'batch_size' => (int) $request->input('batch_size', 60),
        ];

        return response()->json(CustomerImportService::importSelected($token, auth()->user(), $selection));
    }
    public function edit_customer(Request $request)
    {
        return view('customer/editcustomer');
    }
    public function customer_report(Request $request)
    {
        return view('customer/customerreport');
    }
    public function customer_view($id)
    {
        return view('customer.view_customer', ['id' => $id]);
    }
}
