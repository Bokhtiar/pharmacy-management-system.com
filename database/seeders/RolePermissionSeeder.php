<?php

namespace Database\Seeders;

use App\Enums\PermissionCode;
use App\Enums\RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Create the default roles and permissions. Safe to run again: permissions
     * and discount limits set from the Roles page are left as they are.
     */
    public function run(): void
    {
        foreach (PermissionCode::cases() as $code) {
            Permission::updateOrCreate(
                ['code' => $code->value],
                ['module' => $code->module(), 'description' => $code->description()],
            );
        }

        foreach (RoleName::cases() as $name) {
            Role::firstOrCreate(['name' => $name->value]);
        }

        Role::where('name', RoleName::Admin->value)->firstOrFail()
            ->permissions()->sync(Permission::pluck('id'));
    }
}
