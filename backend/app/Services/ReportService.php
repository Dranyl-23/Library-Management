<?php

namespace App\Services;

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Enums\PurchaseRequestStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\DomainException;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PurchaseRequest;
use App\Models\Reservation;
use App\Models\ReturnRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const ALLOWED_TYPES = ['circulation', 'overdue', 'fines', 'inventory'];

    public const MAX_EXPORT_ROWS = 5000;

    /**
     * Generate role-scoped dashboard summary metrics from actual database records.
     *
     * @return array<string, mixed>
     */
    public function dashboardSummary(User $user): array
    {
        $user->loadMissing(['role.permissions', 'member']);

        $hasStaffDashboardAccess = $user->hasAnyPermission([
            'reports.view',
            'circulation.view_all',
            'catalog.manage',
            'members.view',
            'inventory.view',
            'fines.view_all',
            'reservations.view_all',
            'acquisitions.view',
        ]);

        if (! $hasStaffDashboardAccess) {
            if ($user->member && $user->hasAnyPermission(['circulation.view_own', 'fines.view_own', 'reservations.self', 'members.self'])) {
                $member = $user->member;

                return [
                    'role' => $user->role?->slug ?? 'member',
                    'active_borrowings_count' => $member->activeBorrowings()->count(),
                    'overdue_borrowings_count' => $member->borrowings()->where('status', BorrowingStatus::Overdue)->count(),
                    'total_borrowing_history_count' => $member->borrowings()->count(),
                    'active_reservations_count' => $member->reservations()->active()->count(),
                    'ready_for_pickup_count' => $member->reservations()->where('status', ReservationStatus::ReadyForPickup)->count(),
                    'unpaid_fines_total' => $this->sumOutstandingFines($member->id),
                ];
            }

            throw new DomainException(
                message: 'You do not have permission to view dashboard metrics.',
                errorCode: 'DASHBOARD_FORBIDDEN',
                statusCode: 403,
            );
        }

        $canReports = $user->hasPermission('reports.view');
        $summary = [
            'role' => $user->role?->slug ?? 'staff',
        ];

        if ($canReports || $user->hasAnyPermission(['catalog.manage', 'catalog.archive'])) {
            $summary['catalog'] = [
                'total_titles' => Book::query()->active()->count(),
                'archived_titles' => Book::query()->whereNotNull('archived_at')->count(),
            ];
        }

        if ($canReports || $user->hasPermission('inventory.view')) {
            $summary['inventory'] = [
                'total_copies' => BookCopy::count(),
                'available_copies' => BookCopy::where('status', CopyStatus::Available)->count(),
                'borrowed_copies' => BookCopy::where('status', CopyStatus::Borrowed)->count(),
                'reserved_hold_copies' => BookCopy::where('status', CopyStatus::ReservedHold)->count(),
                'maintenance_copies' => BookCopy::where('status', CopyStatus::Maintenance)->count(),
                'lost_copies' => BookCopy::where('status', CopyStatus::Lost)->count(),
            ];
        }

        if ($canReports || $user->hasPermission('members.view')) {
            $summary['members'] = [
                'total_members' => Member::count(),
                'active_members' => Member::where('membership_status', MembershipStatus::Active)->count(),
                'pending_members' => Member::where('membership_status', MembershipStatus::Pending)->count(),
            ];
        }

        if ($canReports || $user->hasAnyPermission(['acquisitions.view', 'acquisitions.manage'])) {
            $summary['acquisitions'] = [
                'pending_requests' => PurchaseRequest::where('status', PurchaseRequestStatus::Pending)->count(),
            ];
        }

        if ($canReports || $user->hasAnyPermission(['circulation.view_all', 'reservations.view_all'])) {
            $summary['circulation'] = [
                'active_loans' => Borrowing::where('status', BorrowingStatus::Active)->count(),
                'overdue_loans' => Borrowing::where('status', BorrowingStatus::Overdue)->count(),
                'active_reservations' => Reservation::active()->count(),
            ];
        }

        if ($canReports || $user->hasPermission('fines.view_all')) {
            $summary['finance'] = [
                'outstanding_fines_amount' => $this->sumOutstandingFines(),
                'total_collected_payments' => number_format(
                    (float) Payment::where('status', PaymentStatus::Completed)->sum('amount'),
                    2,
                    '.',
                    ''
                ),
            ];
        }

        return $summary;
    }

    /**
     * Lightweight permission-scoped pending approval counts for staff sidebar badges.
     *
     * @return array{pending_members: int, pending_verified_members: int, pending_purchase_requests: int}
     */
    public function pendingCounts(User $user): array
    {
        $user->loadMissing('role.permissions');

        $canViewMembers = $user->hasAnyPermission(['members.view', 'members.manage']);
        $canViewAcquisitions = $user->hasAnyPermission(['acquisitions.view', 'acquisitions.manage']);

        return [
            'pending_members' => $canViewMembers
                ? Member::where('membership_status', MembershipStatus::Pending)->count()
                : 0,
            'pending_verified_members' => $canViewMembers
                ? Member::where('membership_status', MembershipStatus::Pending)
                    ->whereHas('user', fn (Builder $q) => $q->whereNotNull('email_verified_at'))
                    ->count()
                : 0,
            'pending_purchase_requests' => $canViewAcquisitions
                ? PurchaseRequest::where('status', PurchaseRequestStatus::Pending)->count()
                : 0,
        ];
    }

    /**
     * Generate cross-database-compatible analytics series for dashboard & report charts.
     *
     * @return array<string, mixed>
     */
    public function analyticsSummary(int $months = 6): array
    {
        $months = min(max($months, 3), 12);
        $start = now()->startOfMonth()->subMonths($months - 1);

        $monthKeys = [];
        for ($i = 0; $i < $months; $i++) {
            $dt = $start->copy()->addMonths($i);
            $monthKeys[$dt->format('Y-m')] = [
                'month' => $dt->format('Y-m'),
                'label' => $dt->format('M Y'),
                'borrowings' => 0,
                'returns' => 0,
                'collections' => 0.0,
            ];
        }

        $borrowMonthExpr = $this->monthBucketExpression('borrow_date');
        $borrowingCounts = Borrowing::query()
            ->where('borrow_date', '>=', $start)
            ->selectRaw("{$borrowMonthExpr} as month_key, COUNT(*) as total")
            ->groupByRaw($borrowMonthExpr)
            ->pluck('total', 'month_key');

        foreach ($borrowingCounts as $key => $total) {
            if (isset($monthKeys[$key])) {
                $monthKeys[$key]['borrowings'] = (int) $total;
            }
        }

        $returnMonthExpr = $this->monthBucketExpression('return_date');
        $returnCounts = ReturnRecord::query()
            ->where('return_date', '>=', $start)
            ->selectRaw("{$returnMonthExpr} as month_key, COUNT(*) as total")
            ->groupByRaw($returnMonthExpr)
            ->pluck('total', 'month_key');

        foreach ($returnCounts as $key => $total) {
            if (isset($monthKeys[$key])) {
                $monthKeys[$key]['returns'] = (int) $total;
            }
        }

        $paidMonthExpr = $this->monthBucketExpression('paid_at');
        $paymentSums = Payment::query()
            ->where('status', PaymentStatus::Completed)
            ->where('paid_at', '>=', $start)
            ->selectRaw("{$paidMonthExpr} as month_key, SUM(amount) as total")
            ->groupByRaw($paidMonthExpr)
            ->pluck('total', 'month_key');

        foreach ($paymentSums as $key => $total) {
            if (isset($monthKeys[$key])) {
                $monthKeys[$key]['collections'] = round((float) $total, 2);
            }
        }

        $topBorrowedBooks = Borrowing::query()
            ->join('book_copies', 'borrowings.copy_id', '=', 'book_copies.id')
            ->join('books', 'book_copies.book_id', '=', 'books.id')
            ->select('books.id as book_id', 'books.title', DB::raw('COUNT(borrowings.id) as borrowings_count'))
            ->groupBy('books.id', 'books.title')
            ->orderByDesc('borrowings_count')
            ->limit(6)
            ->get()
            ->map(fn ($row): array => [
                'book_id' => (int) $row->book_id,
                'title' => (string) $row->title,
                'borrowings_count' => (int) $row->borrowings_count,
            ])
            ->values()
            ->all();

        $inventoryCounts = BookCopy::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $inventoryByStatus = [];
        foreach (CopyStatus::cases() as $statusCase) {
            $inventoryByStatus[] = [
                'status' => $statusCase->value,
                'label' => ucwords(str_replace('_', ' ', $statusCase->value)),
                'count' => (int) ($inventoryCounts[$statusCase->value] ?? 0),
            ];
        }

        $booksByCategory = Category::query()
            ->withCount(['books as active_books_count' => fn (Builder $q) => $q->active()])
            ->orderByDesc('active_books_count')
            ->limit(8)
            ->get()
            ->map(fn (Category $cat): array => [
                'category_id' => $cat->id,
                'name' => $cat->name,
                'books_count' => (int) $cat->active_books_count,
            ])
            ->values()
            ->all();

        $outstandingTotal = $this->sumOutstandingFines();

        $collectedTotal = number_format(
            (float) Payment::where('status', PaymentStatus::Completed)->sum('amount'),
            2,
            '.',
            ''
        );

        $waivedTotal = $this->sumWaivedFines();

        return [
            'monthly_trends' => array_values($monthKeys),
            'top_borrowed_books' => $topBorrowedBooks,
            'inventory_by_status' => $inventoryByStatus,
            'books_by_category' => $booksByCategory,
            'finance_breakdown' => [
                'collected_total' => $collectedTotal,
                'outstanding_total' => $outstandingTotal,
                'waived_total' => $waivedTotal,
            ],
        ];
    }

    private function monthBucketExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    private function sumOutstandingFines(?int $memberId = null): string
    {
        $finesQuery = Fine::query()->whereIn('status', [FineStatus::Unpaid, FineStatus::PartiallyPaid]);
        if ($memberId !== null) {
            $finesQuery->where('member_id', $memberId);
        }
        $totalAssessed = number_format((float) ($finesQuery->sum('amount') ?? 0), 2, '.', '');

        $paidQuery = Payment::query()
            ->join('fines', 'payments.fine_id', '=', 'fines.id')
            ->where('payments.status', PaymentStatus::Completed)
            ->whereIn('fines.status', [FineStatus::Unpaid, FineStatus::PartiallyPaid]);
        if ($memberId !== null) {
            $paidQuery->where('fines.member_id', $memberId);
        }
        $totalPaid = number_format((float) ($paidQuery->sum('payments.amount') ?? 0), 2, '.', '');

        $remaining = bcsub($totalAssessed, $totalPaid, 2);

        return bccomp($remaining, '0.00', 2) < 0 ? '0.00' : $remaining;
    }

    private function sumWaivedFines(): string
    {
        $totalAssessed = number_format(
            (float) (Fine::query()->where('status', FineStatus::Waived)->sum('amount') ?? 0),
            2,
            '.',
            ''
        );

        $totalPaidOnWaived = number_format(
            (float) (Payment::query()
                ->join('fines', 'payments.fine_id', '=', 'fines.id')
                ->where('payments.status', PaymentStatus::Completed)
                ->where('fines.status', FineStatus::Waived)
                ->sum('payments.amount') ?? 0),
            2,
            '.',
            ''
        );

        $netWaived = bcsub($totalAssessed, $totalPaidOnWaived, 2);

        return bccomp($netWaived, '0.00', 2) < 0 ? '0.00' : $netWaived;
    }

    /**
     * Build a date-filtered query for the given report type.
     *
     * @return Builder<Borrowing>|Builder<Fine>|Builder<BookCopy>
     */
    public function reportQuery(string $type, ?string $from = null, ?string $to = null): Builder
    {
        $fromDate = $from ? Carbon::parse($from)->startOfDay() : null;
        $toDate = $to ? Carbon::parse($to)->endOfDay() : null;

        return match ($type) {
            'overdue' => Borrowing::query()
                ->with(['member.user:id,email,status', 'copy.book', 'fines.payments'])
                ->where(function (Builder $q): void {
                    $q->where('status', BorrowingStatus::Overdue)
                        ->orWhere(fn (Builder $sq) => $sq->where('status', BorrowingStatus::Active)->where('due_date', '<', now()));
                })
                ->when($fromDate, fn (Builder $q) => $q->where('due_date', '>=', $fromDate))
                ->when($toDate, fn (Builder $q) => $q->where('due_date', '<=', $toDate))
                ->orderBy('due_date'),
            'fines' => Fine::query()
                ->with(['member.user:id,email,status', 'borrowing.copy.book', 'payments'])
                ->when($fromDate, fn (Builder $q) => $q->where('assessed_at', '>=', $fromDate))
                ->when($toDate, fn (Builder $q) => $q->where('assessed_at', '<=', $toDate))
                ->latest('assessed_at'),
            'inventory' => BookCopy::query()
                ->with(['book.category:id,name', 'book.publisher:id,name'])
                ->when($fromDate, fn (Builder $q) => $q->where('created_at', '>=', $fromDate))
                ->when($toDate, fn (Builder $q) => $q->where('created_at', '<=', $toDate))
                ->latest('id'),
            default => Borrowing::query()
                ->with(['member.user:id,email,status', 'copy.book', 'returnRecord', 'fines.payments'])
                ->when($fromDate, fn (Builder $q) => $q->where('borrow_date', '>=', $fromDate))
                ->when($toDate, fn (Builder $q) => $q->where('borrow_date', '<=', $toDate))
                ->latest('borrow_date'),
        };
    }

    /**
     * @return list<string>
     */
    public function csvHeaders(string $type): array
    {
        return match ($type) {
            'overdue' => ['Borrowing ID', 'Member Number', 'Member Name', 'Book Title', 'Accession Number', 'Borrow Date', 'Due Date', 'Status'],
            'fines' => ['Fine ID', 'Member Number', 'Member Name', 'Book Title', 'Reason', 'Amount', 'Paid Amount', 'Remaining Balance', 'Status', 'Assessed At'],
            'inventory' => ['Copy ID', 'Accession Number', 'Barcode', 'Book Title', 'Category', 'Condition', 'Status', 'Acquired At'],
            default => ['Borrowing ID', 'Member Number', 'Member Name', 'Book Title', 'Accession Number', 'Borrow Date', 'Due Date', 'Return Date', 'Status'],
        };
    }

    /**
     * @return list<string>
     */
    public function csvRow(string $type, Borrowing|Fine|BookCopy $record, bool $sanitizeForSpreadsheet = true): array
    {
        $raw = match ($type) {
            'overdue' => $record instanceof Borrowing ? [
                (string) $record->id,
                (string) ($record->member?->member_number ?? ''),
                (string) ($record->member?->full_name ?? ''),
                (string) ($record->copy?->book?->title ?? ''),
                (string) ($record->copy?->accession_number ?? ''),
                $record->borrow_date?->toIso8601String() ?? '',
                $record->due_date?->toIso8601String() ?? '',
                $record->status->value,
            ] : [],
            'fines' => $record instanceof Fine ? [
                (string) $record->id,
                (string) ($record->member?->member_number ?? ''),
                (string) ($record->member?->full_name ?? ''),
                (string) ($record->borrowing?->copy?->book?->title ?? ''),
                $record->reason->value,
                (string) $record->amount,
                $record->totalPaidAmount(),
                $record->remainingBalance(),
                $record->status->value,
                $record->assessed_at?->toIso8601String() ?? '',
            ] : [],
            'inventory' => $record instanceof BookCopy ? [
                (string) $record->id,
                $record->accession_number,
                (string) ($record->barcode ?? ''),
                (string) ($record->book?->title ?? ''),
                (string) ($record->book?->category?->name ?? ''),
                $record->condition->value,
                $record->status->value,
                $record->acquired_at?->toDateString() ?? '',
            ] : [],
            default => $record instanceof Borrowing ? [
                (string) $record->id,
                (string) ($record->member?->member_number ?? ''),
                (string) ($record->member?->full_name ?? ''),
                (string) ($record->copy?->book?->title ?? ''),
                (string) ($record->copy?->accession_number ?? ''),
                $record->borrow_date?->toIso8601String() ?? '',
                $record->due_date?->toIso8601String() ?? '',
                $record->returnRecord?->return_date?->toIso8601String() ?? '',
                $record->status->value,
            ] : [],
        };

        return $sanitizeForSpreadsheet
            ? array_map($this->sanitizeCsvCell(...), $raw)
            : $raw;
    }

    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR, LF, or leading whitespace before them).
     */
    public function sanitizeCsvCell(string $value): string
    {
        if (
            $value !== ''
            && (
                in_array($value[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)
                || preg_match('/^[\s\x00]+[=+\-@]/u', $value) === 1
            )
        ) {
            return "'".$value;
        }

        return $value;
    }
}
