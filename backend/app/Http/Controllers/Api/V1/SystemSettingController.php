<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateSystemSettingsRequest;
use App\Models\SystemSetting;
use App\Services\AuditLogService;
use App\Services\PolicyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SystemSettingController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SystemSetting::query()->orderBy('setting_key')->get(),
        ]);
    }

    public function update(UpdateSystemSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($validated, $request): array {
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
                $beforeSnapshot[$key] = $existing->get($key)?->setting_value['value'] ?? config("library.policies.{$key}");

                $setting = SystemSetting::updateOrCreate(
                    ['setting_key' => $key],
                    [
                        'setting_value' => ['value' => $item['value']],
                        'updated_by' => $request->user()?->id,
                    ]
                );

                $afterSnapshot[$key] = $item['value'];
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
}
