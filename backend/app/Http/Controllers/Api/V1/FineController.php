<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FineReason;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreFineRequest;
use App\Http\Requests\Api\V1\StorePaymentRequest;
use App\Http\Requests\Api\V1\VoidPaymentRequest;
use App\Http\Requests\Api\V1\WaiveFineRequest;
use App\Http\Resources\Api\V1\FineResource;
use App\Http\Resources\Api\V1\PaymentResource;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\Payment;
use App\Models\User;
use App\Services\FinePaymentService;
use App\Services\PolicyService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class FineController extends Controller
{
    public function __construct(
        public FinePaymentService $finePaymentService,
        public PolicyService $policyService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Fine::class);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $user = $request->user();

        $query = Fine::query()->with(['member.user:id,email,status,email_verified_at', 'borrowing.copy.book', 'payments']);

        if (! $user || ! $user->hasPermission('fines.view_all')) {
            $user?->loadMissing('member');
            $query->where('member_id', $user?->member?->id ?? 0);
        } elseif ($memberId = $request->integer('member_id')) {
            $query->where('member_id', $memberId);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return FineResource::collection($query->latest('assessed_at')->paginate($perPage));
    }

    public function store(StoreFineRequest $request): JsonResponse
    {
        Gate::authorize('assess', Fine::class);

        $validated = $request->validated();
        $borrowing = Borrowing::findOrFail($validated['borrowing_id']);

        /** @var User $staff */
        $staff = $request->user();

        $fine = $this->finePaymentService->assessFine(
            borrowing: $borrowing,
            staff: $staff,
            amount: (string) $validated['amount'],
            reason: FineReason::from($validated['reason']),
        );

        return (new FineResource($fine))->response()->setStatusCode(201);
    }

    public function show(Fine $fine): FineResource
    {
        Gate::authorize('view', $fine);

        return new FineResource($fine->load(['member.user:id,email,status,email_verified_at', 'borrowing.copy.book', 'payments']));
    }

    public function recordPayment(StorePaymentRequest $request, Fine $fine): JsonResponse
    {
        Gate::authorize('recordPayment', $fine);

        $validated = $request->validated();

        /** @var User $staff */
        $staff = $request->user();

        $payment = $this->finePaymentService->recordPayment(
            fine: $fine,
            staff: $staff,
            amount: (string) $validated['amount'],
            method: PaymentMethod::from($validated['method']),
            referenceNumber: $validated['reference_number'] ?? null,
        );

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    public function waive(WaiveFineRequest $request, Fine $fine): FineResource
    {
        Gate::authorize('waive', $fine);

        /** @var User $admin */
        $admin = $request->user();

        $waived = $this->finePaymentService->waiveFine($fine, $admin, $request->validated('waiver_remarks'));

        return new FineResource($waived);
    }

    public function voidPayment(VoidPaymentRequest $request, Payment $payment): PaymentResource
    {
        Gate::authorize('voidPayment', $payment->fine);

        /** @var User $admin */
        $admin = $request->user();

        $voided = $this->finePaymentService->voidPayment(
            payment: $payment,
            admin: $admin,
            reason: $request->validated('void_reason'),
        );

        return new PaymentResource($voided);
    }

    public function receipt(Payment $payment): Response
    {
        $payment->load([
            'fine.member.user',
            'fine.borrowing.copy.book',
            'fine.payments',
            'receivedByUser',
            'voidedByUser',
        ]);

        Gate::authorize('view', $payment->fine);

        $currencyCode = (string) $this->policyService->get('currency_code', 'PHP');
        $currencySymbol = (string) $this->policyService->get('currency_symbol', '₱');

        // DomPDF DejaVu Sans supports ₱ and UTF-8 cleanly
        $pdf = Pdf::loadView('pdf.payment-receipt', [
            'payment' => $payment,
            'currencyCode' => $currencyCode,
            'currencySymbol' => $currencySymbol,
            'library' => $this->policyService->publicInfo(),
        ])->setPaper('a4', 'portrait');

        $filename = sprintf('receipt-%s.pdf', preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $payment->reference_number) ?: $payment->id);

        return $pdf->download($filename);
    }
}
