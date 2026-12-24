<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RoleService
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * Update discount limits and permissions, with one audit entry per changed role.
     * The admin role always keeps every permission.
     *
     * @param  array<int, array{max_discount_percent: string|int|float, permissions?: list<int|string>}>  $changes  Keyed by role id.
     */
    public function updateRoles(array $changes, User $actor, ?string $ipAddress): void
    {
        DB::transaction(function () use ($changes, $actor, $ipAddress): void {
            $codes = Permission::pluck('code', 'id');

            foreach (Role::whereKey(array_keys($changes))->orderBy('id')->lockForUpdate()->get() as $role) {
                $before = $this->snapshot($role);

                $role->update(['max_discount_percent' => $changes[$role->id]['max_discount_percent']]);
                $role->permissions()->sync($role->isAdmin() ? $codes->keys() : ($changes[$role->id]['permissions'] ?? []));

                $after = $this->snapshot($role);

                if ($before !== $after) {
                    $this->auditService->logAudit($actor->id, 'ROLE_UPDATED', 'roles', $role->id, $before, $after, $ipAddress);
                }
            }
        });
    }

    /**
     * @return array{max_discount_percent: string, permissions: list<string>}
     */
    private function snapshot(Role $role): array
    {
        return [
            'max_discount_percent' => $role->max_discount_percent,
            'permissions' => $role->permissions()->orderBy('code')->pluck('code')->all(),
        ];
    }
}
