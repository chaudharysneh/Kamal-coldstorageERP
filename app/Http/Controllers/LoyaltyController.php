<?php

namespace App\Http\Controllers;

use App\Models\LoyaltySetting;
use App\Models\User;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class LoyaltyController extends Controller
{
    public function index(Request $request)
    {
        $branchId = $this->branchId($request);
        $row = LoyaltyService::forBranch($branchId);

        return view('settings.loyalty', [
            'loyalty' => $row,
            'config' => LoyaltyService::publicConfig($branchId),
        ]);
    }

    public function save(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'is_enabled' => 'nullable',
            'earn_amount' => 'required|numeric|min:0.01',
            'min_invoice_amount' => 'nullable|numeric|min:0',
            'expiry_enabled' => 'nullable',
            'expiry_days' => 'nullable|integer|min:1|max:3650',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $branchId = $this->branchId($request);
        $row = LoyaltyService::forBranch($branchId);
        $row->is_enabled = $this->toBool($request->input('is_enabled'));
        $row->earn_amount = (float) $request->earn_amount;
        $row->min_invoice_amount = $request->filled('min_invoice_amount') ? (float) $request->min_invoice_amount : null;
        $row->expiry_enabled = $this->toBool($request->input('expiry_enabled'));
        $row->expiry_days = $row->expiry_enabled && $request->filled('expiry_days') ? (int) $request->expiry_days : null;
        $row->redeem_value = 1;
        $row->min_redeem_points = 1;
        $row->max_redeem_percent = null;
        $row->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Loyalty points settings saved.',
                'data' => LoyaltyService::publicConfig($branchId),
            ]);
        }

        return back()->with('success', 'Loyalty points settings saved.');
    }

    public function config(Request $request)
    {
        $branchId = $this->branchId($request);

        return response()->json([
            'status' => true,
            'data' => LoyaltyService::publicConfig($branchId),
        ]);
    }

    public function balance(Request $request, $customerId)
    {
        $customerId = (int) $customerId;
        if ($customerId <= 0) {
            return response()->json(['status' => false, 'balance' => 0], 422);
        }

        $customer = User::where('id', $customerId)->where('role', 'customer')->first();
        if (! $customer) {
            return response()->json(['status' => false, 'balance' => 0], 404);
        }

        $branchId = $this->branchId($request);
        $exclude = $request->filled('exclude_order_id') ? (int) $request->exclude_order_id : null;

        return response()->json([
            'status' => true,
            'customer_id' => $customerId,
            'balance' => LoyaltyService::customerBalance($branchId, $customerId, $exclude),
            'config' => LoyaltyService::publicConfig($branchId),
        ]);
    }

    private function toBool($value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
    }

    private function branchId(Request $request): int
    {
        $user = Auth::guard('api')->user() ?? Auth::user();
        $role = strtolower((string) ($user->role ?? ''));
        $selected = $request->input('selectedSubAdminId') ?: $request->query('selectedSubAdminId') ?: session('selectedSubAdminId');

        return match ($role) {
            'sub-admin' => (int) $user->id,
            'admin' => (int) ($selected ?: $user->branch_id ?: $user->id),
            default => (int) ($user->branch_id ?? $user->id),
        };
    }
}
