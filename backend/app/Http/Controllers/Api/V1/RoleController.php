<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleSlug;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    private const PROTECTED_ADMIN_PERMISSIONS = [
        'users.view',
        'users.manage',
        'roles.manage',
        'settings.manage',
        'audit_logs.view',
    ];

    public function __construct(public AuditLogService $auditLogService) {}

    public function permissions(): JsonResponse
    {
        return response()->json([
            'data' => Permission::query()->orderBy('module')->orderBy('slug')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:roles,name'],
            'slug' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9_\-]+$/', 'unique:roles,slug'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = $validated['slug'] ?? Str::substr(Str::slug($validated['name'], '_'), 0, 50);
        if ($slug === '' || ! preg_match('/^[a-z0-9_\-]+$/', $slug)) {
            throw new DomainException(
                message: 'Role name must include at least one letter or number to generate a valid slug.',
                errorCode: 'INVALID_ROLE_SLUG',
                statusCode: 422,
            );
        }

        if (Role::where('slug', $slug)->exists()) {
            throw new DomainException(
                message: "A role with slug [{$slug}] already exists.",
                errorCode: 'ROLE_SLUG_EXISTS',
                statusCode: 422,
            );
        }

        $role = DB::transaction(function () use ($validated, $slug, $request): Role {
            $role = Role::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
            ]);

            if (! empty($validated['permission_ids'])) {
                $role->permissions()->sync($validated['permission_ids']);
            }

            $role->load('permissions');

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'role.created',
                subjectType: Role::class,
                subjectId: $role->id,
                after: [
                    'role' => $role->only(['id', 'name', 'slug', 'description']),
                    'permissions' => $role->permissions->pluck('slug')->values()->all(),
                ],
            );

            return $role;
        });

        return response()->json(['data' => $role], 201);
    }

    public function updatePermissions(Request $request, Role $role): JsonResponse
    {
        $validated = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $updated = DB::transaction(function () use ($role, $validated, $request): Role {
            $role->load('permissions');
            $beforeSlugs = $role->permissions->pluck('slug')->sort()->values()->all();

            $targetPermissionIds = array_values(array_unique(array_map('intval', $validated['permission_ids'])));

            if ($role->slug === RoleSlug::Admin->value) {
                $protectedIds = Permission::query()
                    ->whereIn('slug', self::PROTECTED_ADMIN_PERMISSIONS)
                    ->pluck('id')
                    ->all();

                $missingProtected = array_diff($protectedIds, $targetPermissionIds);
                if (! empty($missingProtected)) {
                    throw new DomainException(
                        message: 'Core governance permissions cannot be removed from the Administrator role.',
                        errorCode: 'PROTECTED_ADMIN_PERMISSIONS',
                        statusCode: 422,
                    );
                }
            }

            $role->permissions()->sync($targetPermissionIds);
            $role->load('permissions');
            $afterSlugs = $role->permissions->pluck('slug')->sort()->values()->all();

            $this->auditLogService->record(
                actor: $request->user(),
                action: 'role.permissions_updated',
                subjectType: Role::class,
                subjectId: $role->id,
                before: ['role' => $role->slug, 'permissions' => $beforeSlugs],
                after: ['role' => $role->slug, 'permissions' => $afterSlugs],
            );

            return $role;
        });

        return response()->json(['data' => $updated]);
    }
}
