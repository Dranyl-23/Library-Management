<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function __construct(public AuditLogService $auditLogService) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SystemSetting::query()->orderBy('setting_key')->get(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.setting_key' => ['required', 'string', 'max:100'],
            'settings.*.value' => ['required'],
        ]);

        $updated = [];
        foreach ($validated['settings'] as $item) {
            $setting = SystemSetting::updateOrCreate(
                ['setting_key' => $item['setting_key']],
                [
                    'setting_value' => ['value' => $item['value']],
                    'updated_by' => $request->user()?->id,
                ]
            );
            $updated[] = $setting;
        }

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'system_settings.updated',
            subjectType: SystemSetting::class,
            after: ['count' => count($updated)],
        );

        return response()->json(['data' => $updated]);
    }
}
