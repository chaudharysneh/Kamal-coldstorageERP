<?php

namespace App\Http\Middleware;

use App\Services\AdminActivitySessionName;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminSessionName
{
    public function handle(Request $request, Closure $next): Response
    {
        $webUser = $request->hasSession() ? auth('web')->user() : null;
        if ($webUser?->role === 'admin' && !$request->is('api/*')) {
            $name = $request->session()->get('admin_activity_session_name');
            $remembered = AdminActivitySessionName::remembered($request, $webUser);
            if ($name !== null && $remembered === null) {
                AdminActivitySessionName::remember($webUser, $name);
            } elseif ($name === null && $remembered !== null) {
                $request->session()->put('admin_activity_session_name', $remembered);
                if ($tokenHash = $request->session()->get('admin_activity_token_hash')) {
                    DB::table('admin_activity_tokens')->where('token_hash', $tokenHash)
                        ->where('user_id', $webUser->id)->where('session_name', '')
                        ->where('expires_at', '>', now())->update(['session_name' => $remembered]);
                }
            }
        }

        if ($request->routeIs('activity-session.*', 'logout')) {
            return $next($request);
        }

        $missingName = $webUser?->role === 'admin' && !$request->session()->has('admin_activity_session_name');
        if (!$missingName && $request->is('api/*') && $request->bearerToken()) {
            $missingName = DB::table('admin_activity_tokens')
                ->where('token_hash', hash('sha256', $request->bearerToken()))
                ->where('session_name', '')->where('expires_at', '>', now())->exists();
        }

        if (!$missingName) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Name this login session to continue.',
                'redirect' => route('activity-session.show'),
            ], 403);
        }

        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('activity-session.show');
    }
}
