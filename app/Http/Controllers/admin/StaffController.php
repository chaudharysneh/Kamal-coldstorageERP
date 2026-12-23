<?php

namespace App\Http\Controllers\admin;

use App\Models\Module;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class StaffController extends Controller
{
    private function getStaffLimitState(): array
    {
        $authUser = auth()->user();
        $selectedSubAdminId = session('selectedSubAdminId');
        $branchId = !empty($selectedSubAdminId)
            ? (int) $selectedSubAdminId
            : (($authUser && $authUser->role === 'staff' && $authUser->branch_id) ? (int) $authUser->branch_id : (int) ($authUser->id ?? 0));

        $branchUser = $branchId ? User::find($branchId) : $authUser;
        $plan = $branchUser ? $branchUser->getActivePlan() : ($authUser ? $authUser->getActivePlan() : null);
        $userLimit = ($plan && !is_null($plan->user_limit)) ? (int) $plan->user_limit : null;

        $currentStaffCount = $branchId
            ? User::where('branch_id', $branchId)
                ->whereIn('role', ['staff', 'hr'])
                ->where('isDeleted', 0)
                ->count()
            : 0;

        $limitReached = !is_null($userLimit) && $currentStaffCount >= $userLimit;

        return [
            'staffLimitReached' => $limitReached,
            'staffUserLimit' => $userLimit,
            'currentStaffCount' => $currentStaffCount,
        ];
    }

    public function staff_list(Request $request)
    {
        return view('staff/stafflist', $this->getStaffLimitState());
    }
    public function add_staff(Request $request)
    {
        $limitState = $this->getStaffLimitState();
        if ($limitState['staffLimitReached']) {
            return redirect()
                ->route('staff.list')
                ->with('error', 'Staff limit reached. Your current plan allows a maximum of ' . $limitState['staffUserLimit'] . ' staff members.');
        }

        $modules = Module::visible()->orderBy('id')->get();
        return view('staff/addstaff', compact('modules'));
    }
    public function edit_staff(Request $request)
    {
        return view('staff/editstaff');
    }
    public function staff_report(Request $request)
    {
        return view('staff/staffreport');
    }
    public function staff_view($id)
    {
        return view('staff.view_staff', ['id' => $id]);
    }
}
