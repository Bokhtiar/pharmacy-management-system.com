<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\StockMovementType;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Purchase;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsStaff;
use Tests\Concerns\BuildsStock;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    use ActsAsStaff, BuildsStock, RefreshDatabase;

    private Medicine $medicine;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        $this->actingAsAdmin();
        $this->medicine = Medicine::factory()->create();
        $this->supplier = Supplier::factory()->create();
    }

    public function test_purchasing_needs_permission(): void
    {
        $this->actingAsCashier();

        foreach (['suppliers.index', 'purchases.index', 'purchase-orders.index', 'purchase-returns.index', 'batches.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->post(route('purchases.store'), $this->input())->assertForbidden();
    }

    public function test_two_boxes_and_ten_bonus_pieces_add_210_base_units(): void
    {
        $this->post(route('purchases.store'), $this->input(['paid_amount' => '100']))->assertSessionHasNoErrors()->assertRedirect(route('purchases.show', Purchase::sole()));

        $batch = MedicineBatch::sole();
        $this->assertSame(210, $batch->qty_available);
        $this->assertSame('0.9524', $batch->purchase_price_base); // 200.00 paid for 210 pieces
        $this->assertSame('1.5000', $batch->mrp_base);

        $movement = StockMovement::sole();
        $this->assertSame([210, 210, StockMovementType::Purchase, 'purchase'], [$movement->qty_delta_base, $movement->qty_after_base, $movement->movement_type, $movement->reference_type]);

        $purchase = Purchase::sole();
        $this->assertSame(['200.00', '100.00', '100.00'], [$purchase->grand_total, $purchase->paid_amount, $purchase->due_amount]);
        $this->assertSame('100.00', $this->supplier->fresh()->current_due);

        foreach ([route('purchases.show', $purchase), route('purchases.index'), route('suppliers.show', $this->supplier), route('suppliers.index'), route('batches.show', $batch), route('batches.index', ['state' => 'available'])] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_invoice_discount_and_vat_are_part_of_the_cost(): void
    {
        $this->post(route('purchases.store'), $this->input(['discount_amount' => '20', 'tax_amount' => '30'], ['bonus_qty_base' => 0, 'discount_amount' => '10', 'tax_amount' => '5']))->assertSessionHasNoErrors();

        $purchase = Purchase::sole();
        $this->assertSame(['195.00', '205.00'], [$purchase->subtotal, $purchase->grand_total]);
        $this->assertSame('1.0250', MedicineBatch::sole()->purchase_price_base);
    }

    public function test_buying_the_same_batch_again_averages_the_cost(): void
    {
        $this->post(route('purchases.store'), $this->input([], ['bonus_qty_base' => 0]));
        $this->post(route('purchases.store'), $this->input(['invoice_no' => 'INV-2'], ['bonus_qty_base' => 0, 'purchase_price_per_unit' => '200']))->assertSessionHasNoErrors();

        $batch = MedicineBatch::sole();
        $this->assertSame([400, '1.5000'], [$batch->qty_available, $batch->purchase_price_base]);

        $this->post(route('purchases.store'), $this->input(['invoice_no' => 'INV-3'], ['expiry_date' => today()->addYears(3)->format('Y-m-d')]))->assertSessionHasErrors('lines');
        $this->assertSame(2, Purchase::count());
        $this->assertSame('600.00', $this->supplier->fresh()->current_due);
    }

    public function test_the_same_supplier_invoice_is_blocked(): void
    {
        $this->post(route('purchases.store'), $this->input());
        $this->post(route('purchases.store'), $this->input())->assertSessionHasErrors('invoice_no');
        $this->post(route('purchases.store'), $this->input(['supplier_id' => Supplier::factory()->create()->id]))->assertSessionHasNoErrors();

        $this->assertSame(2, Purchase::count());
    }

    public function test_invalid_purchases_change_nothing(): void
    {
        $other = Medicine::factory()->create();

        $this->post(route('purchases.store'), $this->input([], ['expiry_date' => today()->format('Y-m-d')]))->assertSessionHasErrors('lines.0.expiry_date');
        $this->post(route('purchases.store'), $this->input([], ['unit_id' => $this->unitId($other, 'Box')]))->assertSessionHasErrors('lines');
        $this->post(route('purchases.store'), $this->input(['paid_amount' => '500']))->assertSessionHasErrors('paid_amount');
        $this->get(route('purchases.create'))->assertOk();

        $this->assertSame([0, 0, 0], [Purchase::count(), MedicineBatch::count(), StockMovement::count()]);
    }

    public function test_supplier_due_follows_purchase_payment_and_return(): void
    {
        $this->post(route('suppliers.store'), ['name' => 'Square', 'phone' => '017', 'opening_balance' => '50'])->assertSessionHasNoErrors();
        $supplier = Supplier::firstWhere('name', 'Square');
        $this->assertSame('50.00', $supplier->current_due);

        $this->post(route('purchases.store'), $this->input(['supplier_id' => $supplier->id], ['bonus_qty_base' => 0]));
        $this->assertSame('250.00', $supplier->fresh()->current_due);

        $this->post(route('suppliers.pay', $supplier), ['amount' => '300', 'payment_method' => 'BANK'])->assertSessionHasErrors('amount');
        $this->post(route('suppliers.pay', $supplier), ['amount' => '120.50', 'payment_method' => 'BANK'])->assertSessionHasNoErrors();
        $this->assertSame('129.50', $supplier->fresh()->current_due);

        $batch = MedicineBatch::sole();
        $this->get(route('purchase-returns.create', ['purchase_id' => Purchase::sole()->id]))->assertOk()->assertSee($batch->batch_number);
        $return = ['supplier_id' => $supplier->id, 'purchase_id' => Purchase::sole()->id, 'reason' => 'Damaged box', 'quantities' => [$batch->id => '30']];
        $this->post(route('purchase-returns.store'), $return)->assertSessionHasNoErrors();

        $this->assertSame('99.50', $supplier->fresh()->current_due);
        $this->assertSame(170, $batch->fresh()->qty_available);
        $this->assertSame(-30, StockMovement::where('movement_type', 'PURCHASE_RETURN')->sole()->qty_delta_base);
        $this->assertSame(['50.00', '250.00', '129.50', '99.50'], $supplier->ledger()->orderBy('id')->pluck('balance_after')->all());
        $this->get(route('purchase-returns.show', PurchaseReturn::sole()))->assertOk();
        $this->get(route('purchase-returns.index'))->assertOk();

        $this->post(route('purchase-returns.store'), [...$return, 'quantities' => [$batch->id => '171']])->assertSessionHasErrors('quantities');
        $this->post(route('purchase-returns.store'), [...$return, 'supplier_id' => $this->supplier->id, 'purchase_id' => null])->assertSessionHasErrors('quantities');
        $this->delete(route('suppliers.destroy', $supplier))->assertSessionHasErrors('delete');
    }

    public function test_a_purchase_order_is_received_in_parts(): void
    {
        $this->get(route('purchase-orders.create'))->assertOk();
        $this->post(route('purchase-orders.store'), ['supplier_id' => $this->supplier->id, 'lines' => [
            ['medicine_id' => $this->medicine->id, 'unit_id' => $this->unitId($this->medicine, 'Box'), 'qty_ordered' => 3, 'estimated_unit_price' => '100'],
        ]])->assertSessionHasNoErrors();
        $order = PurchaseOrder::sole();
        $this->assertStringStartsWith('PO-', $order->po_number);
        $this->get(route('purchase-orders.edit', $order))->assertOk();

        $input = $this->input(['purchase_order_id' => $order->id]);
        $this->post(route('purchases.store'), $input)->assertSessionHasErrors('purchase_order_id');
        $this->patch(route('purchase-orders.send', $order))->assertSessionHasNoErrors();
        $this->get(route('purchases.create', ['purchase_order_id' => $order->id]))->assertOk();
        $this->post(route('purchases.store'), $input)->assertSessionHasNoErrors();

        $this->assertSame([PurchaseOrderStatus::Partial, 2], [$order->fresh()->status, $order->items()->sole()->qty_received]);

        $strips = ['unit_id' => $this->unitId($this->medicine, 'Strip'), 'qty_in_unit' => 10, 'purchase_price_per_unit' => '10', 'mrp_per_unit' => '15', 'bonus_qty_base' => 0];
        $this->post(route('purchases.store'), $this->input(['purchase_order_id' => $order->id, 'invoice_no' => 'INV-2'], $strips))->assertSessionHasNoErrors();

        $this->assertSame([PurchaseOrderStatus::Received, 3], [$order->fresh()->status, $order->items()->sole()->qty_received]);
        $this->get(route('purchase-orders.show', $order))->assertOk();
        $this->get(route('purchase-orders.index'))->assertOk();
        $this->patch(route('purchase-orders.cancel', $order))->assertSessionHasErrors('status');
    }

    public function test_an_order_can_be_generated_from_low_stock(): void
    {
        $this->stock($this->medicine, 5, supplier: $this->supplier);
        $enough = Medicine::factory()->create();
        $this->stock($enough, 100, supplier: $this->supplier);
        $elsewhere = Medicine::factory()->create();
        $this->stock($elsewhere, 1);

        $this->post(route('purchase-orders.low-stock'), ['supplier_id' => $this->supplier->id])->assertSessionHasNoErrors();

        $item = PurchaseOrder::sole()->items()->sole();
        $this->assertSame([$this->medicine->id, 1, 'Box'], [$item->medicine_id, $item->qty_ordered, $item->unit->unit_name]);
        $this->post(route('purchase-orders.low-stock'), ['supplier_id' => $this->supplier->id])->assertSessionHasErrors('supplier_id');
    }

    public function test_batches_can_be_filtered(): void
    {
        $soon = $this->stock($this->medicine, 5, 'SOON', 10);
        $this->stock($this->medicine, 5, 'LATER', 300);
        $expired = $this->stock($this->medicine, 5, 'OLD', 5);
        $expired->forceFill(['expiry_date' => today()])->save();

        $this->get(route('batches.index', ['state' => 'expiring']))->assertSee('SOON')->assertDontSee('LATER')->assertDontSee('OLD');
        $this->get(route('batches.index', ['state' => 'expired']))->assertSee('OLD')->assertDontSee('SOON');
        $this->get(route('batches.index', ['state' => 'depleted']))->assertDontSee('SOON');
        $this->assertSame(BatchStatus::Active, $soon->status);
    }

    public function test_units_in_use_cannot_change_and_stocked_medicines_cannot_be_deleted(): void
    {
        $this->stock($this->medicine, 5);
        $units = $this->medicine->units->map->only(['id', 'unit_name', 'conversion_factor'])->all();
        $units[0]['conversion_factor'] = 120;

        $this->put(route('medicines.update', $this->medicine), [
            ...$this->medicine->only(['brand_name', 'generic_name', 'strength', 'manufacturer_id', 'category_id', 'reorder_level_base']),
            'dosage_form' => 'TABLET', 'is_controlled_drug' => '0', 'is_active' => '1',
            'units' => $units, 'default_sale_unit' => 0, 'default_purchase_unit' => 0,
        ])->assertSessionHasErrors('units');
        $this->delete(route('medicines.destroy', $this->medicine))->assertSessionHasErrors('delete');

        $this->assertSame(100, $this->medicine->units()->where('unit_name', 'Box')->sole()->conversion_factor);
        $this->assertNotSoftDeleted($this->medicine);
    }

    /**
     * Two boxes at 100.00 with 10 bonus pieces.
     *
     * @param  array<string, mixed>  $overrides
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    private function input(array $overrides = [], array $line = []): array
    {
        return [
            'supplier_id' => $this->supplier->id, 'invoice_no' => 'INV-1', 'purchase_date' => today()->format('Y-m-d'), 'payment_method' => 'BANK',
            'lines' => [[
                'medicine_id' => $this->medicine->id, 'unit_id' => $this->unitId($this->medicine, 'Box'),
                'batch_number' => 'B-100', 'expiry_date' => today()->addYear()->format('Y-m-d'),
                'qty_in_unit' => 2, 'bonus_qty_base' => 10, 'purchase_price_per_unit' => '100', 'mrp_per_unit' => '150',
                ...$line,
            ]],
            ...$overrides,
        ];
    }
}
