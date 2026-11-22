<?php

namespace App\Services;

use App\Models\SystemSetting;
use Carbon\CarbonInterface;

class PolicyService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $setting = SystemSetting::query()->where('setting_key', $key)->first();

        if ($setting && is_array($setting->setting_value) && array_key_exists('value', $setting->setting_value)) {
            return $setting->setting_value['value'];
        }

        return config("library.policies.{$key}", $default);
    }

    public function maxActiveLoans(): int
    {
        return (int) $this->get('max_active_loans', 3);
    }

    public function loanDurationDays(): int
    {
        return (int) $this->get('loan_duration_days', 7);
    }

    public function maxRenewals(): int
    {
        return (int) $this->get('max_renewals', 1);
    }

    public function renewalDurationDays(): int
    {
        return (int) $this->get('renewal_duration_days', 7);
    }

    public function dailyFineRate(): string
    {
        return number_format((float) $this->get('daily_fine_rate', '10.00'), 2, '.', '');
    }

    public function fineGracePeriodDays(): int
    {
        return (int) $this->get('fine_grace_period_days', 0);
    }

    public function maxUnpaidFineThreshold(): string
    {
        return number_format((float) $this->get('max_unpaid_fine_threshold', '0.00'), 2, '.', '');
    }

    public function reservationHoldHours(): int
    {
        return (int) $this->get('reservation_hold_hours', 48);
    }

    public function maxActiveReservations(): int
    {
        return (int) $this->get('max_active_reservations', 3);
    }

    /**
     * Calculate overdue fine using integer cents to avoid floating-point drift.
     */
    public function calculateOverdueFine(CarbonInterface $dueDate, CarbonInterface $returnDate): string
    {
        $dueDay = $dueDate->copy()->startOfDay();
        $returnDay = $returnDate->copy()->startOfDay();

        if ($returnDay->lessThanOrEqualTo($dueDay)) {
            return '0.00';
        }

        $overdueDays = (int) $dueDay->diffInDays($returnDay);

        if ($overdueDays <= $this->fineGracePeriodDays()) {
            return '0.00';
        }

        $dailyRateCents = (int) round(((float) $this->dailyFineRate()) * 100);
        $totalCents = $overdueDays * $dailyRateCents;

        return number_format($totalCents / 100, 2, '.', '');
    }
}
