<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateSystemSettingsRequest;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\SystemTestEmailNotification;
use App\Services\AuditLogService;
use App\Services\PolicyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SystemSettingController extends Controller
{
    public function __construct(
        public AuditLogService $auditLogService,
        public PolicyService $policyService,
    ) {}

    public function index(): JsonResponse
    {
        $existing = SystemSetting::query()->get()->keyBy('setting_key');
        $defaults = $this->policyService->allEditableDefaults();

        $merged = [];
        foreach ($defaults as $key => $defaultValue) {
            $record = $existing->get($key);
            $merged[] = [
                'id' => $record?->id,
                'setting_key' => $key,
                'setting_value' => [
                    'value' => $record !== null && is_array($record->setting_value) && array_key_exists('value', $record->setting_value)
                        ? $record->setting_value['value']
                        : $defaultValue,
                ],
                'default_value' => $defaultValue,
                'description' => $record?->description ?? 'Institutional setting: '.str_replace('_', ' ', $key),
                'updated_at' => $record?->updated_at?->toIso8601String(),
            ];
        }

        return response()->json([
            'data' => $merged,
            'meta' => [
                'mail_mailer' => (string) config('mail.default', 'log'),
                'mail_from_address' => (string) config('mail.from.address', ''),
                'mail_from_name' => (string) config('mail.from.name', 'Folio'),
            ],
        ]);
    }

    public function update(UpdateSystemSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $defaults = $this->policyService->allEditableDefaults();

        $updated = DB::transaction(function () use ($validated, $request, $defaults): array {
            $keys = array_column($validated['settings'], 'setting_key');
            $existing = SystemSetting::query()
                ->whereIn('setting_key', $keys)
                ->get()
                ->keyBy('setting_key');

            $beforeSnapshot = [];
            $afterSnapshot = [];
            $records = [];

            foreach ($validated['settings'] as $item) {
                $key = $item['setting_key'];
                $normalizedValue = $this->normalizeValue($key, $item['value']);
                $beforeSnapshot[$key] = $existing->get($key)?->setting_value['value'] ?? ($defaults[$key] ?? null);

                $setting = SystemSetting::updateOrCreate(
                    ['setting_key' => $key],
                    [
                        'setting_value' => ['value' => $normalizedValue],
                        'description' => $existing->get($key)?->description ?? 'Institutional setting: '.str_replace('_', ' ', $key),
                        'updated_by' => $request->user()?->id,
                    ]
                );

                $afterSnapshot[$key] = $normalizedValue;
                $records[] = $setting;
            }

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'system_settings.updated',
                subjectType: SystemSetting::class,
                before: $beforeSnapshot,
                after: $afterSnapshot,
            );

            DB::afterCommit(static fn () => PolicyService::flushCache());

            return $records;
        });

        PolicyService::flushCache();

        return response()->json(['data' => $updated]);
    }

    public function resetDefaults(Request $request): JsonResponse
    {
        $defaults = $this->policyService->allEditableDefaults();

        DB::transaction(function () use ($request, $defaults): void {
            $existing = SystemSetting::query()->get()->keyBy('setting_key');
            $beforeSnapshot = [];

            foreach ($defaults as $key => $defaultValue) {
                $beforeSnapshot[$key] = $existing->get($key)?->setting_value['value'] ?? $defaultValue;

                SystemSetting::updateOrCreate(
                    ['setting_key' => $key],
                    [
                        'setting_value' => ['value' => $defaultValue],
                        'description' => $existing->get($key)?->description ?? 'Institutional setting: '.str_replace('_', ' ', $key),
                        'updated_by' => $request->user()?->id,
                    ]
                );
            }

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'system_settings.reset_defaults',
                subjectType: SystemSetting::class,
                before: $beforeSnapshot,
                after: $defaults,
            );

            DB::afterCommit(static fn () => PolicyService::flushCache());
        });

        PolicyService::flushCache();

        return $this->index();
    }

    public function sendTestEmail(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'recipient_email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $recipient = strtolower(trim((string) ($validated['recipient_email'] ?? ''))) ?: $actor->email;
        $mailer = (string) config('mail.default', 'log');

        Notification::route('mail', $recipient)
            ->notifyNow(new SystemTestEmailNotification($actor->name, $mailer));

        $this->auditLogService->record(
            actor: $actor,
            action: 'system_settings.test_email_sent',
            subjectType: SystemSetting::class,
            after: [
                'recipient_email' => $recipient,
                'mail_mailer' => $mailer,
            ],
        );

        return response()->json([
            'message' => "Diagnostic test email sent to {$recipient} via ".strtoupper($mailer).'.',
            'data' => [
                'recipient_email' => $recipient,
                'mail_mailer' => $mailer,
            ],
        ]);
    }

    public function history(): JsonResponse
    {
        $logs = AuditLog::query()
            ->with('actor:id,name,email')
            ->whereIn('action', [
                'system_settings.updated',
                'system_settings.reset_defaults',
                'system_settings.test_email_sent',
            ])
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actor' => $log->actor ? [
                    'id' => $log->actor->id,
                    'name' => $log->actor->name,
                    'email' => $log->actor->email,
                ] : null,
                'before_data' => $log->before_data,
                'after_data' => $log->after_data,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $logs]);
    }

    private function normalizeValue(string $key, mixed $value): mixed
    {
        if ($key === 'allow_public_registration') {
            return is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        if (in_array($key, [
            'max_active_loans',
            'loan_duration_days',
            'renewal_duration_days',
            'max_renewals',
            'grace_period_days',
            'max_active_reservations',
            'reservation_hold_hours',
            'due_soon_reminder_hours',
            'hold_expiring_reminder_hours',
        ], true)) {
            return (int) $value;
        }

        if (in_array($key, ['overdue_fine_per_day', 'max_unpaid_fine_threshold'], true)) {
            return number_format((float) $value, 2, '.', '');
        }

        if ($key === 'currency_code' && is_string($value)) {
            return strtoupper(trim($value));
        }

        if ($value === null && in_array($key, ['tagline', 'contact_phone'], true)) {
            return '';
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }
}
