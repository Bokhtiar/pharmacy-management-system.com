<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\ActsAsStaff;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use ActsAsStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
    }

    public function test_the_audit_log_shows_before_and_after_and_can_be_filtered(): void
    {
        $admin = $this->actingAsAdmin();
        $other = User::factory()->create();
        $audit = app(AuditService::class);
        $audit->logAudit($admin->id, 'ROLE_UPDATED', 'roles', Role::first()->id, ['max_discount_percent' => '0.00'], ['max_discount_percent' => '7.50']);
        $audit->logAudit($other->id, 'SALE_VOIDED', 'sales', 12, ['status' => 'COMPLETED'], ['status' => '<b>VOID</b>', 'reason' => 'Wrong item']);

        $this->get(route('audit-logs.index'))->assertOk()->assertSeeInOrder(['Wrong item', '0.00', '7.50'])->assertSee('<b>VOID</b>');
        $this->get(route('audit-logs.index', ['action' => 'ROLE_UPDATED']))->assertSee('7.50')->assertDontSee('Wrong item');
        $this->get(route('audit-logs.index', ['user_id' => $other->id]))->assertSee('Wrong item')->assertDontSee('7.50');
        $this->get(route('audit-logs.index', ['entity_type' => 'sales']))->assertSee('Wrong item')->assertDontSee('7.50');
        $this->get(route('audit-logs.index', ['to' => today()->subDay()->format('Y-m-d')]))->assertSee('Nothing found');
    }

    public function test_login_history_lists_failed_attempts(): void
    {
        $this->post(route('login.store'), ['email' => 'stranger@example.com', 'password' => 'x']);
        $this->actingAsAdmin();

        $this->get(route('login-history.index'))->assertOk()->assertSee('stranger@example.com');
        $this->get(route('login-history.index', ['event_type' => 'LOGOUT']))->assertDontSee('stranger@example.com');
    }

    public function test_admin_pages_need_permission(): void
    {
        $this->actingAsCashier(PermissionCode::PosCreate);

        foreach (['audit-logs.index', 'login-history.index', 'backups.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->post(route('backups.store'))->assertForbidden();
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get(route('login'))->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderContains('Content-Security-Policy', "default-src 'self'");
    }

    public function test_the_indexes_of_schema_md_exist(): void
    {
        $expected = [
            'user_login_logs' => [['user_id'], ['created_at']],
            'medicines' => [['brand_name'], ['generic_name'], ['barcode']],
            'medicine_units' => [['medicine_id', 'unit_name']],
            'medicine_batches' => [['medicine_id', 'batch_number'], ['medicine_id', 'status', 'expiry_date'], ['expiry_date']],
            'stock_movements' => [['medicine_id'], ['batch_id'], ['created_at']],
            'stock_adjustments' => [['created_at']],
            'suppliers' => [['name']],
            'purchases' => [['supplier_id'], ['purchase_date'], ['supplier_id', 'invoice_no']],
            'purchase_items' => [['purchase_id']],
            'purchase_returns' => [['supplier_id']],
            'supplier_ledger' => [['supplier_id'], ['created_at']],
            'customers' => [['phone']],
            'customer_ledger' => [['customer_id'], ['created_at']],
            'sales' => [['invoice_no'], ['shift_id'], ['cashier_id'], ['sold_at']],
            'sale_items' => [['sale_id'], ['medicine_id']],
            'sale_returns' => [['created_at']],
            'sale_return_items' => [['sale_return_id']],
            'sale_payments' => [['sale_id'], ['paid_at']],
            'cash_register_shifts' => [['opened_at']],
            'expenses' => [['expense_date']],
            'audit_logs' => [['user_id'], ['created_at']],
            'backup_logs' => [['created_at']],
        ];

        foreach ($expected as $table => $indexes) {
            $actual = array_column(Schema::getIndexes($table), 'columns');

            foreach ($indexes as $columns) {
                $this->assertContains($columns, $actual, "{$table}: ".implode(', ', $columns));
            }
        }
    }
}
