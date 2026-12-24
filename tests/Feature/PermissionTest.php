<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\User;
use App\Services\AuditService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Route::middleware(['web', 'auth', 'permission:stock.adjust'])->get('/_test/stock', fn () => 'allowed');
    }

    public function test_the_middleware_follows_the_role_permissions(): void
    {
        $cashier = User::factory()->withRole(RoleName::Cashier)->create();

        $this->get('/_test/stock')->assertRedirect(route('login'));
        $this->actingAs($cashier)->get('/_test/stock')->assertForbidden();

        $cashier->role->permissions()->attach(Permission::firstWhere('code', 'stock.adjust'));

        $this->actingAs($cashier->fresh())->get('/_test/stock')->assertOk();
    }

    public function test_an_admin_has_every_permission(): void
    {
        $admin = User::factory()->withRole(RoleName::Admin)->create();

        foreach (PermissionCode::cases() as $permission) {
            $this->assertTrue($admin->can($permission->value));
        }
    }

    public function test_log_audit_records_the_change(): void
    {
        $user = User::factory()->create();

        app(AuditService::class)->logAudit($user->id, 'PRICE_CHANGED', 'medicines', 7, ['mrp' => '1.00'], ['mrp' => '2.00'], '10.0.0.1');

        $log = AuditLog::sole();
        $this->assertSame([$user->id, 'PRICE_CHANGED', 'medicines', 7, '10.0.0.1'], [$log->user_id, $log->action, $log->entity_type, $log->entity_id, $log->ip_address]);
        $this->assertSame([['mrp' => '1.00'], ['mrp' => '2.00']], [$log->old_values, $log->new_values]);
    }
}
