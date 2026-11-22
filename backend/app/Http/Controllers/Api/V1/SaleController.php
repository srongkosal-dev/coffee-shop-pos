<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function __construct(private SaleService $sales)
    {
    }

    /**
     * GET /sales?status=&order_type=&payment_status=&date_from=&date_to=&search=&open=1
     * open=1 → orders still being prepared (for the order queue).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $sales = Sale::with(['diningTable', 'user', 'payments.paymentMethod', 'details.modifiers'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->boolean('open'), fn ($q) => $q->whereIn('status', [Sale::PENDING, Sale::PREPARING, Sale::READY]))
            ->when($request->order_type, fn ($q, $t) => $q->where('order_type', $t))
            ->when($request->payment_status, fn ($q, $p) => $q->where('payment_status', $p))
            ->when($request->date_from, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($request->date_to, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->when($request->search, fn ($q, $s) => $q->where('invoice_number', 'like', "%$s%"))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return SaleResource::collection($sales);
    }

    /** POST /sales — checkout from the POS. */
    public function store(StoreSaleRequest $request): JsonResponse
    {
        $sale = $this->sales->create($request->validated(), $request->user());

        return (new SaleResource($sale))->response()->setStatusCode(201);
    }

    public function show(Sale $sale): SaleResource
    {
        return new SaleResource($this->sales->load($sale));
    }

    /** PATCH /sales/{id}/status  {status: preparing|ready|completed} */
    public function updateStatus(Request $request, Sale $sale): SaleResource
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Sale::PREPARING, Sale::READY, Sale::COMPLETED])],
        ]);

        return new SaleResource($this->sales->changeStatus($sale, $data['status'], $request->user()));
    }

    /** POST /sales/{id}/cancel  {reason} — managers/admins only (SalePolicy). */
    public function cancel(Request $request, Sale $sale): SaleResource
    {
        Gate::authorize('cancel', $sale);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        return new SaleResource($this->sales->cancel($sale, $data['reason'] ?? null, $request->user()));
    }
}
