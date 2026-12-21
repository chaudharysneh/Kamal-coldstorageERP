<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

final class RentalBilling
{
    public const MINUTES = [
        'hour' => 60, 'day' => 1440, 'week' => 10080, 'month' => 43200, 'year' => 525600,
    ];

    public static function periods($start, $end, string $period, string $mode): float
    {
        try {
            $seconds = $start && $end
                ? Carbon::parse($end)->getTimestamp() - Carbon::parse($start)->getTimestamp()
                : 0;
        } catch (\Exception $exception) {
            $seconds = 0;
        }
        if ($seconds <= 0 || !isset(self::MINUTES[$period])) {
            throw ValidationException::withMessages(['rent_end_at' => 'Select a valid rental period and an end date after the start.']);
        }

        $duration = $seconds / (60 * self::MINUTES[$period]);

        return $mode === 'full' ? ceil($duration) : $duration;
    }
}
