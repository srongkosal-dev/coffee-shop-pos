<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EmployeeController extends Controller
{
    /** GET /employees?search=&status=&per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $employees = Employee::with('user')
            ->when($request->search, function ($q, $search) {
                $q->where(fn ($w) => $w->where('first_name', 'like', "%$search%")
                    ->orWhere('last_name', 'like', "%$search%")
                    ->orWhere('employee_code', 'like', "%$search%")
                    ->orWhere('phone', 'like', "%$search%"));
            })
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('employee_code')
            ->paginate($request->integer('per_page', 15));

        return EmployeeResource::collection($employees);
    }

    public function store(EmployeeRequest $request): JsonResponse
    {
        $employee = Employee::create($request->validated());
        AuditLogger::log('created', $employee, null, $employee->toArray());

        return (new EmployeeResource($employee))->response()->setStatusCode(201);
    }

    public function show(Employee $employee): EmployeeResource
    {
        return new EmployeeResource($employee->load('user'));
    }

    public function update(EmployeeRequest $request, Employee $employee): EmployeeResource
    {
        $employee->update($request->validated());
        AuditLogger::changes('updated', $employee);

        return new EmployeeResource($employee->load('user'));
    }

    /**
     * Employees with history are not deleted; mark them "terminated" instead.
     * Deleting is only allowed when no user account is linked.
     */
    public function destroy(Employee $employee): JsonResponse
    {
        if ($employee->user()->exists()) {
            return response()->json(['message' => 'This employee has a user account. Set the status to terminated instead.'], 422);
        }

        AuditLogger::log('deleted', $employee, $employee->toArray());
        $employee->delete();

        return response()->json(null, 204);
    }
}
