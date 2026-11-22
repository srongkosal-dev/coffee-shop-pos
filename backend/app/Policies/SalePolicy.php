<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\Sale;
use App\Models\User;

/**
 * Laravel finds this policy automatically for the Sale model.
 */
class SalePolicy
{
    /** Only managers and admins can cancel (refund) a sale. */
    public function cancel(User $user, Sale $sale): bool
    {
        return $user->hasRole(Role::ADMIN, Role::MANAGER);
    }
}
