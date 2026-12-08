<?php

namespace Database\Seeders;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\MembershipStatus;
use App\Enums\RoleSlug;
use App\Enums\UserStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Publisher;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database idempotently.
     */
    public function run(): void
    {
        // 1. Seed Roles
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

        // 2. Seed Permissions and attach to Roles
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

        // 3. Seed Demo Accounts (strictly restricted to local & testing environments)
        $adminUser = null;
        if (app()->environment(['local', 'testing'])) {
            $adminUser = User::updateOrCreate(
                ['email' => 'admin@library.local'],
                [
                    'role_id' => $roleModels[RoleSlug::Admin->value]->id,
                    'name' => 'System Administrator',
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                ]
            );

            User::updateOrCreate(
                ['email' => 'librarian@library.local'],
                [
                    'role_id' => $roleModels[RoleSlug::Librarian->value]->id,
                    'name' => 'Head Librarian',
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                ]
            );

            $memberUser = User::updateOrCreate(
                ['email' => 'member@library.local'],
                [
                    'role_id' => $roleModels[RoleSlug::Member->value]->id,
                    'name' => 'Juan Dela Cruz',
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                ]
            );

            Member::updateOrCreate(
                ['user_id' => $memberUser->id],
                [
                    'member_number' => 'MBR-2026-0001',
                    'student_id' => 'STU-2026-00001',
                    'first_name' => 'Juan',
                    'last_name' => 'Dela Cruz',
                    'contact_number' => '+63 917 123 4567',
                    'address' => 'Manila, Philippines',
                    'course' => 'BS Information Technology',
                    'year_level' => '3rd Year',
                    'membership_status' => MembershipStatus::Active,
                    'registered_at' => now(),
                ]
            );
        }

        // 4. Seed System Settings from config('library.policies')
        foreach (config('library.policies', []) as $key => $value) {
            SystemSetting::updateOrCreate(
                ['setting_key' => $key],
                [
                    'setting_value' => ['value' => $value],
                    'description' => 'Institutional circulation policy: '.str_replace('_', ' ', $key),
                    'updated_by' => $adminUser?->id,
                ]
            );
        }

        // 5. Seed Sample Catalog & Physical Copies
        $csCategory = Category::updateOrCreate(
            ['name' => 'Computer Science & Software Engineering'],
            ['description' => 'Books covering software architecture, algorithms, databases, and programming.']
        );

        $dbCategory = Category::updateOrCreate(
            ['name' => 'Database Systems'],
            ['description' => 'Relational database design, SQL optimization, and distributed data systems.']
        );

        $publisher = Publisher::updateOrCreate(
            ['name' => 'Addison-Wesley Professional'],
            [
                'address' => 'Boston, MA',
                'contact_number' => '+1-800-824-7799',
                'email' => 'info@awprofessional.example.com',
            ]
        );

        $authorMartin = Author::updateOrCreate(
            ['name' => 'Robert C. Martin'],
            ['biography' => 'Software engineer and author of Clean Code and Clean Architecture.']
        );

        $authorFowler = Author::updateOrCreate(
            ['name' => 'Martin Fowler'],
            ['biography' => 'Author and speaker on software architecture and enterprise patterns.']
        );

        $bookCleanArch = Book::updateOrCreate(
            ['isbn' => '9780134494166'],
            [
                'title' => 'Clean Architecture: A Craftsman\'s Guide to Software Structure and Design',
                'description' => 'Practical software architecture rules and design principles.',
                'category_id' => $csCategory->id,
                'publisher_id' => $publisher->id,
                'publication_year' => 2017,
                'edition' => '1st Edition',
                'language' => 'English',
            ]
        );
        $bookCleanArch->authors()->sync([$authorMartin->id]);

        $bookRefactoring = Book::updateOrCreate(
            ['isbn' => '9780134757599'],
            [
                'title' => 'Refactoring: Improving the Design of Existing Code',
                'description' => 'Guide to refactoring software systems safely and systematically.',
                'category_id' => $dbCategory->id,
                'publisher_id' => $publisher->id,
                'publication_year' => 2018,
                'edition' => '2nd Edition',
                'language' => 'English',
            ]
        );
        $bookRefactoring->authors()->sync([$authorFowler->id]);

        foreach (['ACC-2026-0001' => 'BC-89000001', 'ACC-2026-0002' => 'BC-89000002', 'ACC-2026-0003' => 'BC-89000003'] as $accession => $barcode) {
            BookCopy::updateOrCreate(
                ['accession_number' => $accession],
                [
                    'book_id' => $bookCleanArch->id,
                    'barcode' => $barcode,
                    'condition' => CopyCondition::New,
                    'status' => CopyStatus::Available,
                    'acquired_at' => now()->toDateString(),
                ]
            );
        }

        foreach (['ACC-2026-0004' => 'BC-89000004', 'ACC-2026-0005' => 'BC-89000005'] as $accession => $barcode) {
            BookCopy::updateOrCreate(
                ['accession_number' => $accession],
                [
                    'book_id' => $bookRefactoring->id,
                    'barcode' => $barcode,
                    'condition' => CopyCondition::Good,
                    'status' => CopyStatus::Available,
                    'acquired_at' => now()->toDateString(),
                ]
            );
        }
    }
}
