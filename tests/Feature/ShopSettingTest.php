<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\ShopSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShopSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShopSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, ShopSettingSeeder::class]);
        Storage::fake('public');
    }

    public function test_a_cashier_cannot_view_or_update_settings(): void
    {
        $this->actingAs(User::factory()->withRole(RoleName::Cashier)->create());

        $this->get(route('settings.edit'))->assertForbidden();
        $this->put(route('settings.update'), $this->input(['pharmacy_name' => 'Hacked']))->assertForbidden();

        $this->assertNotSame('Hacked', ShopSetting::sole()->pharmacy_name);
    }

    public function test_an_update_is_saved_and_audited(): void
    {
        $admin = $this->actingAsAdmin();

        $this->get(route('settings.edit'))->assertOk()->assertSee('Your Pharmacy Name');
        $this->put(route('settings.update'), $this->input(['pharmacy_name' => 'City Pharmacy', 'default_tax_percent' => '7.5']))
            ->assertRedirect(route('settings.edit'))->assertSessionHasNoErrors();

        $this->assertSame('City Pharmacy', ShopSetting::sole()->pharmacy_name);
        $log = AuditLog::sole();
        $this->assertSame(['SETTINGS_UPDATED', $admin->id, 'shop_settings', 1], [$log->action, $log->user_id, $log->entity_type, $log->entity_id]);
        $this->assertEquals(['pharmacy_name' => 'Your Pharmacy Name', 'default_tax_percent' => '0.00'], $log->old_values);
        $this->assertEquals(['pharmacy_name' => 'City Pharmacy', 'default_tax_percent' => '7.50'], $log->new_values);
    }

    public function test_saving_without_changes_is_not_audited(): void
    {
        $this->actingAsAdmin();

        $this->put(route('settings.update'), $this->input())->assertSessionHasNoErrors();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_a_new_logo_replaces_the_old_file(): void
    {
        $this->actingAsAdmin();

        $this->put(route('settings.update'), $this->input(['logo' => $this->png('first.png')]))->assertSessionHasNoErrors();
        $first = Str::after(ShopSetting::sole()->logo_url, '/storage/');
        Storage::disk('public')->assertExists($first);

        $this->put(route('settings.update'), $this->input(['logo' => $this->png('second.png')]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists(Str::after(ShopSetting::sole()->logo_url, '/storage/'));
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->actingAsAdmin();

        $this->put(route('settings.update'), $this->input([
            'pharmacy_name' => '', 'receipt_width_mm' => '70', 'default_tax_percent' => '-1', 'auto_backup_time' => '25:00',
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>'),
        ]))->assertSessionHasErrors(['pharmacy_name', 'receipt_width_mm', 'default_tax_percent', 'auto_backup_time', 'logo']);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->withRole(RoleName::Admin)->create();
        $this->actingAs($admin);

        return $admin;
    }

    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return [
            'pharmacy_name' => 'Your Pharmacy Name', 'drug_license_no' => 'Not set', 'phone' => 'Not set', 'email' => '',
            'address' => 'Not set', 'currency_symbol' => '৳', 'default_tax_percent' => '0.00', 'invoice_prefix' => 'INV-',
            'return_prefix' => 'RET-', 'po_prefix' => 'PO-', 'receipt_width_mm' => '80', 'receipt_footer_note' => '',
            'expiry_alert_days' => '60', 'allow_no_invoice_return' => '1', 'auto_backup_enabled' => '1', 'auto_backup_time' => '02:00',
            ...$overrides,
        ];
    }
}
