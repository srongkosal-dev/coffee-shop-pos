<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Models\Purchase;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases)
    {
    }

    /** GET /purchases?status=&supplier_id=&date_from=&date_to=&search= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $purchases = Purchase::with('supplier', 'user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->date_from, fn ($q, $d) => $q->where('purchase_date', '>=', $d))
            ->when($request->date_to, fn ($q, $d) => $q->where('purchase_date', '<=', $d))
            ->when($request->search, fn ($q, $s) => $q->where('purchase_number', 'like', "%$s%"))
            ->orderByDesc('purchase_date')->orderByDesc('id')
            ->paginate($request->integer('per_page', 15));

        return PurchaseResource::collection($purchases);
    }

    public function store(PurchaseRequest $request): JsonResponse
    {
        $purchase = $this->purchases->create($request->validated(), $request->user());

        return (new PurchaseResource($purchase))->response()->setStatusCode(201);
    }

    public function show(Purchase $purchase): PurchaseResource
    {
        return new PurchaseResource($this->purchases->load($purchase));
    }

    public function update(PurchaseRequest $request, Purchase $purchase): PurchaseResource
    {
        return new PurchaseResource($this->purchases->update($purchase, $request->validated()));
    }

    /** POST /purchases/{id}/receive — adds the goods to stock. */
    public function receive(Request $request, Purchase $purchase): PurchaseResource
    {
        return new PurchaseResource($this->purchases->receive($purchase, $request->user()));
    }

    public function cancel(Purchase $purchase): PurchaseResource
    {
        return new PurchaseResource($this->purchases->cancel($purchase));
    }
}
