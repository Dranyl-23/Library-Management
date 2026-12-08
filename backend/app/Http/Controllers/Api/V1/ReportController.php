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
use App\Services\PolicyService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Shuchkin\SimpleXLSXGen;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        public ReportService $reportService,
        public AuditLogService $auditLogService,
    ) {}

    public function analytics(Request $request): JsonResponse
    {
        $months = $request->integer('months', 6);

        return response()->json([
            'data' => $this->reportService->analyticsSummary($months),
        ]);
    }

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

    public function export(ReportFilterRequest $request, string $type): StreamedResponse|Response
    {
        if (! in_array($type, ReportService::ALLOWED_TYPES, true)) {
            abort(404, "Unknown report type [{$type}].");
        }

        $validated = $request->validated();
        $from = $validated['from'] ?? null;
        $to = $validated['to'] ?? null;
        $format = (string) ($validated['format'] ?? 'csv');

        $this->auditLogService->record(
            actor: $request->user(),
            action: 'report.exported',
            subjectType: 'Report',
            after: [
                'type' => $type,
                'format' => $format,
                'from' => $from,
                'to' => $to,
            ],
        );

        $timestamp = now()->format('Ymd-His');
        $query = $this->reportService->reportQuery($type, $from, $to);
        $headers = $this->reportService->csvHeaders($type);

        if ($format === 'xlsx') {
            $rows = [$headers];
            $written = 0;

            $query->chunk(200, function ($records) use (&$rows, $type, &$written): bool {
                foreach ($records as $record) {
                    if ($written >= ReportService::MAX_EXPORT_ROWS) {
                        return false;
                    }

                    /** @var Borrowing|Fine|BookCopy $record */
                    $rows[] = $this->reportService->csvRow($type, $record);
                    $written++;
                }

                return true;
            });

            $binary = SimpleXLSXGen::fromArray(SimpleXLSXGen::rawArray($rows))->__toString();
            $filename = sprintf('folio-%s-report-%s.xlsx', $type, $timestamp);

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        if ($format === 'pdf') {
            $rows = [];
            $written = 0;
            $pdfCap = min(ReportService::MAX_EXPORT_ROWS, 500);

            $query->chunk(200, function ($records) use (&$rows, $type, &$written, $pdfCap): bool {
                foreach ($records as $record) {
                    if ($written >= $pdfCap) {
                        return false;
                    }

                    /** @var Borrowing|Fine|BookCopy $record */
                    $rows[] = $this->reportService->csvRow($type, $record, sanitizeForSpreadsheet: false);
                    $written++;
                }

                return true;
            });

            $pdf = Pdf::loadView('pdf.report', [
                'type' => $type,
                'headers' => $headers,
                'rows' => $rows,
                'from' => $from,
                'to' => $to,
                'library' => app(PolicyService::class)->publicInfo(),
            ])->setPaper('a4', 'landscape');

            $filename = sprintf('folio-%s-report-%s.pdf', $type, $timestamp);

            return $pdf->download($filename);
        }

        $filename = sprintf('folio-%s-report-%s.csv', $type, $timestamp);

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
