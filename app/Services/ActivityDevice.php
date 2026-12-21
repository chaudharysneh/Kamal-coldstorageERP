<?php

namespace App\Services;

use Illuminate\Http\Request;

class ActivityDevice
{
    public static function label(Request $request): ?string
    {
        $agent = strtolower($request->userAgent() ?? '');
        $platform = strtolower(trim($request->header('Sec-CH-UA-Platform', ''), '" '));
        $mobile = $request->header('Sec-CH-UA-Mobile') === '?1' || str_contains($agent, 'mobile');

        $device = match (true) {
            str_contains($agent, 'iphone') => 'iPhone',
            str_contains($agent, 'ipad'), str_contains($agent, 'macintosh') && $mobile => 'iPad',
            str_contains($agent, 'ipod') => 'iPod',
            str_contains($agent, 'windows phone') => 'Windows Phone',
            $platform === 'android', str_contains($agent, 'android') => $mobile ? 'Android phone' : 'Android tablet',
            $platform === 'ios' => 'iOS device',
            $platform === 'windows', str_contains($agent, 'windows') => 'Windows PC',
            $platform === 'macos', str_contains($agent, 'macintosh') => 'Mac',
            $platform === 'chrome os', str_contains($agent, 'cros') => 'Chromebook',
            $platform === 'linux', str_contains($agent, 'linux') => 'Linux PC',
            $mobile => 'Mobile device',
            default => null,
        };

        $browser = match (true) {
            (bool) preg_match('~(?:edg|edga|edgios|edge)/~', $agent) => 'Edge',
            (bool) preg_match('~(?:opr|opios|opera)/~', $agent) => 'Opera',
            str_contains($agent, 'samsungbrowser/') => 'Samsung Internet',
            (bool) preg_match('~(?:firefox|fxios)/~', $agent) => 'Firefox',
            str_contains($agent, '; wv)') => 'Android WebView',
            (bool) preg_match('~(?:chrome|crios|chromium)/~', $agent) => 'Chrome',
            str_contains($agent, 'safari/') => 'Safari',
            default => null,
        };

        return $device || $browser ? implode(' · ', array_filter([$device, $browser])) : null;
    }
}
