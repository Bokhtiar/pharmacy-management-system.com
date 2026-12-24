<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsStaff;
use Tests\Concerns\BuildsStock;
use Tests\TestCase;

class StockEntryTest extends TestCase
{
    use ActsAsStaff, BuildsStock, RefreshDatabase;

    private Medicine $medicine;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        $this->actingAsAdmin();
        $this->medicine = Medicine::factory()->create(['brand_name' => 'Napa']);
    }

    public function test_the_stock_page_lists_medicines_with_and_without_stock(): void
    {
        $full = Medicine::factory()->create(['brand_name' => 'Seclo']);
        $this->stock($full, 500);
        $low = Medicine::factory()->create(['brand_name' => 'Ace']);
        $this->stock($low, 5);

        $this->get(route('stock.index'))->assertOk()->assertSeeInOrder(['Ace', '5 Piece', 'Low', 'Napa', '0 Piece', 'Out of stock', 'Seclo', '500 Piece', 'OK'])->assertSee('+ Add stock');
        $this->get(route('stock.index', ['level' => 'out']))->assertSee('Napa')->assertDontSee('Seclo')->assertDontSee('5 Piece');
        $this->get(route('stock.index', ['level' => 'low']))->assertSee('Ace')->assertDontSee('Seclo');
        $this->get(route('stock.index', ['q' => 'secl']))->assertSee('Seclo')->assertDontSee('Napa');
        $this->get(route('batches.index'))->assertOk()->assertSee('By medicine');
    }

    public function test_stock_can_be_added_with_only_the_essentials(): void
    {
        $supplier = Supplier::factory()->create();

        $this->postJson(route('purchases.store'), $this->input($supplier))->assertCreated();

        $batch = MedicineBatch::sole();
        $month = today()->addYear();
        $this->assertSame([200, 'EXP-'.$month->format('Y-m'), $month->copy()->endOfMonth()->format('Y-m-d')], [$batch->qty_available, $batch->batch_number, $batch->expiry_date->format('Y-m-d')]);
        $purchase = Purchase::sole();
        $this->assertSame('STK-'.str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT), $purchase->invoice_no);
        $this->assertSame(['200.00', '0.00', '0.00'], [$purchase->paid_amount, $purchase->due_amount, $supplier->fresh()->current_due]);

        // The same again, on credit: a new number, and the same batch grows.
        $this->postJson(route('purchases.store'), [...$this->input($supplier), 'pay_full' => '0'])->assertCreated();
        $this->assertSame([400, '200.00', 2], [$batch->fresh()->qty_available, $supplier->fresh()->current_due, Purchase::count()]);
    }

    public function test_the_expiry_must_be_a_valid_future_month(): void
    {
        $supplier = Supplier::factory()->create();

        foreach ([today()->subMonthNoOverflow()->format('Y-m'), '2030-13', ''] as $expiry) {
            $input = $this->input($supplier);
            $input['lines'][0]['expiry_date'] = $expiry;
            $this->postJson(route('purchases.store'), $input)->assertJsonValidationErrors('lines.0.expiry_date');
        }

        $this->assertSame(0, Purchase::count());
    }

    public function test_last_prices_are_suggested_only_to_buyers(): void
    {
        $this->stock($this->medicine, 10, cost: '1.25', mrp: '2.00');
        $url = route('medicines.search', ['q' => 'Napa']);

        $this->getJson($url)->assertJsonPath('data.0.last.price', 1.25)->assertJsonPath('data.0.last.supplier_id', Supplier::sole()->id);
        $this->actingAsCashier(PermissionCode::PosCreate);
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.last', null);

        $this->actingAsCashier(PermissionCode::StockAdjust);
        $this->get(route('stock.index', ['add' => $this->medicine->id]))->assertOk()->assertDontSee('+ Add stock')->assertDontSee('1.25');
    }

    public function test_a_new_medicine_can_go_straight_to_stock_entry(): void
    {
        $this->get(route('medicines.create'))->assertSee('Save and add stock');
        $response = $this->post(route('medicines.store'), [
            ...$this->medicine->only(['generic_name', 'strength', 'manufacturer_id', 'category_id', 'reorder_level_base']),
            'brand_name' => 'Napa Extra', 'dosage_form' => 'TABLET', 'is_controlled_drug' => '0', 'is_active' => '1',
            'units' => [['unit_name' => 'Piece', 'conversion_factor' => 1]], 'default_sale_unit' => 0, 'default_purchase_unit' => 0, 'next' => 'stock',
        ]);

        $response->assertRedirect(route('stock.index', ['add' => Medicine::firstWhere('brand_name', 'Napa Extra')->id]));
    }

    /**
     * Two boxes at 100.00, already paid, without a batch or invoice number.
     *
     * @return array<string, mixed>
     */
    private function input(Supplier $supplier): array
    {
        return [
            'supplier_id' => $supplier->id, 'purchase_date' => today()->format('Y-m-d'), 'payment_method' => 'CASH', 'pay_full' => '1', 'invoice_no' => '',
            'lines' => [[
                'medicine_id' => $this->medicine->id, 'unit_id' => $this->unitId($this->medicine, 'Box'), 'qty_in_unit' => '2',
                'purchase_price_per_unit' => '100', 'mrp_per_unit' => '150', 'expiry_date' => today()->addYear()->format('Y-m'), 'batch_number' => '',
            ]],
        ];
    }
}
