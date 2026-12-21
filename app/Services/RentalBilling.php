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
        $calendar = in_array($period, ['month', 'year'], true);
        try {
            $seconds = $start && $end
                ? ($until = Carbon::parse($end))->getTimestamp() - ($from = Carbon::parse($start))->getTimestamp()
                : -1;
        } catch (\Exception $exception) {
            $seconds = -1;
        }
        if ($seconds < 0 || (!$calendar && $seconds === 0) || !isset(self::MINUTES[$period])) {
            throw ValidationException::withMessages(['rent_end_at' => 'Select a valid rental period and an end date after the start.']);
        }

        if ($calendar) {
            // Count both dates. Anchor each anniversary to the original start.
            $from->startOfDay();
            $until->startOfDay()->addDay();
            $stride = $period === 'year' ? 12 : 1;
            $months = ($until->year - $from->year) * 12 + $until->month - $from->month;
            $whole = intdiv($months, $stride);
            $boundary = static function (int $count) use ($from, $stride) {
                $date = $from->copy()->addMonthsNoOverflow($count * $stride);
                return $date->day === $from->day ? $date : $date->addDay();
            };
            if ($boundary($whole)->gt($until)) {
                --$whole;
            }
            $extraDays = $boundary($whole)->diff($until)->days;
            if ($mode === 'full') {
                return $whole + ($extraDays > 0 ? 1 : 0);
            }
            return $whole + $extraDays / (self::MINUTES[$period] / 1440);
        }

        $duration = $seconds / (60 * self::MINUTES[$period]);

        return $mode === 'full' ? ceil($duration) : $duration;
    }
}
