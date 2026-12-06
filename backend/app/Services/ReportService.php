<?php

namespace App\Services;

use App\Enums\BorrowingStatus;
use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Member;
use App\Models\Payment;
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
        $user->loadMissing(['role', 'member']);

        if ($user->isMember() && $user->member) {
            $member = $user->member;

            $unpaidCents = $member->unpaidFines()
                ->with('payments')
                ->get()
                ->sum(fn (Fine $f): int => (int) round(((float) $f->remainingBalance()) * 100));

            return [
                'role' => 'member',
                'active_borrowings_count' => $member->activeBorrowings()->count(),
                'overdue_borrowings_count' => $member->borrowings()->where('status', BorrowingStatus::Overdue)->count(),
                'total_borrowing_history_count' => $member->borrowings()->count(),
                'active_reservations_count' => $member->reservations()->active()->count(),
                'ready_for_pickup_count' => $member->reservations()->where('status', ReservationStatus::ReadyForPickup)->count(),
                'unpaid_fines_total' => number_format($unpaidCents / 100, 2, '.', ''),
            ];
        }

        $outstandingCents = Fine::query()
            ->whereIn('status', [FineStatus::Unpaid, FineStatus::PartiallyPaid])
            ->with('payments')
            ->get()
            ->sum(fn (Fine $f): int => (int) round(((float) $f->remainingBalance()) * 100));

        return [
            'role' => $user->role?->slug ?? 'staff',
            'catalog' => [
                'total_titles' => Book::query()->active()->count(),
                'archived_titles' => Book::query()->whereNotNull('archived_at')->count(),
            ],
            'inventory' => [
                'total_copies' => BookCopy::count(),
                'available_copies' => BookCopy::where('status', CopyStatus::Available)->count(),
                'borrowed_copies' => BookCopy::where('status', CopyStatus::Borrowed)->count(),
                'reserved_hold_copies' => BookCopy::where('status', CopyStatus::ReservedHold)->count(),
                'maintenance_copies' => BookCopy::where('status', CopyStatus::Maintenance)->count(),
                'lost_copies' => BookCopy::where('status', CopyStatus::Lost)->count(),
            ],
            'members' => [
                'total_members' => Member::count(),
                'active_members' => Member::where('membership_status', MembershipStatus::Active)->count(),
            ],
            'circulation' => [
                'active_loans' => Borrowing::where('status', BorrowingStatus::Active)->count(),
                'overdue_loans' => Borrowing::where('status', BorrowingStatus::Overdue)->count(),
                'active_reservations' => Reservation::active()->count(),
            ],
            'finance' => [
                'outstanding_fines_amount' => number_format($outstandingCents / 100, 2, '.', ''),
                'total_collected_payments' => number_format(
                    (float) Payment::where('status', PaymentStatus::Completed)->sum('amount'),
                    2,
                    '.',
                    ''
                ),
            ],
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

        $recentBorrowings = Borrowing::query()
            ->where('borrow_date', '>=', $start)
            ->get(['id', 'borrow_date']);

        foreach ($recentBorrowings as $borrowing) {
            $key = $borrowing->borrow_date?->format('Y-m');
            if ($key && isset($monthKeys[$key])) {
                $monthKeys[$key]['borrowings']++;
            }
        }

        $recentReturns = ReturnRecord::query()
            ->where('return_date', '>=', $start)
            ->get(['id', 'return_date']);

        foreach ($recentReturns as $ret) {
            $key = $ret->return_date?->format('Y-m');
            if ($key && isset($monthKeys[$key])) {
                $monthKeys[$key]['returns']++;
            }
        }

        $recentPayments = Payment::query()
            ->where('status', PaymentStatus::Completed)
            ->where('paid_at', '>=', $start)
            ->get(['id', 'amount', 'paid_at']);

        foreach ($recentPayments as $payment) {
            $key = $payment->paid_at?->format('Y-m');
            if ($key && isset($monthKeys[$key])) {
                $monthKeys[$key]['collections'] = round($monthKeys[$key]['collections'] + (float) $payment->amount, 2);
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

        $outstandingCents = Fine::query()
            ->whereIn('status', [FineStatus::Unpaid, FineStatus::PartiallyPaid])
            ->with('payments')
            ->get()
            ->sum(fn (Fine $f): int => (int) round(((float) $f->remainingBalance()) * 100));

        $collectedTotal = number_format(
            (float) Payment::where('status', PaymentStatus::Completed)->sum('amount'),
            2,
            '.',
            ''
        );

        $waivedTotal = number_format(
            (float) Fine::where('status', FineStatus::Waived)->sum('amount'),
            2,
            '.',
            ''
        );

        return [
            'monthly_trends' => array_values($monthKeys),
            'top_borrowed_books' => $topBorrowedBooks,
            'inventory_by_status' => $inventoryByStatus,
            'books_by_category' => $booksByCategory,
            'finance_breakdown' => [
                'collected_total' => $collectedTotal,
                'outstanding_total' => number_format($outstandingCents / 100, 2, '.', ''),
                'waived_total' => $waivedTotal,
            ],
        ];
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
    public function csvRow(string $type, Borrowing|Fine|BookCopy $record): array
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

        return array_map($this->sanitizeCsvCell(...), $raw);
    }

    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR).
     */
    public function sanitizeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
