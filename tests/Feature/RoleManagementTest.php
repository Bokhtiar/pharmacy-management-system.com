<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_a_cashier_cannot_view_or_change_roles(): void
    {
        $this->actingAs(User::factory()->withRole(RoleName::Cashier)->create());

        $this->get(route('roles.edit'))->assertForbidden();
        $this->put(route('roles.update'), $this->input())->assertForbidden();
    }

    public function test_an_admin_can_set_permissions_and_discount(): void
    {
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        $cashier = Role::firstWhere('name', 'cashier');
        $permission = Permission::firstWhere('code', 'pos.create');
        $input = $this->input();
        $input['roles'][$cashier->id] = ['max_discount_percent' => '5.5', 'permissions' => [(string) $permission->id]];

        $this->actingAs($admin)->get(route('roles.edit'))->assertOk()->assertSee('pos.create');
        $this->put(route('roles.update'), $input)->assertRedirect(route('roles.edit'))->assertSessionHasNoErrors();

        $this->assertSame('5.50', $cashier->fresh()->max_discount_percent);
        $this->assertSame(['pos.create'], $cashier->permissions()->pluck('code')->all());
        $this->assertSame(count(PermissionCode::cases()), $admin->role->permissions()->count());

        $log = AuditLog::sole();
        $this->assertSame(['ROLE_UPDATED', $cashier->id], [$log->action, $log->entity_id]);
        $this->assertEquals(['max_discount_percent' => '0.00', 'permissions' => []], $log->old_values);
        $this->assertEquals(['max_discount_percent' => '5.50', 'permissions' => ['pos.create']], $log->new_values);
    }

    public function test_invalid_or_partial_input_is_rejected(): void
    {
        $this->actingAs(User::factory()->withRole(RoleName::Admin)->create());
        $cashier = Role::firstWhere('name', 'cashier');

        $invalid = $this->input();
        $invalid['roles'][$cashier->id] = ['max_discount_percent' => '101', 'permissions' => ['999']];
        $this->put(route('roles.update'), $invalid)->assertSessionHasErrors(["roles.{$cashier->id}.max_discount_percent", "roles.{$cashier->id}.permissions.0"]);

        $partial = $this->input();
        unset($partial['roles'][$cashier->id]);
        $this->put(route('roles.update'), $partial)->assertSessionHasErrors("roles.{$cashier->id}");

        $this->assertSame(0, AuditLog::count());
    }

    public function test_a_non_admin_cannot_change_their_own_or_the_admin_role(): void
    {
        $manager = User::factory()->withRole(RoleName::Manager)->create();
        $manager->role->permissions()->attach(Permission::firstWhere('code', 'role.manage'));
        $input = $this->input();
        $input['roles'][$manager->role_id] = ['max_discount_percent' => '100', 'permissions' => Permission::pluck('id')->all()];
        $input['roles'][Role::firstWhere('name', 'admin')->id]['max_discount_percent'] = '1';

        $this->actingAs($manager->fresh())->put(route('roles.update'), $input)->assertSessionHasNoErrors();

        $this->assertSame(1, $manager->role->permissions()->count());
        $this->assertSame(0, AuditLog::count());
    }

    /**
     * @return array{roles: array<int, array<string, mixed>>}
     */
    private function input(): array
    {
        return ['roles' => Role::pluck('id')->mapWithKeys(fn (int $id): array => [$id => ['max_discount_percent' => '0']])->all()];
    }
}
