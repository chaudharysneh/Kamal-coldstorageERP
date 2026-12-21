const rentalMinutes = @json(\App\Services\RentalBilling::MINUTES);
const rentalFullPeriods = @json(($rentalMode ?? $setting->rental_billing_mode ?? 'utilised') === 'full');

function rentalPeriods(start, end, period) {
    const duration = end.diff(start) / (60000 * rentalMinutes[period]);
    return rentalFullPeriods ? Math.ceil(duration) : duration;
}
