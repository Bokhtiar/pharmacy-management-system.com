<?php

namespace Tests\Feature;

use App\Enums\BackupStatus;
use App\Models\AuditLog;
use App\Models\BackupLog;
use App\Models\Customer;
use App\Models\ShopSetting;
use App\Services\BackupService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsStaff;
use Tests\TestCase;

/**
 * Restoring replaces tables, which cannot run inside the usual test transaction.
 */
class BackupTest extends TestCase
{
    use ActsAsStaff, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        Storage::fake('local');
    }

    public function test_a_failed_backup_is_logged(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $this->markTestSkipped('Only other databases fail.');
        }

        $this->actingAsAdmin();
        $this->post(route('backups.store'))->assertSessionHasErrors('backup');

        $this->assertSame([BackupStatus::Failed, 0], [BackupLog::sole()->status, BackupLog::sole()->size_bytes]);
        $this->get(route('backups.index'))->assertOk()->assertSee('Backups need a MySQL database.');
    }

    public function test_a_backup_can_be_made_downloaded_and_restored(): void
    {
        $this->needsMySql();
        $this->actingAsAdmin();
        $notes = "Line one\nIt's \"quoted\" \\ ও বাংলা;";
        Customer::create(['full_name' => 'Before', 'phone' => '1', 'notes' => $notes]);

        $this->post(route('backups.store'))->assertSessionHasNoErrors();
        $backup = BackupLog::sole();
        Storage::disk('local')->assertExists($backup->storage_path);
        $this->assertSame([BackupStatus::Success, true], [$backup->status, $backup->size_bytes > 1000]);
        $this->get(route('backups.download', $backup))->assertOk()->assertDownload($backup->file_name);
        $this->get(route('backups.index'))->assertOk()->assertSee($backup->file_name);

        Customer::first()->update(['full_name' => 'After', 'notes' => null]);
        Customer::create(['full_name' => 'New', 'phone' => '2']);
        $restore = fn (array $input) => $this->post(route('backups.restore', $backup), $input);

        $restore(['confirmation' => 'yes', 'current_password' => 'password'])->assertSessionHasErrors('confirmation');
        $restore(['confirmation' => 'RESTORE', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame(2, Customer::count());
        $restore(['confirmation' => 'RESTORE', 'current_password' => 'password'])->assertSessionHasNoErrors();

        $this->assertSame(['Before', $notes], [Customer::sole()->full_name, Customer::sole()->notes]);
        $this->assertSame(2, BackupLog::count());
        $this->assertSame('BACKUP_RESTORED', AuditLog::sole()->action);
        $this->assertFalse(app()->isDownForMaintenance());

        // Foreign keys still work after the restore.
        $this->expectException(QueryException::class);
        DB::table('sales')->insert(['invoice_no' => 'X', 'shift_id' => 999, 'cashier_id' => 999, 'status' => 'HOLD', 'subtotal' => 0, 'grand_total' => 0]);
    }

    public function test_damaged_files_and_other_versions_are_refused(): void
    {
        $this->needsMySql();
        $this->actingAsAdmin();
        $this->post(route('backups.store'));
        $backup = BackupLog::sole();
        $input = ['confirmation' => 'RESTORE', 'current_password' => 'password'];
        $content = gzdecode(Storage::disk('local')->get($backup->storage_path));

        Storage::disk('local')->put($backup->storage_path, gzencode(substr($content, 0, -30)));
        $this->post(route('backups.restore', $backup), $input)->assertSessionHasErrors('restore');
        Storage::disk('local')->put($backup->storage_path, gzencode(preg_replace('/schema=\w+/', 'schema=old', $content, 1)));
        $this->post(route('backups.restore', $backup), $input)->assertSessionHasErrors('restore');

        $this->assertSame(1, BackupLog::count());
    }

    public function test_the_daily_backup_follows_the_shop_settings(): void
    {
        $settings = ShopSetting::sole();
        $service = app(BackupService::class);

        $this->travelTo(today()->setTime(1, 59));
        $this->assertNull($service->runScheduled());

        $settings->update(['auto_backup_enabled' => false]);
        $this->travelTo(today()->setTime(2, 0));
        $this->assertNull($service->runScheduled());

        $settings->update(['auto_backup_enabled' => true]);
        $this->artisan('backup:auto');
        $this->artisan('backup:auto')->expectsOutput('No backup is due.');
        $this->assertSame([1, 'AUTO', null], [BackupLog::count(), BackupLog::sole()->backup_type->value, BackupLog::sole()->created_by]);
    }

    private function needsMySql(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Backups need MySQL.');
        }
    }
}
