<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Institutional Circulation & Financial Policies (Baseline Defaults)
    |--------------------------------------------------------------------------
    |
    | These baseline policies seed the `system_settings` table and serve as
    | fallback defaults when a setting is not overridden in the database.
    | All monetary values are stored and calculated as DECIMAL(10,2).
    |
    */

    'policies' => [
        'max_active_loans' => (int) env('LIBRARY_MAX_ACTIVE_LOANS', 3),
        'loan_duration_days' => (int) env('LIBRARY_LOAN_DURATION_DAYS', 7),
        'max_renewals' => (int) env('LIBRARY_MAX_RENEWALS', 1),
        'renewal_duration_days' => (int) env('LIBRARY_RENEWAL_DURATION_DAYS', 7),
        'daily_fine_rate' => (string) env('LIBRARY_DAILY_FINE_RATE', '10.00'),
        'fine_grace_period_days' => (int) env('LIBRARY_FINE_GRACE_PERIOD_DAYS', 0),
        'max_unpaid_fine_threshold' => (string) env('LIBRARY_MAX_UNPAID_FINE_THRESHOLD', '0.00'),
        'reservation_hold_hours' => (int) env('LIBRARY_RESERVATION_HOLD_HOURS', 48),
        'max_active_reservations' => (int) env('LIBRARY_MAX_ACTIVE_RESERVATIONS', 3),
        'due_soon_reminder_hours' => (int) env('LIBRARY_DUE_SOON_REMINDER_HOURS', 24),
        'hold_expiring_reminder_hours' => (int) env('LIBRARY_HOLD_EXPIRING_REMINDER_HOURS', 12),
        'allow_public_registration' => filter_var(env('LIBRARY_ALLOW_PUBLIC_REGISTRATION', true), FILTER_VALIDATE_BOOLEAN),
        'currency_code' => (string) env('LIBRARY_CURRENCY_CODE', 'PHP'),
        'currency_symbol' => (string) env('LIBRARY_CURRENCY_SYMBOL', '₱'),
    ],

    'public_info' => [
        'library_name' => (string) env('LIBRARY_PUBLIC_NAME', 'Folio Library'),
        'tagline' => (string) env('LIBRARY_PUBLIC_TAGLINE', 'Discover academic, technical, and reference titles across our physical collection.'),
        'opening_hours' => (string) env('LIBRARY_OPENING_HOURS', 'Monday - Friday: 8:00 AM - 7:00 PM | Saturday: 9:00 AM - 4:00 PM | Sunday: Closed'),
        'contact_email' => (string) env('LIBRARY_CONTACT_EMAIL', 'circulation@library.local'),
        'contact_phone' => (string) env('LIBRARY_CONTACT_PHONE', '+63 (02) 8123-4567'),
        'address' => (string) env('LIBRARY_ADDRESS', 'Main Academic Library Building, Ground Floor'),
    ],

    'rate_limits' => [
        'login' => (int) env('RATE_LIMIT_LOGIN', 5),
        'password_reset' => (int) env('RATE_LIMIT_PASSWORD_RESET', 3),
        'email_verify' => (int) env('RATE_LIMIT_EMAIL_VERIFY', 10),
        'api' => (int) env('RATE_LIMIT_API', 60),
        'exports' => (int) env('RATE_LIMIT_EXPORTS', 5),
        'public' => (int) env('RATE_LIMIT_PUBLIC', 120),
        'register' => (int) env('RATE_LIMIT_REGISTER', 5),
    ],

    /*
    |--------------------------------------------------------------------------
    | Baseline Roles & Permissions Matrix
    |--------------------------------------------------------------------------
    */

    'roles' => [
        'admin' => [
            'name' => 'Administrator',
            'slug' => 'admin',
            'description' => 'Full access to system configuration, user accounts, catalog, inventory, circulation policies, audit logs, and reports.',
        ],
        'librarian' => [
            'name' => 'Librarian',
            'slug' => 'librarian',
            'description' => 'Operational access to catalog, physical inventory, member registration, borrowing, returning, reservations, fines, payments, and operational reports.',
        ],
        'member' => [
            'name' => 'Member',
            'slug' => 'member',
            'description' => 'Self-service access to browse catalog, view own active loans, borrowing history, fines, and place or cancel own reservations.',
        ],
    ],

    'permissions' => [
        // Users & RBAC
        ['slug' => 'users.view', 'name' => 'View Users', 'module' => 'users', 'roles' => ['admin']],
        ['slug' => 'users.manage', 'name' => 'Manage Users & Roles', 'module' => 'users', 'roles' => ['admin']],
        ['slug' => 'roles.manage', 'name' => 'Manage Role Permissions', 'module' => 'users', 'roles' => ['admin']],

        // System Settings & Audit
        ['slug' => 'settings.manage', 'name' => 'Manage System Settings', 'module' => 'settings', 'roles' => ['admin']],
        ['slug' => 'audit_logs.view', 'name' => 'View Audit Logs', 'module' => 'audit', 'roles' => ['admin']],

        // Catalog (Books, Categories, Authors, Publishers)
        ['slug' => 'catalog.view', 'name' => 'Browse Catalog', 'module' => 'catalog', 'roles' => ['admin', 'librarian', 'member']],
        ['slug' => 'catalog.manage', 'name' => 'Create & Update Catalog Records', 'module' => 'catalog', 'roles' => ['admin', 'librarian']],
        ['slug' => 'catalog.archive', 'name' => 'Archive Catalog Titles', 'module' => 'catalog', 'roles' => ['admin']],

        // Physical Inventory (Book Copies)
        ['slug' => 'inventory.view', 'name' => 'View Physical Copies', 'module' => 'inventory', 'roles' => ['admin', 'librarian']],
        ['slug' => 'inventory.manage', 'name' => 'Register & Update Book Copies', 'module' => 'inventory', 'roles' => ['admin', 'librarian']],

        // Member Management
        ['slug' => 'members.view', 'name' => 'View All Members', 'module' => 'members', 'roles' => ['admin', 'librarian']],
        ['slug' => 'members.manage', 'name' => 'Register & Update Members', 'module' => 'members', 'roles' => ['admin', 'librarian']],
        ['slug' => 'members.self', 'name' => 'View & Update Own Member Profile', 'module' => 'members', 'roles' => ['member']],

        // Circulation (Borrowing, Returning, Renewal)
        ['slug' => 'circulation.view_all', 'name' => 'View All Borrowings & Returns', 'module' => 'circulation', 'roles' => ['admin', 'librarian']],
        ['slug' => 'circulation.checkout', 'name' => 'Checkout Physical Copies', 'module' => 'circulation', 'roles' => ['admin', 'librarian']],
        ['slug' => 'circulation.return', 'name' => 'Process Book Returns', 'module' => 'circulation', 'roles' => ['admin', 'librarian']],
        ['slug' => 'circulation.renew', 'name' => 'Renew Eligible Borrowings', 'module' => 'circulation', 'roles' => ['admin', 'librarian', 'member']],
        ['slug' => 'circulation.view_own', 'name' => 'View Own Borrowings & History', 'module' => 'circulation', 'roles' => ['member']],

        // Reservations
        ['slug' => 'reservations.view_all', 'name' => 'View All Reservations', 'module' => 'reservations', 'roles' => ['admin', 'librarian']],
        ['slug' => 'reservations.manage', 'name' => 'Fulfill or Cancel Any Reservation', 'module' => 'reservations', 'roles' => ['admin', 'librarian']],
        ['slug' => 'reservations.self', 'name' => 'Place, View & Cancel Own Reservations', 'module' => 'reservations', 'roles' => ['member']],

        // Fines & Payments
        ['slug' => 'fines.view_all', 'name' => 'View All Fines & Payments', 'module' => 'finance', 'roles' => ['admin', 'librarian']],
        ['slug' => 'fines.assess', 'name' => 'Assess Manual Fines', 'module' => 'finance', 'roles' => ['admin', 'librarian']],
        ['slug' => 'fines.collect_payment', 'name' => 'Record Fine Payments', 'module' => 'finance', 'roles' => ['admin', 'librarian']],
        ['slug' => 'fines.void_payment', 'name' => 'Void Recorded Payments', 'module' => 'finance', 'roles' => ['admin']],
        ['slug' => 'fines.waive', 'name' => 'Waive Fines', 'module' => 'finance', 'roles' => ['admin']],
        ['slug' => 'fines.view_own', 'name' => 'View Own Fines & Payments', 'module' => 'finance', 'roles' => ['member']],

        // Reports & Analytics
        ['slug' => 'reports.view', 'name' => 'View & Export Operational Reports', 'module' => 'reports', 'roles' => ['admin', 'librarian']],

        // Acquisitions & Purchase Requests
        ['slug' => 'acquisitions.view', 'name' => 'View All Purchase Requests', 'module' => 'acquisitions', 'roles' => ['admin', 'librarian']],
        ['slug' => 'acquisitions.manage', 'name' => 'Review & Process Purchase Requests', 'module' => 'acquisitions', 'roles' => ['admin', 'librarian']],
        ['slug' => 'acquisitions.request', 'name' => 'Submit Book Purchase Requests', 'module' => 'acquisitions', 'roles' => ['admin', 'librarian', 'member']],
    ],

];
