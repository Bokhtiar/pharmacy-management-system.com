<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->withRole(RoleName::Admin)->create();
    }

    public function test_staff_without_permission_are_blocked(): void
    {
        $cashier = User::factory()->withRole(RoleName::Cashier)->create();
        $this->actingAs($cashier);

        $this->get(route('home'))->assertOk()->assertDontSee(route('staff.index'));
        $this->get(route('staff.index'))->assertForbidden();
        $this->post(route('staff.store'), $this->input())->assertForbidden();
        $this->put(route('staff.update', $cashier), $this->input())->assertForbidden();
        $this->delete(route('staff.destroy', $this->admin))->assertForbidden();
    }

    public function test_an_admin_can_create_staff(): void
    {
        $this->actingAs($this->admin)->get(route('staff.create'))->assertOk();
        $this->post(route('staff.store'), $this->input())->assertRedirect(route('staff.index'))->assertSessionHasNoErrors();

        $staff = User::firstWhere('email', 'rahim@example.com');
        $this->assertSame('cashier', $staff->role->name);
        $this->assertTrue(Hash::check('staff-password', $staff->password_hash));

        $log = AuditLog::sole();
        $this->assertSame(['USER_CREATED', $this->admin->id, $staff->id], [$log->action, $log->user_id, $log->entity_id]);
        $this->assertStringNotContainsString('password', json_encode($log->new_values));
        $this->get(route('staff.index'))->assertOk()->assertSee('Rahim');
    }

    public function test_staff_input_is_validated(): void
    {
        $this->actingAs($this->admin)->post(route('staff.store'), [
            ...$this->input(), 'full_name' => '', 'email' => $this->admin->email, 'role_id' => 999, 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['full_name', 'email', 'role_id', 'password']);

        $this->assertSame(1, User::count());
    }

    public function test_an_admin_can_change_role_and_deactivate_staff(): void
    {
        $staff = User::factory()->withRole(RoleName::Cashier)->create();
        $manager = Role::firstWhere('name', 'manager');

        $this->actingAs($this->admin)->get(route('staff.edit', $staff))->assertOk()->assertSee($staff->email);
        $this->put(route('staff.update', $staff), [
            'full_name' => $staff->full_name, 'email' => $staff->email, 'phone' => $staff->phone,
            'role_id' => $manager->id, 'is_active' => '0', 'password' => '', 'password_confirmation' => '',
        ])->assertSessionHasNoErrors()->assertRedirect(route('staff.index'));

        $staff->refresh();
        $this->assertSame($manager->id, $staff->role_id);
        $this->assertFalse($staff->is_active);
        $this->assertTrue(Hash::check('password', $staff->password_hash));
        $log = AuditLog::sole();
        $this->assertEqualsCanonicalizing(['role_id', 'is_active'], array_keys($log->old_values));
        $this->assertFalse($log->new_values['is_active']);
    }

    public function test_resetting_a_password_is_audited_without_the_password(): void
    {
        $staff = User::factory()->withRole(RoleName::Cashier)->create();

        $this->actingAs($this->admin)->put(route('staff.update', $staff), [
            ...$staff->only('full_name', 'email', 'phone', 'role_id'), 'is_active' => '1',
            'password' => 'brand-new-secret', 'password_confirmation' => 'brand-new-secret',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('brand-new-secret', $staff->fresh()->password_hash));
        $this->assertSame(['password_changed' => true], AuditLog::sole()->new_values);
    }

    public function test_staff_are_soft_deleted(): void
    {
        $staff = User::factory()->withRole(RoleName::Cashier)->create();

        $this->actingAs($this->admin)->delete(route('staff.destroy', $staff))->assertRedirect(route('staff.index'));

        $this->assertSoftDeleted($staff);
        $this->assertSame('USER_DELETED', AuditLog::sole()->action);
        $this->get(route('staff.edit', $staff))->assertNotFound();
    }

    public function test_admins_cannot_lock_themselves_out(): void
    {
        $input = [...$this->admin->only('full_name', 'email', 'phone', 'role_id'), 'is_active' => '1'];
        $this->actingAs($this->admin);

        $this->delete(route('staff.destroy', $this->admin))->assertForbidden();
        $this->put(route('staff.update', $this->admin), [...$input, 'is_active' => '0'])->assertSessionHasErrors('is_active');
        $this->put(route('staff.update', $this->admin), [...$input, 'role_id' => Role::firstWhere('name', 'cashier')->id])->assertSessionHasErrors('role_id');

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_a_manager_with_user_permission_cannot_touch_or_create_admins(): void
    {
        $manager = User::factory()->withRole(RoleName::Manager)->create();
        $manager->role->permissions()->attach(Permission::firstWhere('code', 'user.manage'));
        $this->actingAs($manager->fresh());

        $this->get(route('staff.index'))->assertOk();
        $this->get(route('staff.edit', $this->admin))->assertForbidden();
        $this->put(route('staff.update', $this->admin), $this->input())->assertForbidden();
        $this->delete(route('staff.destroy', $this->admin))->assertForbidden();
        $this->post(route('staff.store'), [...$this->input(), 'role_id' => $this->admin->role_id])->assertSessionHasErrors('role_id');
        $this->post(route('staff.store'), $this->input())->assertSessionHasNoErrors();
    }

    /**
     * @return array<string, mixed>
     */
    private function input(): array
    {
        return [
            'full_name' => 'Rahim', 'email' => 'rahim@example.com', 'phone' => '01800000000',
            'role_id' => Role::firstWhere('name', 'cashier')->id, 'is_active' => '1',
            'password' => 'staff-password', 'password_confirmation' => 'staff-password',
        ];
    }
}
