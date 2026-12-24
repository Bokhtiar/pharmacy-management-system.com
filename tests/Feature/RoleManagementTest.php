<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShopSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, ShopSettingSeeder::class]);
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

    public function test_the_page_is_grouped_like_the_sidebar_with_select_all_boxes(): void
    {
        $cashier = Role::firstWhere('name', 'cashier');

        $this->actingAs(User::factory()->withRole(RoleName::Admin)->create())->get(route('roles.edit'))->assertOk()
            ->assertSee('Select all')
            ->assertSeeInOrder(['Counter', 'pos.create', 'Inventory', 'stock.adjust', 'Purchasing', 'purchase.create', 'Office', 'report.view'])
            ->assertSee('data-check-all="'.$cashier->id.'"', false)
            ->assertSee('data-check-group="'.$cashier->id.':Inventory"', false);
    }

    public function test_the_menus_shown_for_a_permission_match_the_real_sidebar(): void
    {
        $cashier = User::factory()->withRole(RoleName::Cashier)->create();

        foreach (PermissionCode::cases() as $code) {
            $cashier->role->permissions()->sync(Permission::where('code', $code->value)->pluck('id'));
            $sidebar = str($this->actingAs($cashier->fresh())->get(route('home'))->assertOk()->getContent())->betweenFirst('<nav aria-label="Main">', '</nav>');
            preg_match_all('/<span>([^<]+)<\/span>/', $sidebar, $labels);

            $this->assertSame(['Dashboard', ...array_keys($code->menus())], $labels[1], $code->value);
        }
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
