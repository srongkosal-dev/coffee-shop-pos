<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SaleResource;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Services\PaymentService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments, private SaleService $sales)
    {
    }

    /** GET /payment-methods */
    public function methods(): JsonResponse
    {
        return response()->json([
            'data' => PaymentMethod::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']),
        ]);
    }

    /** GET /payments?method=cash&status=&date_from=&date_to= — payment history. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $payments = Payment::with(['paymentMethod', 'sale', 'user'])
            ->when($request->method, fn ($q, $m) => $q->whereHas('paymentMethod', fn ($p) => $p->where('code', $m)))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->date_from, fn ($q, $d) => $q->where('paid_at', '>=', $d.' 00:00:00'))
            ->when($request->date_to, fn ($q, $d) => $q->where('paid_at', '<=', $d.' 23:59:59'))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return PaymentResource::collection($payments);
    }

    /** POST /sales/{id}/payments — add a (split) payment to a sale. */
    public function store(PaymentRequest $request, Sale $sale): JsonResponse
    {
        $payment = $this->payments->record($sale, $request->validated(), $request->user());

        return response()->json([
            'payment' => new PaymentResource($payment),
            'sale' => new SaleResource($this->sales->load($sale->fresh())),
        ], 201);
    }
}
