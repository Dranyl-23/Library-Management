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
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PublisherController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\SystemSettingController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public Authentication Endpoints
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login');
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('auth.forgot-password');
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:password-reset')
        ->name('auth.reset-password');

    // Protected Authenticated Endpoints
    Route::middleware(['auth:sanctum', 'active', 'throttle:api'])->group(function (): void {
        // Session & Profile Auth
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::put('/auth/password', [AuthController::class, 'updatePassword'])->name('auth.password');

        // In-App Notifications (Scoped to Authenticated User)
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

        // Dashboard Summary (Role-scoped inside ReportService)
        Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');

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
        });

        // Catalog Archival (Admin only)
        Route::patch('/books/{book}/archive', [BookController::class, 'archive'])
            ->middleware('permission:catalog.archive')
            ->name('books.archive');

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
        Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::patch('/members/{member}', [MemberController::class, 'update']);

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

        // Fines & Payments
        Route::get('/fines', [FineController::class, 'index'])->name('fines.index');
        Route::post('/fines', [FineController::class, 'store'])->middleware('permission:fines.assess')->name('fines.store');
        Route::get('/fines/{fine}', [FineController::class, 'show'])->name('fines.show');
        Route::post('/fines/{fine}/payments', [FineController::class, 'recordPayment'])->middleware('permission:fines.collect_payment')->name('fines.payments.store');
        Route::post('/payments/{payment}/void', [FineController::class, 'voidPayment'])->middleware('permission:fines.void_payment')->name('payments.void');
        Route::post('/fines/{fine}/waive', [FineController::class, 'waive'])->middleware('permission:fines.waive')->name('fines.waive');

        // Operational Reports & CSV Exports (Admin & Librarian)
        Route::get('/reports/{type}/export', [ReportController::class, 'export'])
            ->middleware(['permission:reports.view', 'throttle:exports'])
            ->name('reports.export');
        Route::get('/reports/{type}', [ReportController::class, 'show'])->middleware('permission:reports.view')->name('reports.show');

        // Administrator-Only Governance: Users, Roles, Settings, Audit Logs
        Route::middleware('role:admin')->group(function (): void {
            Route::get('/roles', [UserController::class, 'roles'])->name('roles.index');
            Route::apiResource('users', UserController::class)->except(['destroy']);
            Route::get('/settings', [SystemSettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
    });
});
