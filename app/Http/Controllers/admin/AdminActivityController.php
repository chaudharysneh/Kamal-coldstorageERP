<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Services\AdminActivitySessionName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->role === 'admin', 403);
        $filters = $request->validate([
            'branch' => 'nullable|integer|min:1',
            'session' => 'nullable|string|max:80',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d',
        ]);

        $query = DB::table('admin_activity_logs as activity')->where('activity.user_id', $user->id);
        $sessions = (clone $query)->distinct()->orderBy('session_name')->pluck('session_name');
        $branches = (clone $query)->leftJoin('users as branch', 'branch.id', '=', 'activity.branch_id')
            ->whereNotNull('activity.branch_id')->distinct()->orderBy('branch.name')
            ->get(['activity.branch_id', 'branch.name']);
        $activities = $query->leftJoin('users as branch', 'branch.id', '=', 'activity.branch_id')
            ->when($filters['branch'] ?? null, fn ($query, $branch) => $query->where('activity.branch_id', $branch))
            ->when($filters['session'] ?? null, fn ($query, $session) => $query->where('activity.session_name', $session))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('activity.created_at', '>=', $from . ' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('activity.created_at', '<=', $to . ' 23:59:59'))
            ->orderByDesc('activity.created_at')->orderByDesc('activity.id')
            ->paginate(25, ['activity.*', 'branch.name as branch_name'])->withQueryString();

        return view('admin-activity.index', compact('activities', 'sessions', 'branches', 'filters'));
    }

    public function showSession(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        if ($request->session()->has('admin_activity_session_name')) {
            return redirect()->to($request->session()->pull('url.intended', route('auth.dashboard')));
        }

        return view('admin-activity.session');
    }

    public function updateSession(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->role === 'admin', 403);
        if ($request->session()->has('admin_activity_session_name')) {
            $redirect = redirect()->to($request->session()->pull('url.intended', route('auth.dashboard')));
            return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
        }
        $data = $request->validate([
            'session_name' => 'required|string|max:80',
            'session_password' => 'required|string|min:1|max:80',
        ]);
        $name = trim($data['session_name']);
        $pwKey = 'admin_activity_session_pw_' . $user->id . '_' . md5(strtolower($name));
        $existingHash = Cache::get($pwKey);
        if ($existingHash) {
            if (!Hash::check($data['session_password'], $existingHash)) {
                $msg = 'Incorrect password for this session name.';
                return $request->expectsJson()
                    ? response()->json(['message' => $msg, 'errors' => ['session_password' => [$msg]]], 422)
                    : back()->withErrors(['session_password' => $msg])->withInput();
            }
        } else {
            Cache::forever($pwKey, Hash::make($data['session_password']));
        }
        $tokenHash = $request->session()->get('admin_activity_token_hash');
        $token = $request->bearerToken();
        $tokenUser = !$tokenHash && $token ? auth('api')->user() : null;
        if ($tokenUser && (int) $tokenUser->id === (int) $user->id) {
            $tokenHash = hash('sha256', $token);
            DB::table('admin_activity_tokens')->insertOrIgnore([
                'token_hash' => $tokenHash,
                'user_id' => $user->id,
                'session_name' => '',
                'expires_at' => $tokenUser->token()->expires_at ?? now()->addDays(30),
            ]);
        }

        if ($tokenHash) {
            $mapping = DB::table('admin_activity_tokens')->where('token_hash', $tokenHash)->where('user_id', $user->id);
            (clone $mapping)->where('session_name', '')->update(['session_name' => $name]);
            $name = $mapping->value('session_name') ?? $name;
        }
        $request->session()->put('admin_activity_session_name', $name);
        AdminActivitySessionName::remember($user, $name);

        $redirect = redirect()->to($request->session()->pull('url.intended', route('auth.dashboard')));

        return $request->expectsJson() ? response()->json(['redirect' => $redirect->getTargetUrl()]) : $redirect;
    }
}
