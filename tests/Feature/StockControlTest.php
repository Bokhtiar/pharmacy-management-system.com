<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\PermissionCode;
use App\Enums\StockAuditStatus;
use App\Models\AuditLog;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Rack;
use App\Models\StockAdjustment;
use App\Models\StockAudit;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\SaleService;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsStaff;
use Tests\Concerns\BuildsStock;
use Tests\TestCase;

class StockControlTest extends TestCase
{
    use ActsAsStaff, BuildsStock, RefreshDatabase;

    private Medicine $medicine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        $this->actingAsAdmin();
        $this->medicine = Medicine::factory()->create();
    }

    public function test_stock_control_needs_permission(): void
    {
        $this->actingAsCashier();

        foreach (['expiry.index', 'adjustments.index', 'stock-audits.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->post(route('expiry.write-off'))->assertForbidden();
    }

    public function test_the_scheduled_check_marks_expired_batches(): void
    {
        $expired = $this->expired($this->stock($this->medicine, 10, 'OLD'));
        $valid = $this->stock($this->medicine, 10, 'NEW');

        $this->artisan('stock:mark-expired')->expectsOutput('1 batches marked as expired.')->assertSuccessful();

        $this->assertSame([BatchStatus::Expired, BatchStatus::Active], [$expired->fresh()->status, $valid->fresh()->status]);
        $this->post(route('expiry.check'))->assertSessionHas('status', '0 batches marked as expired.');
    }

    public function test_expiry_tabs_group_batches(): void
    {
        $supplier = Supplier::factory()->create();
        $this->expired($this->stock($this->medicine, 10, 'GONE', supplier: $supplier));
        $this->stock($this->medicine, 10, 'IN20', 20);
        $this->stock($this->medicine, 10, 'IN50', 50);
        $this->stock($this->medicine, 10, 'IN80', 80);
        $this->stock($this->medicine, 10, 'IN200', 200);

        $this->get(route('expiry.index'))->assertOk()->assertSee('GONE')->assertDontSee('IN20')->assertSee("supplier_id={$supplier->id}", false);
        $this->get(route('expiry.index', ['tab' => 30]))->assertSee('IN20')->assertDontSee('IN50')->assertDontSee('GONE');
        $this->get(route('expiry.index', ['tab' => 60]))->assertSee('IN50')->assertDontSee('IN80');
        $this->get(route('expiry.index', ['tab' => 90]))->assertSee('IN80')->assertDontSee('IN200');
    }

    public function test_writing_off_expired_stock_records_the_loss(): void
    {
        $batch = $this->expired($this->stock($this->medicine, 30, 'OLD', cost: '1.25'));
        $valid = $this->stock($this->medicine, 10, 'NEW');

        $this->post(route('expiry.write-off'))->assertSessionHasNoErrors();

        $this->assertSame([0, BatchStatus::Depleted, 10], [$batch->fresh()->qty_available, $batch->fresh()->status, $valid->fresh()->qty_available]);
        $movement = StockMovement::where('batch_id', $batch->id)->latest('id')->first();
        $this->assertSame(['EXPIRY_WRITEOFF', -30, 0], [$movement->movement_type->value, $movement->qty_delta_base, $movement->qty_after_base]);
        $adjustment = StockAdjustment::sole();
        $this->assertSame(['EXPIRED_WRITEOFF', '37.50'], [$adjustment->reason_type->value, $adjustment->loss_value]);
        $this->assertSame('STOCK_ADJUSTED', AuditLog::sole()->action);
        $this->get(route('adjustments.index'))->assertOk()->assertSee('37.50');
    }

    public function test_damaged_stock_can_be_removed(): void
    {
        $batch = $this->stock($this->medicine, 10, cost: '2.00');
        $send = fn (array $more) => $this->post(route('adjustments.store'), ['batch_id' => $batch->id, 'reason_type' => 'DAMAGE', 'quantity' => 4, ...$more]);

        $send(['quantity' => 11])->assertSessionHasErrors('stock');
        $send(['reason_type' => 'EXPIRED_WRITEOFF'])->assertSessionHasErrors('reason_type');
        $send(['reason_type' => 'OTHER'])->assertSessionHasErrors('notes');
        $send([])->assertSessionHasNoErrors();

        $this->assertSame([6, '8.00'], [$batch->fresh()->qty_available, StockAdjustment::sole()->loss_value]);
        $this->get(route('batches.show', $batch))->assertOk()->assertSee('Adjustment out');
    }

    public function test_stock_can_be_removed_from_the_adjustments_page(): void
    {
        $this->stock($this->medicine, 10, 'EMPTY')->update(['qty_available' => 0]);
        $batch = $this->stock($this->medicine, 30, 'KEEP', cost: '1.25');

        $this->get(route('adjustments.index'))->assertOk()->assertSee('data-remove-stock', false);
        $this->getJson(route('adjustments.batches', ['q' => $this->medicine->brand_name]))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $batch->id)->assertJsonPath('data.0.stock', 30)->assertJsonPath('data.0.expired', false);
        $this->getJson(route('adjustments.batches', ['q' => 'no such medicine']))->assertOk()->assertJsonCount(0, 'data');

        $data = ['batch_id' => $batch->id, 'reason_type' => 'LOST', 'quantity' => 4];
        $this->postJson(route('adjustments.store'), ['quantity' => 31] + $data)->assertUnprocessable();
        $this->assertSame(30, $batch->fresh()->qty_available);

        $this->postJson(route('adjustments.store'), $data)->assertCreated();
        $this->assertSame(26, $batch->fresh()->qty_available);
        $this->get(route('adjustments.index'))->assertSee('Stock removed. Loss: 5.00.');

        $this->actingAsCashier();
        $this->getJson(route('adjustments.batches'))->assertForbidden();
    }

    public function test_an_approved_audit_makes_stock_match_the_count(): void
    {
        $rack = Rack::create(['code' => 'A-01']);
        $this->medicine->update(['rack_id' => $rack->id]);
        $less = $this->stock($this->medicine, 100, 'LESS', cost: '2.00');
        $more = $this->stock($this->medicine, 50, 'MORE', cost: '1.00');
        $elsewhere = $this->stock(Medicine::factory()->create(), 10, 'ELSE');

        $this->post(route('stock-audits.store'), ['rack_id' => $rack->id])->assertSessionHasNoErrors();
        $this->post(route('stock-audits.store'))->assertSessionHasErrors('rack_id');
        $audit = StockAudit::sole();
        $this->assertSame(2, $audit->items()->count());
        $items = $audit->items()->pluck('id', 'batch_id');
        $this->put(route('stock-audits.update', $audit), ['counts' => [$items[$less->id] => 95, $items[$more->id] => 52]])->assertSessionHasNoErrors();
        $this->get(route('stock-audits.show', [$audit, 'variance' => 1]))->assertOk()->assertSee('-10.00')->assertSee('-8.00');
        $this->assertSame(100, $less->fresh()->qty_available);

        // A sale during the audit must not be lost.
        $shift = $this->actingAsAdmin();
        app(ShiftService::class)->open($shift, '0', null);
        app(SaleService::class)->complete(['lines' => [['medicine_id' => $this->medicine->id, 'unit_id' => $this->unitId($this->medicine, 'Piece'), 'qty' => 3]], 'payments' => [['payment_method' => 'CASH', 'amount' => '6']]], $shift);

        $this->patch(route('stock-audits.approve', $audit))->assertSessionHasNoErrors();

        $this->assertSame([92, 52, 10], [$less->fresh()->qty_available, $more->fresh()->qty_available, $elsewhere->fresh()->qty_available]);
        $this->assertSame([-5, 2], StockMovement::where('movement_type', 'AUDIT_CORRECTION')->orderBy('id')->pluck('qty_delta_base')->all());
        $this->assertSame(StockAuditStatus::Completed, $audit->fresh()->status);
        $this->assertSame('AUDIT_APPROVED', AuditLog::latest('id')->first()->action);
        $this->patch(route('stock-audits.approve', $audit))->assertSessionHasErrors('status');
        $this->get(route('stock-audits.index'))->assertOk();
    }

    public function test_only_approvers_can_approve_an_audit(): void
    {
        $batch = $this->stock($this->medicine, 10);
        $this->actingAsCashier(PermissionCode::StockAdjust);
        $this->post(route('stock-audits.store'))->assertSessionHasNoErrors();
        $audit = StockAudit::sole();

        $this->patch(route('stock-audits.approve', $audit))->assertForbidden();
        $this->patch(route('stock-audits.cancel', $audit))->assertSessionHasNoErrors();
        $this->put(route('stock-audits.update', $audit), ['counts' => [$audit->items()->sole()->id => 1]])->assertSessionHasErrors('status');
        $this->assertSame(10, $batch->fresh()->qty_available);
    }

    private function expired(MedicineBatch $batch): MedicineBatch
    {
        $batch->forceFill(['expiry_date' => today()])->save();

        return $batch;
    }
}
