<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReportFilterRequest;
use App\Http\Resources\Api\V1\BookCopyResource;
use App\Http\Resources\Api\V1\BorrowingResource;
use App\Http\Resources\Api\V1\FineResource;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Services\AuditLogService;
use App\Services\ReportService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        public ReportService $reportService,
        public AuditLogService $auditLogService,
    ) {}

    public function show(ReportFilterRequest $request, string $type): AnonymousResourceCollection
    {
        if (! in_array($type, ReportService::ALLOWED_TYPES, true)) {
            abort(404, "Unknown report type [{$type}].");
        }

        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 25);

        $paginator = $this->reportService
            ->reportQuery($type, $validated['from'] ?? null, $validated['to'] ?? null)
            ->paginate($perPage);

        return match ($type) {
            'fines' => FineResource::collection($paginator),
            'inventory' => BookCopyResource::collection($paginator),
            default => BorrowingResource::collection($paginator),
        };
    }

    public function export(ReportFilterRequest $request, string $type): StreamedResponse
    {
        if (! in_array($type, ReportService::ALLOWED_TYPES, true)) {
            abort(404, "Unknown report type [{$type}].");
        }

        $validated = $request->validated();
        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'report.exported',
            subjectType: 'Report',
            after: [
                'type' => $type,
                'from' => $from,
                'to' => $to,
            ],
        );

        $filename = sprintf('libracore-%s-report-%s.csv', $type, now()->format('Ymd-His'));
        $query = $this->reportService->reportQuery($type, $from, $to);
        $headers = $this->reportService->csvHeaders($type);

        return response()->streamDownload(function () use ($query, $headers, $type): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, $headers);

            $written = 0;
            $query->chunk(200, function ($records) use ($handle, $type, &$written): bool {
                foreach ($records as $record) {
                    if ($written >= ReportService::MAX_EXPORT_ROWS) {
                        return false;
                    }

                    /** @var Borrowing|Fine|BookCopy $record */
                    fputcsv($handle, $this->reportService->csvRow($type, $record));
                    $written++;
                }

                return true;
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
