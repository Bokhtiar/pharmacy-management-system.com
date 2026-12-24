<?php

namespace App\Policies;

use App\Enums\PermissionCode;
use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    /**
     * Admins may edit every role. Others may not edit their own or the admin role.
     */
    public function update(User $actor, Role $role): bool
    {
        return $actor->hasPermission(PermissionCode::RoleManage)
            && ($actor->isAdmin() || ($actor->role_id !== $role->id && ! $role->isAdmin()));
    }
}
