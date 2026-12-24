<?php

namespace Tests\Feature;

use App\Enums\ReportType;
use App\Models\CashRegisterShift;
use App\Models\Customer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\ActsAsStaff;
use Tests\Concerns\BuildsStock;
use Tests\TestCase;

class EndToEndTest extends TestCase
{
    use ActsAsStaff, BuildsStock, RefreshDatabase;

    public function test_a_full_day_from_purchase_to_profit_report(): void
    {
        $this->seedDefaults();
        $this->actingAsAdmin();
        $napa = Medicine::factory()->create(['brand_name' => 'Napa']);
        $seclo = Medicine::factory()->create(['brand_name' => 'Seclo']);
        $customer = Customer::create(['full_name' => 'Karim', 'phone' => '017']);

        // Purchase: 2 boxes of each at 100.00 (1.00 a piece) with an MRP of 200.00.
        $line = fn (Medicine $medicine): array => [
            'medicine_id' => $medicine->id, 'unit_id' => $this->unitId($medicine, 'Box'), 'batch_number' => 'B1', 'expiry_date' => today()->addYear()->format('Y-m-d'),
            'qty_in_unit' => 2, 'purchase_price_per_unit' => '100', 'mrp_per_unit' => '200',
        ];
        $this->post(route('purchases.store'), ['supplier_id' => Supplier::factory()->create()->id, 'invoice_no' => 'P1', 'purchase_date' => today()->format('Y-m-d'), 'payment_method' => 'BANK', 'lines' => [$line($napa), $line($seclo)]])->assertSessionHasNoErrors();

        // Sale: 1 box of Napa for 200.00, 150.00 in cash and 50.00 on credit.
        $this->post(route('shifts.store'), ['opening_cash' => '1000'])->assertSessionHasNoErrors();
        $this->postJson(route('pos.store'), [
            'lines' => [['medicine_id' => $napa->id, 'unit_id' => $this->unitId($napa, 'Box'), 'qty' => 1]], 'customer_id' => $customer->id,
            'payments' => [['payment_method' => 'CASH', 'amount' => '150']], 'expected_total' => '200.00', 'request_id' => (string) Str::uuid(),
        ])->assertCreated();
        $sale = Sale::sole();

        // Exchange: 10 pieces back (20.00) for 2 strips of Seclo (40.00), 20.00 extra in cash.
        $this->post(route('sales.return.store', $sale), [
            'mode' => 'exchange', 'request_id' => (string) Str::uuid(), 'expected_total' => '40.00',
            'items' => [$sale->items()->sole()->id => ['qty' => '10', 'restock' => '1']],
            'lines' => [['medicine_id' => $seclo->id, 'unit_id' => $this->unitId($seclo, 'Strip'), 'qty' => '2']],
            'payments' => [['payment_method' => 'CASH', 'amount' => '20']],
        ])->assertSessionHasNoErrors();

        // Due collection and closing the shift: 1000 + 150 + 20 + 50.
        $this->post(route('customers.collect', $customer), ['amount' => '50', 'payment_method' => 'CASH'])->assertSessionHasNoErrors();
        $this->patch(route('shifts.close', CashRegisterShift::sole()), ['actual_cash' => '1220'])->assertSessionHasNoErrors();

        $shift = CashRegisterShift::sole();
        $this->assertSame(['1220.00', '0.00'], [$shift->expected_cash, $shift->variance]);
        $this->assertSame('0.00', $customer->fresh()->current_due);
        $this->assertSame('0.00', SaleReturn::sole()->cash_refunded);

        foreach (MedicineBatch::all() as $batch) {
            $this->assertSame($batch->qty_available, (int) StockMovement::where('batch_id', $batch->id)->sum('qty_delta_base'));
        }

        // Net sales 240 - 20 = 220; net cost 120 - 10 = 110.
        $this->get(route('reports.show', ReportType::Profit))->assertOk()->assertSeeInOrder(['Net sales', '220.00', 'Net cost of goods sold', '110.00', 'Net profit', '110.00']);
    }
}
