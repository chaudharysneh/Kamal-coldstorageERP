<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class AdminActivitySessionName
{
    public static function remembered(Request $request, User $user): ?string
    {
        return $request->cookie(self::cookieName($user));
    }

    public static function remember(User $user, string $name): void
    {
        Cookie::queue(Cookie::forever(self::cookieName($user), $name));
    }

    private static function cookieName(User $user): string
    {
        return 'admin_activity_name_' . $user->id;
    }
}
