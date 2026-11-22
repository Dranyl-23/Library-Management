<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BorrowingStatus;
use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function show(Request $request, string $type): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 25), 1), 100);

        return match ($type) {
            'overdue' => response()->json([
                'data' => Borrowing::query()
                    ->with(['member.user:id,email,status', 'copy.book'])
                    ->where(function ($q): void {
                        $q->where('status', BorrowingStatus::Overdue)
                            ->orWhere(fn ($sq) => $sq->where('status', BorrowingStatus::Active)->where('due_date', '<', now()));
                    })
                    ->orderBy('due_date')
                    ->paginate($perPage),
            ]),
            'fines' => response()->json([
                'data' => Fine::query()
                    ->with(['member.user:id,email,status', 'borrowing.copy.book', 'payments'])
                    ->latest('assessed_at')
                    ->paginate($perPage),
            ]),
            'inventory' => response()->json([
                'data' => BookCopy::query()
                    ->with(['book.category:id,name', 'book.publisher:id,name'])
                    ->latest('id')
                    ->paginate($perPage),
            ]),
            default => response()->json([
                'data' => Borrowing::query()
                    ->with(['member.user:id,email,status', 'copy.book', 'returnRecord'])
                    ->latest('borrow_date')
                    ->paginate($perPage),
            ]),
        };
    }
}
