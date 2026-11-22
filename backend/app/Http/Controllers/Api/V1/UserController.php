<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\RoleResource;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** User account management (admin only). */
class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $users = User::with('role', 'employee')
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($request->role, fn ($q, $role) => $q->whereHas('role', fn ($r) => $r->where('name', $role)))
            ->when($request->filled('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->paginate($request->integer('per_page', 15));

        return UserResource::collection($users);
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());   // password is hashed by the model cast
        AuditLogger::log('created', $user, null, $user->only('name', 'email', 'role_id', 'employee_id', 'is_active'));

        return (new UserResource($user->load('role', 'employee')))->response()->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user->load('role', 'employee'));
    }

    public function update(UserRequest $request, User $user): UserResource|JsonResponse
    {
        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // An admin cannot lock themselves out.
        if ($user->is($request->user()) && (($data['is_active'] ?? true) === false || (int) $data['role_id'] !== $user->role_id)) {
            return response()->json(['message' => 'You cannot deactivate your own account or change your own role.'], 422);
        }

        $user->update($data);
        AuditLogger::changes('updated', $user);

        // Deactivated users are logged out everywhere.
        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return new UserResource($user->load('role', 'employee'));
    }

    /** Accounts are deactivated rather than deleted, so sales history stays linked. */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 422);
        }

        $user->update(['is_active' => false]);
        $user->tokens()->delete();
        AuditLogger::log('deactivated', $user);

        return response()->json(['message' => 'User deactivated.']);
    }

    public function roles(): AnonymousResourceCollection
    {
        return RoleResource::collection(Role::orderBy('id')->get());
    }
}
