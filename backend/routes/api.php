<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\BookCopyController;
use App\Http\Controllers\Api\V1\BorrowingController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FineController;
use App\Http\Controllers\Api\V1\MemberController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OnlinePaymentController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PublicCatalogController;
use App\Http\Controllers\Api\V1\PublicRegistrationController;
use App\Http\Controllers\Api\V1\PublisherController;
use App\Http\Controllers\Api\V1\PurchaseRequestController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SystemSettingController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public OPAC & Institutional Discovery Endpoints (Strictly Active Catalog & Non-PII Policies)
    Route::prefix('public')->name('public.')->middleware('throttle:public')->group(function (): void {
        Route::get('/books', [PublicCatalogController::class, 'books'])->name('books.index');
        Route::get('/books/{book}', [PublicCatalogController::class, 'showBook'])->name('books.show');
        Route::get('/books/{book}/cover', [PublicCatalogController::class, 'cover'])->name('books.cover');
        Route::get('/categories', [PublicCatalogController::class, 'categories'])->name('categories.index');
        Route::get('/authors', [PublicCatalogController::class, 'authors'])->name('authors.index');
        Route::get('/publishers', [PublicCatalogController::class, 'publishers'])->name('publishers.index');
        Route::get('/policies', [PublicCatalogController::class, 'policies'])->name('policies');
    });

    // Public Member Self-Registration & Email Verification
    Route::post('/public/register', [PublicRegistrationController::class, 'register'])
        ->middleware('throttle:register')
        ->name('public.register');
    Route::get('/auth/email/verify/{id}/{hash}', [PublicRegistrationController::class, 'verifyEmail'])
        ->middleware('throttle:email-verify')
        ->name('auth.email.verify');
    Route::post('/auth/email/resend', [PublicRegistrationController::class, 'resendVerification'])
        ->middleware('throttle:email-resend')
        ->name('auth.email.resend');

    // Public Payment Gateway Webhook Receiver (HMAC Signature Verified)
    Route::post('/webhooks/payments/{driver}', [OnlinePaymentController::class, 'webhook'])
        ->middleware('throttle:public')
        ->name('webhooks.payments');

    // Public Authentication Endpoints
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login');
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('auth.forgot-password');
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:password-reset-submit')
        ->name('auth.reset-password');

    // Protected Authenticated Endpoints
    Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function (): void {
        // Session, Profile, Security & Preferences Auth
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::put('/auth/password', [AuthController::class, 'updatePassword'])
            ->middleware('throttle:sensitive-auth')
            ->name('auth.password');
        Route::put('/auth/profile', [AuthController::class, 'updateProfile'])
            ->middleware('throttle:sensitive-auth')
            ->name('auth.profile.update');
        Route::put('/auth/preferences', [AuthController::class, 'updatePreferences'])->name('auth.preferences.update');
        Route::get('/auth/sessions', [AuthController::class, 'sessions'])->name('auth.sessions.index');
        Route::delete('/auth/sessions', [AuthController::class, 'revokeOtherSessions'])->name('auth.sessions.revoke-others');
        Route::delete('/auth/sessions/{tokenId}', [AuthController::class, 'revokeSession'])->name('auth.sessions.revoke');
        Route::get('/auth/security-activity', [AuthController::class, 'securityActivity'])->name('auth.security-activity');

        // In-App Notifications (Scoped to Authenticated User)
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

        // Dashboard Summary & Pending Staff Action Counts (Role-scoped inside ReportService)
        Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');
        Route::get('/dashboard/pending-counts', [DashboardController::class, 'pendingCounts'])->name('dashboard.pending-counts');

        // Catalog Discovery (Accessible by Admin, Librarian, Member)
        Route::get('/categories', [CategoryController::class, 'index'])->middleware('permission:catalog.view')->name('categories.index');
        Route::get('/categories/{category}', [CategoryController::class, 'show'])->middleware('permission:catalog.view')->name('categories.show');
        Route::get('/authors', [AuthorController::class, 'index'])->middleware('permission:catalog.view')->name('authors.index');
        Route::get('/authors/{author}', [AuthorController::class, 'show'])->middleware('permission:catalog.view')->name('authors.show');
        Route::get('/publishers', [PublisherController::class, 'index'])->middleware('permission:catalog.view')->name('publishers.index');
        Route::get('/publishers/{publisher}', [PublisherController::class, 'show'])->middleware('permission:catalog.view')->name('publishers.show');
        Route::get('/books', [BookController::class, 'index'])->middleware('permission:catalog.view')->name('books.index');
        Route::get('/books/{book}', [BookController::class, 'show'])->middleware('permission:catalog.view')->name('books.show');

        // Catalog Management (Admin & Librarian)
        Route::middleware('permission:catalog.manage')->group(function (): void {
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::patch('/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            Route::post('/authors', [AuthorController::class, 'store'])->name('authors.store');
            Route::put('/authors/{author}', [AuthorController::class, 'update'])->name('authors.update');
            Route::patch('/authors/{author}', [AuthorController::class, 'update']);
            Route::delete('/authors/{author}', [AuthorController::class, 'destroy'])->name('authors.destroy');

            Route::post('/publishers', [PublisherController::class, 'store'])->name('publishers.store');
            Route::put('/publishers/{publisher}', [PublisherController::class, 'update'])->name('publishers.update');
            Route::patch('/publishers/{publisher}', [PublisherController::class, 'update']);
            Route::delete('/publishers/{publisher}', [PublisherController::class, 'destroy'])->name('publishers.destroy');

            Route::post('/books', [BookController::class, 'store'])->name('books.store');
            Route::put('/books/{book}', [BookController::class, 'update'])->name('books.update');
            Route::patch('/books/{book}', [BookController::class, 'update']);
            Route::post('/books/{book}/cover', [BookController::class, 'uploadCover'])->name('books.cover.upload');
            Route::delete('/books/{book}/cover', [BookController::class, 'removeCover'])->name('books.cover.delete');
        });

        // Catalog Archival & Restore (Admin only)
        Route::patch('/books/{book}/archive', [BookController::class, 'archive'])
            ->middleware('permission:catalog.archive')
            ->name('books.archive');
        Route::patch('/books/{book}/restore', [BookController::class, 'restore'])
            ->middleware('permission:catalog.archive')
            ->name('books.restore');

        // Physical Inventory (Admin & Librarian)
        Route::get('/book-copies', [BookCopyController::class, 'index'])->middleware('permission:inventory.view')->name('book-copies.index');
        Route::get('/book-copies/{book_copy}', [BookCopyController::class, 'show'])->middleware('permission:inventory.view')->name('book-copies.show');
        Route::post('/book-copies', [BookCopyController::class, 'store'])->middleware('permission:inventory.manage')->name('book-copies.store');
        Route::put('/book-copies/{book_copy}', [BookCopyController::class, 'update'])->middleware('permission:inventory.manage')->name('book-copies.update');
        Route::patch('/book-copies/{book_copy}', [BookCopyController::class, 'update'])->middleware('permission:inventory.manage');

        // Member Management (Staff vs Member self-profile guarded by MemberPolicy)
        Route::get('/members', [MemberController::class, 'index'])->middleware('permission:members.view')->name('members.index');
        Route::post('/members', [MemberController::class, 'store'])->middleware('permission:members.manage')->name('members.store');
        Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::get('/members/{member}/summary', [MemberController::class, 'summary'])->name('members.summary');
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::patch('/members/{member}', [MemberController::class, 'update']);
        Route::post('/members/{member}/approve', [MemberController::class, 'approve'])->middleware('permission:members.manage')->name('members.approve');
        Route::post('/members/{member}/reject', [MemberController::class, 'reject'])->middleware('permission:members.manage')->name('members.reject');
        Route::post('/members/{member}/resend-verification', [MemberController::class, 'resendVerification'])
            ->middleware(['permission:members.manage', 'throttle:staff-email'])
            ->name('members.resend-verification');

        // Circulation: Borrowing, Returning, Renewal
        Route::get('/borrowings', [BorrowingController::class, 'index'])->name('borrowings.index');
        Route::get('/borrowings/{borrowing}', [BorrowingController::class, 'show'])->name('borrowings.show');
        Route::post('/borrowings', [BorrowingController::class, 'store'])->middleware('permission:circulation.checkout')->name('borrowings.store');
        Route::post('/borrowings/{borrowing}/return', [BorrowingController::class, 'returnCopy'])->middleware('permission:circulation.return')->name('borrowings.return');
        Route::post('/borrowings/{borrowing}/renew', [BorrowingController::class, 'renew'])->middleware('permission:circulation.renew')->name('borrowings.renew');

        // Reservations
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
        Route::post('/reservations/{reservation}/fulfill', [ReservationController::class, 'fulfill'])->middleware('permission:reservations.manage')->name('reservations.fulfill');

        // Fines, Payments, Receipts & Online Payment Checkout
        Route::get('/fines', [FineController::class, 'index'])->name('fines.index');
        Route::post('/fines', [FineController::class, 'store'])->middleware('permission:fines.assess')->name('fines.store');
        Route::get('/fines/{fine}', [FineController::class, 'show'])->name('fines.show');
        Route::post('/fines/{fine}/payments', [FineController::class, 'recordPayment'])->middleware('permission:fines.collect_payment')->name('fines.payments.store');
        Route::post('/fines/{fine}/online-checkout', [OnlinePaymentController::class, 'checkout'])->name('fines.online-checkout');
        Route::post('/payments/sandbox/{paymentIntent}/complete', [OnlinePaymentController::class, 'simulateSandbox'])->name('payments.sandbox.complete');
        Route::get('/payments/{payment}/receipt', [FineController::class, 'receipt'])
            ->middleware('throttle:receipts')
            ->name('payments.receipt');
        Route::post('/payments/{payment}/void', [FineController::class, 'voidPayment'])->middleware('permission:fines.void_payment')->name('payments.void');
        Route::post('/fines/{fine}/waive', [FineController::class, 'waive'])->middleware('permission:fines.waive')->name('fines.waive');

        // Book Acquisitions & Purchase Requests
        Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase-requests.index');
        Route::post('/purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase-requests.store');
        Route::get('/purchase-requests/{purchase_request}', [PurchaseRequestController::class, 'show'])->name('purchase-requests.show');
        Route::post('/purchase-requests/{purchase_request}/approve', [PurchaseRequestController::class, 'approve'])->middleware('permission:acquisitions.manage')->name('purchase-requests.approve');
        Route::post('/purchase-requests/{purchase_request}/order', [PurchaseRequestController::class, 'order'])->middleware('permission:acquisitions.manage')->name('purchase-requests.order');
        Route::post('/purchase-requests/{purchase_request}/receive', [PurchaseRequestController::class, 'receive'])->middleware('permission:acquisitions.manage')->name('purchase-requests.receive');
        Route::post('/purchase-requests/{purchase_request}/reject', [PurchaseRequestController::class, 'reject'])->middleware('permission:acquisitions.manage')->name('purchase-requests.reject');

        // Operational Reports, Analytics & Exports (CSV/XLSX/PDF)
        Route::get('/reports/analytics', [ReportController::class, 'analytics'])
            ->middleware('permission:reports.view')
            ->name('reports.analytics');
        Route::get('/reports/{type}/export', [ReportController::class, 'export'])
            ->middleware(['permission:reports.view', 'throttle:exports'])
            ->name('reports.export');
        Route::get('/reports/{type}', [ReportController::class, 'show'])->middleware('permission:reports.view')->name('reports.show');

        // Governance: Users, Roles, Permissions, Settings, Audit Logs (Granular Dynamic RBAC)
        Route::get('/roles', [UserController::class, 'roles'])
            ->middleware('permission:roles.manage|users.view|users.manage')
            ->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.manage')
            ->name('roles.store');
        Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
            ->middleware('permission:roles.manage')
            ->name('roles.permissions.update');
        Route::get('/permissions', [RoleController::class, 'permissions'])
            ->middleware('permission:roles.manage')
            ->name('permissions.index');

        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])
            ->middleware('permission:users.view')
            ->name('users.show');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.manage')
            ->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.manage')
            ->name('users.update');
        Route::patch('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.manage');
        Route::post('/users/{user}/resend-verification', [UserController::class, 'resendVerification'])
            ->middleware(['permission:users.manage', 'throttle:staff-email'])
            ->name('users.resend-verification');

        Route::middleware('permission:settings.manage')->group(function (): void {
            Route::get('/settings', [SystemSettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/reset-defaults', [SystemSettingController::class, 'resetDefaults'])->name('settings.reset-defaults');
            Route::post('/settings/test-email', [SystemSettingController::class, 'sendTestEmail'])
                ->middleware('throttle:staff-email')
                ->name('settings.test-email');
            Route::get('/settings/history', [SystemSettingController::class, 'history'])->name('settings.history');
        });

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit_logs.view')
            ->name('audit-logs.index');
    });
});
