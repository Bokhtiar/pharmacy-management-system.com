<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Enums\SaleStatus;
use App\Models\AuditLog;
use App\Models\CashRegisterShift;
use App\Models\Customer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\ShopSetting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\ActsAsStaff;
use Tests\Concerns\BuildsStock;
use Tests\TestCase;

class PosTest extends TestCase
{
    use ActsAsStaff, BuildsStock, RefreshDatabase;

    private User $cashier;

    private Medicine $medicine;

    private CashRegisterShift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        $this->cashier = $this->actingAsCashier(PermissionCode::PosCreate);
        $this->medicine = Medicine::factory()->create();
        $this->shift = app(ShiftService::class)->open($this->cashier, '1000', null);
    }

    public function test_the_pos_needs_permission_and_a_shift(): void
    {
        $this->stock($this->medicine, 10);
        $this->get(route('pos'))->assertOk()->assertSee('Search medicine');

        $this->actingAsCashier(PermissionCode::PosCreate);
        $this->get(route('pos'))->assertSee('Open a cash shift');
        $this->sell([$this->line(1)], '2.00')->assertJsonValidationErrors('shift');

        $this->actingAsCashier();
        $this->get(route('pos'))->assertForbidden();
        $this->sell([$this->line(1)], '2.00')->assertForbidden();
    }

    public function test_two_strips_and_three_pieces_take_23_units_from_the_earliest_expiry(): void
    {
        $later = $this->stock($this->medicine, 100, 'LATER', 300);
        $soon = $this->stock($this->medicine, 100, 'SOON', 30, cost: '1.25');

        $this->sell([$this->line(2, 'Strip'), $this->line(3)], '46.00')->assertCreated();

        $this->assertSame([77, 100], [$soon->fresh()->qty_available, $later->fresh()->qty_available]);
        $this->assertSame(-23, (int) StockMovement::where('movement_type', 'SALE')->sum('qty_delta_base'));
        $sale = Sale::sole();
        $this->assertStringStartsWith('INV-', $sale->invoice_no);
        $this->assertSame([20, 3], $sale->items->pluck('qty_base')->all());
        $this->assertSame('1.2500', $sale->items[0]->cost_price_base_snapshot);
        $this->assertSame(104600, app(ShiftService::class)->expectedCash($this->shift));

        foreach (['sales.show', 'sales.receipt', 'sales.invoice'] as $route) {
            $this->get(route($route, $sale))->assertOk()->assertSee($sale->invoice_no);
        }
        $this->get(route('sales.index', ['q' => $sale->invoice_no]))->assertOk()->assertSee($sale->invoice_no);
    }

    public function test_a_line_is_split_over_batches_and_uses_each_batch_price(): void
    {
        $this->stock($this->medicine, 25, 'SOON', 30, mrp: '2.00');
        $this->stock($this->medicine, 100, 'LATER', 300, mrp: '3.00');

        // 25 pieces at 2.00 and 5 pieces at 3.00
        $this->sell([$this->line(3, 'Strip')], '65.00')->assertCreated();

        $this->assertSame([20, 5, 5], Sale::sole()->items->pluck('qty_base')->all());
        $this->assertSame([0, 'DEPLETED'], [MedicineBatch::firstWhere('batch_number', 'SOON')->qty_available, MedicineBatch::firstWhere('batch_number', 'SOON')->status->value]);
        $this->assertSame(95, MedicineBatch::firstWhere('batch_number', 'LATER')->qty_available);
    }

    public function test_expired_and_missing_stock_cannot_be_sold(): void
    {
        $batch = $this->stock($this->medicine, 10);
        $this->sell([$this->line(11)], '22.00')->assertJsonValidationErrors('stock');
        $this->sell([$this->line(6), $this->line(5)], '22.00')->assertJsonValidationErrors('stock');

        $batch->forceFill(['expiry_date' => today()])->save();
        $this->sell([$this->line(1)], '2.00')->assertJsonValidationErrors('stock');
        $this->getJson(route('pos.medicines', ['q' => $this->medicine->brand_name]))->assertJsonPath('data.0.stock', 0)->assertJsonPath('data.0.batch', null);

        $this->assertSame([10, 0, 0], [$batch->fresh()->qty_available, Sale::count(), SalePayment::count()]);
    }

    public function test_split_payment_with_due_updates_the_customer(): void
    {
        $this->stock($this->medicine, 1000);
        $customer = Customer::create(['full_name' => 'Karim', 'phone' => '017']);
        $payments = [$this->pay('CASH', '500'), $this->pay('BKASH', '300', 'TRX1')];

        $this->sell([$this->line(5, 'Box')], '1000.00', $payments)->assertJsonValidationErrors('customer_id');
        $this->sell([$this->line(5, 'Box')], '1000.00', $payments, ['customer_id' => $customer->id])->assertCreated()->assertJsonPath('data.due', '200.00');

        $sale = Sale::sole();
        $this->assertSame(['800.00', '200.00'], [$sale->paid_amount, $sale->due_amount]);
        $this->assertSame(['500.00', '300.00'], $sale->payments->pluck('amount')->all());
        $this->assertSame('TRX1', $sale->payments[1]->transaction_ref);
        $this->assertSame('200.00', $customer->fresh()->current_due);
        $this->assertSame('SALE_DUE', $customer->ledger()->sole()->entry_type->value);
        $this->assertSame(150000, app(ShiftService::class)->expectedCash($this->shift));
        $this->get(route('customers.show', $customer))->assertSee($sale->invoice_no);
    }

    public function test_change_comes_only_from_cash(): void
    {
        $this->stock($this->medicine, 100);

        $this->sell([$this->line(10)], '20.00', [$this->pay('CARD', '50')])->assertJsonValidationErrors('payments');
        $this->sell([$this->line(10)], '20.00', [$this->pay('BKASH', '5'), $this->pay('CASH', '50')])->assertCreated()->assertJsonPath('data.change', '35.00');

        $this->assertSame(['5.00', '15.00'], Sale::sole()->payments->pluck('amount')->all());
        $this->assertSame(101500, app(ShiftService::class)->expectedCash($this->shift));
    }

    public function test_discount_and_vat_are_calculated_and_limited_by_the_role(): void
    {
        $this->stock($this->medicine, 100);
        ShopSetting::sole()->update(['default_tax_percent' => '5']);
        $lines = [$this->line(50, discount: '5')];

        $this->postJson(route('pos.quote'), ['lines' => $lines, 'invoice_discount' => '5'])->assertJsonValidationErrors('discount');
        $this->cashier->role->update(['max_discount_percent' => 10]);
        $this->actingAs($this->cashier->fresh());

        // 100.00 - 5.00 + 5% VAT of 95.00 - 5.00
        $this->postJson(route('pos.quote'), ['lines' => $lines, 'invoice_discount' => '5'])->assertOk()->assertJsonPath('data.total', '94.75')->assertJsonPath('data.tax', '4.75');
        $this->postJson(route('pos.quote'), ['lines' => $lines, 'invoice_discount' => '5.01'])
            ->assertJsonValidationErrors(['discount' => 'The discount is 10.01, but your role can give at most 10.00 on this bill (10.00% of 100.00).']);
        $this->sell($lines, '94.75', more: ['invoice_discount' => '5'])->assertCreated();

        $sale = Sale::sole();
        $this->assertSame(['100.00', '5.00', '5.00', '4.75', '94.75'], [$sale->subtotal, $sale->item_discount_total, $sale->invoice_discount, $sale->tax_total, $sale->grand_total]);
    }

    public function test_a_controlled_drug_needs_a_prescription(): void
    {
        $this->medicine->update(['is_controlled_drug' => true]);
        $this->stock($this->medicine, 10);
        $this->postJson(route('pos.quote'), ['lines' => [$this->line(1)]])->assertJsonPath('data.needs_prescription', true);
        $this->sell([$this->line(1)], '2.00')->assertJsonValidationErrors('prescription_id');

        $customer = Customer::create(['full_name' => 'Karim', 'phone' => '017']);
        $prescription = Prescription::create(['customer_id' => $customer->id, 'file_url' => 'prescriptions/a.pdf', 'uploaded_by' => $this->cashier->id]);
        $this->getJson(route('customers.prescriptions', $customer))->assertJsonCount(1, 'data');
        $this->sell([$this->line(1)], '2.00', more: ['prescription_id' => $prescription->id])->assertJsonValidationErrors('prescription_id');
        $this->sell([$this->line(1)], '2.00', more: ['prescription_id' => $prescription->id, 'customer_id' => $customer->id])->assertCreated();
    }

    public function test_a_held_bill_does_not_touch_stock_until_it_is_completed(): void
    {
        $batch = $this->stock($this->medicine, 100);

        $this->postJson(route('pos.hold'), ['lines' => [$this->line(2, 'Strip')]])->assertCreated();
        $held = Sale::sole();
        $this->assertSame([SaleStatus::Hold, 100, 0], [$held->status, $batch->fresh()->qty_available, StockMovement::where('movement_type', 'SALE')->count()]);
        $this->assertSame(100000, app(ShiftService::class)->expectedCash($this->shift));
        $this->getJson(route('pos.held'))->assertJsonPath('data.0.lines.0.qty', 2);
        $this->get(route('sales.show', $held))->assertNotFound();

        $this->sell([$this->line(2, 'Strip')], '40.00', more: ['held_sale_id' => $held->id])->assertCreated();
        $this->assertSame(1, Sale::count());
        $this->assertSame([SaleStatus::Completed, 80], [$held->fresh()->status, $batch->fresh()->qty_available]);
        $this->assertStringStartsWith('INV-', $held->fresh()->invoice_no);
        $this->sell([$this->line(2, 'Strip')], '40.00', more: ['held_sale_id' => $held->id])->assertJsonValidationErrors('held_sale_id');

        $this->postJson(route('pos.hold'), ['lines' => [$this->line(1)]]);
        $this->deleteJson(route('pos.discard', Sale::latest('id')->first()))->assertNoContent();
        $this->deleteJson(route('pos.discard', $held))->assertUnprocessable();
        $this->assertSame(1, Sale::count());
    }

    public function test_a_repeated_submit_or_changed_price_is_refused(): void
    {
        $batch = $this->stock($this->medicine, 100);
        $id = (string) Str::uuid();

        $this->sell([$this->line(1)], '1.00')->assertJsonValidationErrors('expected_total');
        $this->sell([$this->line(1)], '2.00', more: ['request_id' => $id])->assertCreated();
        $this->sell([$this->line(1)], '2.00', more: ['request_id' => $id])->assertJsonValidationErrors('request_id');

        $this->assertSame([1, 99], [Sale::count(), $batch->fresh()->qty_available]);
    }

    public function test_out_of_stock_results_offer_alternatives(): void
    {
        $other = Medicine::factory()->create(['generic_name' => $this->medicine->generic_name]);
        $this->stock($other, 10);

        $this->getJson(route('pos.medicines', ['q' => $this->medicine->brand_name]))->assertOk()
            ->assertJsonPath('data.0.stock', 0)->assertJsonPath('data.0.alternatives.0.id', $other->id)->assertJsonPath('data.0.alternatives.0.units.0.price', '200.00');
    }

    public function test_voiding_reverses_stock_cash_and_due(): void
    {
        $batch = $this->stock($this->medicine, 100);
        $customer = Customer::create(['full_name' => 'Karim', 'phone' => '017']);
        $this->sell([$this->line(10)], '20.00', [$this->pay('CASH', '15')], ['customer_id' => $customer->id])->assertCreated();
        $sale = Sale::sole();

        $this->post(route('sales.void', $sale), ['reason' => 'Mistake'])->assertForbidden();
        $this->cashier->role->permissions()->attach(Permission::firstWhere('code', 'pos.void'));
        $this->actingAs($this->cashier->fresh());
        $this->post(route('sales.void', $sale), [])->assertSessionHasErrors('reason');
        $this->post(route('sales.void', $sale), ['reason' => 'Mistake'])->assertSessionHasNoErrors();

        $this->assertSame([SaleStatus::Void, 100, '0.00'], [$sale->fresh()->status, $batch->fresh()->qty_available, $customer->fresh()->current_due]);
        $this->assertSame(100000, app(ShiftService::class)->expectedCash($this->shift));
        $this->assertSame('Mistake', AuditLog::where('action', 'SALE_VOIDED')->sole()->new_values['reason']);
        $this->post(route('sales.void', $sale), ['reason' => 'Again'])->assertSessionHasErrors('void');

        $this->sell([$this->line(1)], '2.00');
        app(ShiftService::class)->close($this->shift, $this->cashier, '1002', null);
        $this->post(route('sales.void', Sale::latest('id')->first()), ['reason' => 'Late'])->assertSessionHasErrors('void');
    }

    /**
     * @return array<string, mixed>
     */
    private function line(int $quantity, string $unit = 'Piece', string $discount = '0'): array
    {
        return ['medicine_id' => $this->medicine->id, 'unit_id' => $this->unitId($this->medicine, $unit), 'qty' => $quantity, 'discount_amount' => $discount];
    }

    /**
     * @return array<string, string|null>
     */
    private function pay(string $method, string $amount, ?string $reference = null): array
    {
        return ['payment_method' => $method, 'amount' => $amount, 'transaction_ref' => $reference];
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>|null  $payments  Paid in cash when left out.
     * @param  array<string, mixed>  $more
     */
    private function sell(array $lines, string $total, ?array $payments = null, array $more = []): TestResponse
    {
        return $this->postJson(route('pos.store'), [
            'lines' => $lines, 'expected_total' => $total, 'payments' => $payments ?? [$this->pay('CASH', $total)], 'request_id' => (string) Str::uuid(), ...$more,
        ]);
    }
}
