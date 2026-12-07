<?php

namespace App\Services;

use App\Models\SystemSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

class PolicyService
{
    public const CACHE_KEY = 'folio:system_settings_map';

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $memoizedMap = null;

    public static function flushCache(): void
    {
        self::$memoizedMap = null;
        Cache::forget(self::CACHE_KEY);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $map = $this->loadSettingsMap();

        if (array_key_exists($key, $map)) {
            return $map[$key];
        }

        $policyDefaults = (array) config('library.policies', []);
        if (array_key_exists($key, $policyDefaults)) {
            return $policyDefaults[$key];
        }

        $publicInfoDefaults = (array) config('library.public_info', []);
        if (array_key_exists($key, $publicInfoDefaults)) {
            return $publicInfoDefaults[$key];
        }

        return $default;
    }

    /**
     * All editable system setting keys mapped to their baseline default values.
     *
     * @return array<string, mixed>
     */
    public function allEditableDefaults(): array
    {
        return array_merge(
            (array) config('library.policies', []),
            (array) config('library.public_info', []),
        );
    }

    /**
     * Live institutional public profile (DB overrides merged with config defaults).
     *
     * @return array{library_name: string, tagline: string, opening_hours: string, contact_email: string, contact_phone: string, address: string}
     */
    public function publicInfo(): array
    {
        $defaults = (array) config('library.public_info', []);

        return [
            'library_name' => (string) $this->get('library_name', $defaults['library_name'] ?? 'Folio Library'),
            'tagline' => (string) $this->get('tagline', $defaults['tagline'] ?? ''),
            'opening_hours' => (string) $this->get('opening_hours', $defaults['opening_hours'] ?? ''),
            'contact_email' => (string) $this->get('contact_email', $defaults['contact_email'] ?? ''),
            'contact_phone' => (string) $this->get('contact_phone', $defaults['contact_phone'] ?? ''),
            'address' => (string) $this->get('address', $defaults['address'] ?? ''),
        ];
    }

    public function dueSoonReminderHours(): int
    {
        return max(1, (int) $this->get('due_soon_reminder_hours', 24));
    }

    public function holdExpiringReminderHours(): int
    {
        return max(1, (int) $this->get('hold_expiring_reminder_hours', 12));
    }

    public function allowsPublicRegistration(): bool
    {
        $raw = $this->get('allow_public_registration', true);

        if (is_bool($raw)) {
            return $raw;
        }

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSettingsMap(): array
    {
        if (self::$memoizedMap !== null) {
            return self::$memoizedMap;
        }

        /** @var array<string, mixed> $cached */
        $cached = Cache::remember(self::CACHE_KEY, now()->addMinutes(5), static function (): array {
            $result = [];

            foreach (SystemSetting::query()->get(['setting_key', 'setting_value']) as $setting) {
                if (is_array($setting->setting_value) && array_key_exists('value', $setting->setting_value)) {
                    $result[$setting->setting_key] = $setting->setting_value['value'];
                }
            }

            return $result;
        });

        self::$memoizedMap = $cached;

        return $cached;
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
