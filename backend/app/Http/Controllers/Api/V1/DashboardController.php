<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(public ReportService $reportService) {}

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user() ?? User::with(['role', 'member'])->firstOrFail();

        return response()->json([
            'data' => $this->reportService->dashboardSummary($user),
        ]);
    }
}
