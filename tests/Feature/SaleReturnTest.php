<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Enums\RoleName;
use App\Enums\SaleStatus;
use App\Models\AuditLog;
use App\Models\CashRegisterShift;
use App\Models\Customer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\ShopSetting;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\SaleService;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\ActsAsStaff;
use Tests\Concerns\BuildsStock;
use Tests\TestCase;

class SaleReturnTest extends TestCase
{
    use ActsAsStaff, BuildsStock, RefreshDatabase;

    private User $cashier;

    private Medicine $medicine;

    private Medicine $other;

    private MedicineBatch $batch;

    private CashRegisterShift $shift;

    /**
     * Medicines are sold at 20.00 a piece, so five pieces are worth 100.00.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        $this->cashier = $this->actingAsCashier(PermissionCode::PosCreate);
        $this->shift = app(ShiftService::class)->open($this->cashier, '1000', null);
        $this->medicine = Medicine::factory()->create();
        $this->other = Medicine::factory()->create();
        $this->batch = $this->stock($this->medicine, 100, mrp: '20.00');
    }

    public function test_five_of_ten_pieces_go_back_to_the_same_batch(): void
    {
        $sale = $this->sell($this->medicine, 10, '200');
        $this->assertSame(90, $this->batch->fresh()->qty_available);

        $this->get(route('sales.return', $sale))->assertOk()->assertSee($this->medicine->label());
        $this->giveBack($sale, 5)->assertSessionHasNoErrors();

        $this->assertSame([95, SaleStatus::PartialReturn], [$this->batch->fresh()->qty_available, $sale->fresh()->status]);
        $movement = StockMovement::latest('id')->first();
        $this->assertSame(['SALE_RETURN', 5, 'sale_return'], [$movement->movement_type->value, $movement->qty_delta_base, $movement->reference_type]);
        $this->assertSame(['100.00', '100.00'], [SaleReturn::sole()->total_return_value, SaleReturn::sole()->cash_refunded]);
        $this->assertSame(110000, $this->expectedCash());

        $this->giveBack($sale, 6)->assertSessionHasErrors('items');
        $this->assertSame([1, 95], [SaleReturn::count(), $this->batch->fresh()->qty_available]);

        $this->giveBack($sale, 5)->assertSessionHasNoErrors();
        $this->assertSame([SaleStatus::Returned, 100000], [$sale->fresh()->status, $this->expectedCash()]);
        $this->get(route('sales.return', $sale))->assertNotFound();
        $this->get(route('returns.index'))->assertOk();
    }

    public function test_exchange_for_a_more_expensive_medicine(): void
    {
        $sale = $this->sell($this->medicine, 10, '200');
        $this->stock($this->other, 100, 'NEW', mrp: '30.00');
        $before = $this->expectedCash();

        $this->giveBack($sale, 5, $this->exchangeFor(5, '150.00', '50'))->assertSessionHasNoErrors();

        $return = SaleReturn::sole();
        $new = $return->exchangeSale;
        $this->assertSame(['EXCHANGE', '100.00', '0.00'], [$return->refund_method->value, $return->exchange_applied_amount, $return->cash_refunded]);
        $this->assertSame([['EXCHANGE_CREDIT', '100.00', $return->id], ['CASH', '50.00', null]], $new->payments->map(fn ($payment) => [$payment->payment_method->value, $payment->amount, $payment->sale_return_id])->all());
        $this->assertSame(['150.00', '150.00', '0.00'], [$new->grand_total, $new->paid_amount, $new->due_amount]);
        $this->assertSame(5000, $this->expectedCash() - $before);
        $this->assertSame([95, 95], [$this->batch->fresh()->qty_available, MedicineBatch::firstWhere('batch_number', 'NEW')->qty_available]);
        $this->get(route('returns.show', $return))->assertOk();
        $this->get(route('returns.receipt', $return))->assertOk()->assertSee('EXCHANGE');
    }

    public function test_exchange_for_a_cheaper_medicine_gives_cash_back(): void
    {
        $sale = $this->sell($this->medicine, 10, '200');
        $this->stock($this->other, 100, 'NEW', mrp: '14.00');
        $before = $this->expectedCash();

        $this->giveBack($sale, 5, $this->exchangeFor(5, '70.00'))->assertSessionHasNoErrors();

        $return = SaleReturn::sole();
        $this->assertSame(['EXCHANGE_WITH_CASH_BACK', '70.00', '30.00'], [$return->refund_method->value, $return->exchange_applied_amount, $return->cash_refunded]);
        $this->assertSame(-3000, $this->expectedCash() - $before);
    }

    public function test_an_equal_exchange_moves_no_cash_and_a_failed_one_changes_nothing(): void
    {
        $sale = $this->sell($this->medicine, 10, '200');
        $this->stock($this->other, 5, 'NEW', mrp: '20.00');
        $before = $this->expectedCash();

        $this->giveBack($sale, 5, $this->exchangeFor(6, '120.00', '20'))->assertSessionHasErrors('stock');
        $this->giveBack($sale, 4, $this->exchangeFor(5, '100.00'))->assertSessionHasErrors('customer_id');
        $this->assertSame([0, 90, SaleStatus::Completed, 1], [SaleReturn::count(), $this->batch->fresh()->qty_available, $sale->fresh()->status, Sale::count()]);

        $this->giveBack($sale, 5, $this->exchangeFor(5, '100.00'))->assertSessionHasNoErrors();
        $this->assertSame($before, $this->expectedCash());
        $this->post(route('sales.void', $sale))->assertForbidden();
    }

    public function test_expired_or_damaged_items_are_not_restocked(): void
    {
        $sale = $this->sell($this->medicine, 10, '200');

        $this->giveBack($sale, 2, ['restock' => '0'])->assertSessionHasNoErrors();
        $this->assertSame(90, $this->batch->fresh()->qty_available);

        $this->batch->fresh()->forceFill(['expiry_date' => today()])->save();
        $this->giveBack($sale, 2)->assertSessionHasErrors('items');
        $this->giveBack($sale, 2, ['restock' => '0'])->assertSessionHasNoErrors();
        $this->assertSame(90, $this->batch->fresh()->qty_available);
    }

    public function test_a_refund_to_the_account_lowers_the_due(): void
    {
        $customer = Customer::create(['full_name' => 'Karim', 'phone' => '017']);
        $sale = $this->sell($this->medicine, 10, '50', $customer);
        $this->assertSame('150.00', $customer->fresh()->current_due);

        $this->giveBack($sale, 5, ['refund_method' => 'CUSTOMER_CREDIT'])->assertSessionHasNoErrors();

        $this->assertSame('50.00', $customer->fresh()->current_due);
        $this->assertSame('SALE_RETURN_CREDIT', $customer->ledger()->latest('id')->first()->entry_type->value);
        $this->assertSame(105000, $this->expectedCash());

        $walkIn = $this->sell($this->medicine, 1, '20');
        $this->giveBack($walkIn, 1, ['refund_method' => 'CUSTOMER_CREDIT'])->assertSessionHasErrors('refund_method');
    }

    public function test_partial_returns_add_up_to_exactly_what_was_paid(): void
    {
        $this->cashier->role->update(['max_discount_percent' => 50]);
        $this->actingAs($this->cashier->fresh());
        $sale = $this->sell($this->medicine, 3, '50.01', more: ['invoice_discount' => '9.99']);

        foreach ([1, 1, 1] as $quantity) {
            $this->giveBack($sale, $quantity)->assertSessionHasNoErrors();
        }

        $this->assertSame(['16.67', '16.67', '16.67'], SaleReturn::pluck('total_return_value')->all());
        $this->assertSame(100000, $this->expectedCash());
    }

    public function test_a_return_without_invoice_needs_manager_approval(): void
    {
        $manager = User::factory()->withRole(RoleName::Manager)->create();
        $input = ['mode' => 'refund', 'refund_method' => 'CASH', 'reason' => 'Lost receipt', 'items' => [$this->batch->id => ['qty' => 2, 'unit_price' => '18', 'restock' => '1']]];
        $send = fn (array $more = []) => $this->post(route('returns.no-invoice.store'), [...$input, 'request_id' => (string) Str::uuid(), ...$more]);

        $this->get(route('returns.no-invoice'))->assertOk()->assertSee('Manager approval');
        $this->getJson(route('returns.batches', ['q' => 'B1']))->assertOk()->assertJsonCount(1, 'data');
        $send()->assertSessionHasErrors('approver_email');
        $credentials = ['approver_email' => $manager->email, 'approver_password' => 'password'];
        $send($credentials)->assertSessionHasErrors('approver_email');

        Role::firstWhere('name', 'manager')->permissions()->attach(Permission::firstWhere('code', 'pos.return_no_invoice'));
        $send([...$credentials, 'approver_password' => 'wrong'])->assertSessionHasErrors('approver_email');
        $send([...$credentials, 'items' => [$this->batch->id => ['qty' => 2, 'unit_price' => '21', 'restock' => '1']]])->assertSessionHasErrors('items');
        $send($credentials)->assertSessionHasNoErrors();

        $return = SaleReturn::sole();
        $this->assertSame([null, $manager->id, '36.00'], [$return->sale_id, $return->approved_by, $return->total_return_value]);
        $this->assertSame([102, 96400], [$this->batch->fresh()->qty_available, $this->expectedCash()]);
        $this->assertSame('RETURN_NO_INVOICE', AuditLog::sole()->action);

        ShopSetting::sole()->update(['allow_no_invoice_return' => false]);
        $send($credentials)->assertSessionHasErrors('items');
        $this->get(route('returns.no-invoice'))->assertNotFound();
    }

    public function test_returns_need_permission(): void
    {
        $sale = $this->sell($this->medicine, 1, '20');
        $this->actingAsCashier();

        $this->get(route('returns.index'))->assertForbidden();
        $this->giveBack($sale, 1)->assertForbidden();
    }

    private function sell(Medicine $medicine, int $pieces, string $cash, ?Customer $customer = null, array $more = []): Sale
    {
        return app(SaleService::class)->complete([
            'lines' => [['medicine_id' => $medicine->id, 'unit_id' => $this->unitId($medicine, 'Piece'), 'qty' => $pieces]],
            'payments' => [['payment_method' => 'CASH', 'amount' => $cash]], 'customer_id' => $customer?->id, ...$more,
        ], $this->cashier->fresh());
    }

    /**
     * @param  array<string, mixed>  $more
     */
    private function giveBack(Sale $sale, int $pieces, array $more = []): TestResponse
    {
        $restock = $more['restock'] ?? '1';
        unset($more['restock']);

        return $this->post(route('sales.return.store', $sale), [
            'mode' => 'refund', 'refund_method' => 'CASH', 'request_id' => (string) Str::uuid(),
            'items' => [$sale->items()->sole()->id => ['qty' => $pieces, 'restock' => $restock]], ...$more,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function exchangeFor(int $pieces, string $total, string $extra = '0'): array
    {
        return [
            'mode' => 'exchange', 'expected_total' => $total,
            'lines' => [['medicine_id' => $this->other->id, 'unit_id' => $this->unitId($this->other, 'Piece'), 'qty' => $pieces]],
            'payments' => [['payment_method' => 'CASH', 'amount' => $extra]],
        ];
    }

    private function expectedCash(): int
    {
        return app(ShiftService::class)->expectedCash($this->shift);
    }
}
