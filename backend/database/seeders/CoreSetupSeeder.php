<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class CoreSetupSeeder extends Seeder
{
    /**
     * Seed only core RBAC roles, permissions, and institutional baseline settings
     * (no sample/demo user accounts or demo books).
     */
    public function run(): void
    {
        $roleModels = [];
        foreach (config('library.roles', []) as $slug => $roleData) {
            $roleModels[$slug] = Role::updateOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                ]
            );
        }

        $rolePermissionsMap = [
            RoleSlug::Admin->value => [],
            RoleSlug::Librarian->value => [],
            RoleSlug::Member->value => [],
        ];

        foreach (config('library.permissions', []) as $permData) {
            $permission = Permission::updateOrCreate(
                ['slug' => $permData['slug']],
                [
                    'name' => $permData['name'],
                    'module' => $permData['module'],
                ]
            );

            foreach ($permData['roles'] as $assignedRoleSlug) {
                $rolePermissionsMap[$assignedRoleSlug][] = $permission->id;
            }
        }

        foreach ($rolePermissionsMap as $roleSlug => $permissionIds) {
            if (isset($roleModels[$roleSlug])) {
                $roleModels[$roleSlug]->permissions()->sync($permissionIds);
            }
        }

        foreach (config('library.policies', []) as $key => $value) {
            SystemSetting::updateOrCreate(
                ['setting_key' => $key],
                [
                    'setting_value' => ['value' => $value],
                    'description' => 'Institutional circulation policy: '.str_replace('_', ' ', $key),
                ]
            );
        }
    }
}
