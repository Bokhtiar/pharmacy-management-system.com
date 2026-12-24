<?php

namespace Tests\Concerns;

use App\Enums\PermissionCode;
use App\Enums\RoleName;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

trait ActsAsStaff
{
    protected function seedDefaults(): void
    {
        config(['pharmacy.admin' => ['full_name' => 'Seeded Admin', 'email' => 'seeded@example.com', 'phone' => '01', 'password' => 'admin-password']]);
        $this->seed(DatabaseSeeder::class);
    }

    protected function actingAsAdmin(): User
    {
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        $this->actingAs($admin);

        return $admin;
    }

    /**
     * Log in as a cashier whose role has only the given permissions.
     */
    protected function actingAsCashier(PermissionCode ...$permissions): User
    {
        $cashier = User::factory()->withRole(RoleName::Cashier)->create();
        $cashier->role->permissions()->sync(Permission::whereIn('code', array_column($permissions, 'value'))->pluck('id'));
        $this->actingAs($cashier->fresh());

        return $cashier;
    }
}
