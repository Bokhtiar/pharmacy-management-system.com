<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\CashRegisterShift;
use App\Models\User;

class CashRegisterShiftPolicy
{
    /**
     * Cashiers see their own shifts; the report permission shows everyone's.
     */
    public function view(User $user, CashRegisterShift $shift): bool
    {
        return $shift->opened_by === $user->id || $user->hasPermission(PermissionCode::ReportView);
    }

    /**
     * An admin may close a shift that a cashier left open.
     */
    public function close(User $user, CashRegisterShift $shift): bool
    {
        return $shift->opened_by === $user->id || $user->isAdmin();
    }
}
