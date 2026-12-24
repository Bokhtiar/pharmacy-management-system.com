<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ShopSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pharmacy.admin' => [
            'full_name' => 'Shop Admin',
            'email' => 'admin@example.com',
            'phone' => '01700000000',
            'password' => 'admin-password',
        ]]);
    }

    public function test_it_creates_roles_permissions_admin_and_settings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(['admin', 'manager', 'pharmacist', 'cashier'], Role::pluck('name')->all());
        $this->assertEqualsCanonicalizing(array_column(PermissionCode::cases(), 'value'), Permission::pluck('code')->all());

        foreach (Role::withCount('permissions')->get() as $role) {
            $this->assertSame($role->name === 'admin' ? count(PermissionCode::cases()) : 0, $role->permissions_count);
            $this->assertSame('0.00', $role->max_discount_percent);
        }

        $admin = User::sole();
        $this->assertSame('admin', $admin->role->name);
        $this->assertTrue(Hash::check('admin-password', $admin->password_hash));
        $this->assertSame(1, ShopSetting::sole()->id);
    }

    public function test_running_it_again_keeps_changes_made_in_the_application(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cashier = Role::firstWhere('name', 'cashier');
        $cashier->update(['max_discount_percent' => 5]);
        $cashier->permissions()->attach(Permission::firstWhere('code', 'pos.create'));
        User::sole()->update(['password_hash' => 'changed-password']);
        ShopSetting::sole()->update(['pharmacy_name' => 'Real Pharmacy']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('5.00', $cashier->fresh()->max_discount_percent);
        $this->assertSame(1, $cashier->permissions()->count());
        $this->assertTrue(Hash::check('changed-password', User::sole()->password_hash));
        $this->assertSame('Real Pharmacy', ShopSetting::sole()->pharmacy_name);
    }

    public function test_the_admin_is_skipped_when_the_password_is_missing(): void
    {
        config(['pharmacy.admin.password' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
        $this->assertSame(4, Role::count());
    }
}
