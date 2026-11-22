<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SupplierController extends Controller
{
    /** GET /suppliers?search=&active=1&per_page=all */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Supplier::withCount('purchases')
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")
                ->orWhere('contact_person', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->when($request->boolean('active'), fn ($q) => $q->where('is_active', true))
            ->orderBy('name');

        return SupplierResource::collection(
            $request->per_page === 'all' ? $query->get() : $query->paginate($request->integer('per_page', 15))
        );
    }

    public function store(SupplierRequest $request): JsonResponse
    {
        $supplier = Supplier::create($request->validated());
        AuditLogger::log('created', $supplier, null, $supplier->toArray());

        return (new SupplierResource($supplier))->response()->setStatusCode(201);
    }

    public function show(Supplier $supplier): SupplierResource
    {
        return new SupplierResource($supplier->loadCount('purchases'));
    }

    public function update(SupplierRequest $request, Supplier $supplier): SupplierResource
    {
        $supplier->update($request->validated());
        AuditLogger::changes('updated', $supplier);

        return new SupplierResource($supplier);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        if ($supplier->purchases()->exists()) {
            return response()->json(['message' => 'This supplier has purchases. Mark it inactive instead.'], 422);
        }

        AuditLogger::log('deleted', $supplier, $supplier->toArray());
        $supplier->delete();

        return response()->json(null, 204);
    }
}
