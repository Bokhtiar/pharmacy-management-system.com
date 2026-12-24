<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\User;

class UserPolicy
{
    /**
     * Only an admin may change an admin account.
     */
    public function update(User $actor, User $staff): bool
    {
        return $actor->hasPermission(PermissionCode::UserManage)
            && ($actor->isAdmin() || ! $staff->isAdmin());
    }

    /**
     * Nobody can delete their own account, so one admin always remains.
     */
    public function delete(User $actor, User $staff): bool
    {
        return ! $actor->is($staff) && $this->update($actor, $staff);
    }
}
