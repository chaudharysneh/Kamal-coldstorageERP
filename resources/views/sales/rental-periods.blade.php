const rentalMinutes = @json(\App\Services\RentalBilling::MINUTES);
const rentalFullPeriods = @json(($rentalMode ?? $setting->rental_billing_mode ?? 'utilised') === 'full');

function rentalBoundary(start, count, period) {
    const date = start.clone().add(count, period);
    // Missing anniversaries (e.g. February 31) end on the last available day.
    return date.date() === start.date() ? date : date.add(1, 'day');
}

function rentalEnd(start, count, period) {
    if (period !== 'month' && period !== 'year') {
        return start.clone().add(Math.round(count * rentalMinutes[period]), 'minutes');
    }
    const whole = Math.floor(count);
    const days = Math.round((count - whole) * rentalMinutes[period] / 1440);
    return rentalBoundary(start, whole, period).add(days - 1, 'days');
}

function rentalPeriods(start, end, period) {
    if (period === 'month' || period === 'year') {
        const from = start.clone().startOf('day');
        const until = end.clone().startOf('day').add(1, 'day');
        const months = (until.year() - from.year()) * 12 + until.month() - from.month();
        let whole = Math.floor(months / (period === 'year' ? 12 : 1));
        if (rentalBoundary(from, whole, period).isAfter(until)) whole--;
        const days = until.diff(rentalBoundary(from, whole, period), 'days');
        return whole + (rentalFullPeriods ? Number(days > 0) : days * 1440 / rentalMinutes[period]);
    }
    const duration = end.diff(start) / (60000 * rentalMinutes[period]);
    return rentalFullPeriods ? Math.ceil(duration) : duration;
}
