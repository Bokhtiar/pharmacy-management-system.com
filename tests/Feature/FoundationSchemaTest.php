<?php

namespace Tests\Feature;

use App\Enums\LoginEventType;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ShopSetting;
use App\Models\User;
use App\Models\UserLoginLog;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FoundationSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $columns
     */
    #[DataProvider('tables')]
    public function test_tables_have_exactly_the_columns_in_schema_md(string $table, array $columns): void
    {
        $this->assertEqualsCanonicalizing($columns, Schema::getColumnListing($table));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function tables(): array
    {
        return [
            'roles' => ['roles', ['id', 'name', 'description', 'max_discount_percent', 'created_at', 'updated_at']],
            'permissions' => ['permissions', ['id', 'code', 'module', 'description']],
            'role_permissions' => ['role_permissions', ['role_id', 'permission_id']],
            'users' => ['users', ['id', 'role_id', 'full_name', 'email', 'phone', 'password_hash', 'remember_token', 'is_active', 'last_login_at', 'created_at', 'updated_at', 'deleted_at']],
            'user_login_logs' => ['user_login_logs', ['id', 'user_id', 'attempted_email', 'event_type', 'ip_address', 'user_agent', 'created_at']],
            'shop_settings' => ['shop_settings', ['id', 'pharmacy_name', 'drug_license_no', 'phone', 'email', 'address', 'logo_url', 'currency_symbol', 'default_tax_percent', 'invoice_prefix', 'return_prefix', 'po_prefix', 'receipt_width_mm', 'receipt_footer_note', 'expiry_alert_days', 'allow_no_invoice_return', 'auto_backup_enabled', 'auto_backup_time', 'updated_at']],
            'audit_logs' => ['audit_logs', ['id', 'user_id', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values', 'ip_address', 'created_at']],
        ];
    }

    public function test_a_role_can_be_given_permissions(): void
    {
        $role = Role::factory()->create();
        $permission = Permission::create(['code' => 'settings.manage', 'module' => 'settings']);

        $role->permissions()->attach($permission);

        $this->assertTrue($role->permissions()->first()->is($permission));
        $this->assertTrue($permission->roles()->first()->is($role));
    }

    public function test_a_role_with_users_cannot_be_deleted(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        $user->role->delete();
    }

    public function test_a_user_authenticates_against_password_hash(): void
    {
        $user = User::factory()->create(['password_hash' => 'correct-password']);

        $this->assertNotSame('correct-password', $user->password_hash);
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => 'wrong-password']));
        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => 'correct-password']));
        $this->assertArrayNotHasKey('password_hash', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_deleting_a_user_keeps_the_row_and_its_history(): void
    {
        $user = User::factory()->create();
        $log = UserLoginLog::create(['user_id' => $user->id, 'event_type' => LoginEventType::Logout]);

        $user->delete();

        $this->assertSoftDeleted($user);
        $this->assertTrue($log->fresh()->user->is($user));
    }

    public function test_a_failed_login_can_be_logged_without_a_user(): void
    {
        $log = UserLoginLog::create([
            'user_id' => null,
            'attempted_email' => 'unknown@example.com',
            'event_type' => LoginEventType::LoginFailed,
        ]);

        $this->assertNull($log->fresh()->user_id);
        $this->assertSame('unknown@example.com', $log->fresh()->attempted_email);
        $this->assertSame(LoginEventType::LoginFailed, $log->fresh()->event_type);
        $this->assertNotNull($log->fresh()->created_at);
    }

    public function test_shop_settings_use_the_documented_defaults_and_allow_only_one_row(): void
    {
        $required = ['pharmacy_name' => 'Test', 'drug_license_no' => 'DL-1', 'phone' => '01', 'address' => 'Dhaka'];
        $settings = ShopSetting::create($required)->fresh();

        $this->assertSame(1, $settings->id);
        $this->assertSame('৳', $settings->currency_symbol);
        $this->assertSame('0.00', $settings->default_tax_percent);
        $this->assertSame(['INV-', 'RET-', 'PO-'], [$settings->invoice_prefix, $settings->return_prefix, $settings->po_prefix]);
        $this->assertSame([80, 60, '02:00'], [$settings->receipt_width_mm, $settings->expiry_alert_days, $settings->auto_backup_time]);
        $this->assertTrue($settings->allow_no_invoice_return);
        $this->assertTrue($settings->auto_backup_enabled);

        $this->expectException(QueryException::class);

        ShopSetting::create($required);
    }

    public function test_audit_logs_store_old_and_new_values(): void
    {
        $user = User::factory()->create();

        $log = AuditLog::create([
            'user_id' => $user->id,
            'action' => 'ROLE_UPDATED',
            'entity_type' => 'roles',
            'entity_id' => $user->role_id,
            'old_values' => ['max_discount_percent' => '0.00'],
            'new_values' => ['max_discount_percent' => '5.00'],
        ])->fresh();

        $this->assertSame(['max_discount_percent' => '0.00'], $log->old_values);
        $this->assertSame(['max_discount_percent' => '5.00'], $log->new_values);
        $this->assertTrue($log->user->is($user));
    }
}
