<?php

namespace Tests\Feature;

use App\Enums\CustomerLedgerType;
use App\Enums\PermissionCode;
use App\Enums\ShiftStatus;
use App\Models\CashRegisterShift;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CustomerService;
use App\Services\ShiftService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsStaff;
use Tests\TestCase;

class CustomerAndShiftTest extends TestCase
{
    use ActsAsStaff, RefreshDatabase;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        $this->cashier = $this->actingAsCashier(PermissionCode::PosCreate);
    }

    public function test_customers_can_be_managed_and_searched(): void
    {
        $this->post(route('customers.store'), ['full_name' => 'Karim', 'phone' => '01711'])->assertSessionHasNoErrors();
        $this->postJson(route('customers.store'), ['full_name' => 'Rahim', 'phone' => '01811'])->assertCreated()->assertJsonPath('data.current_due', '0.00');
        $this->postJson(route('customers.store'), ['full_name' => 'Copy', 'phone' => '01811'])->assertUnprocessable();
        $karim = Customer::firstWhere('phone', '01711');

        $this->getJson(route('customers.index', ['q' => '0171']))->assertJsonCount(1, 'data');
        $this->put(route('customers.update', $karim), ['full_name' => 'Karim Ali', 'phone' => '01711'])->assertSessionHasNoErrors();
        $this->get(route('customers.index', ['due' => 1]))->assertOk()->assertDontSee('Karim Ali');
        $this->owe($karim, '10.00');
        $this->get(route('customers.index', ['due' => 1]))->assertSee('Karim Ali');
        foreach ([route('customers.create'), route('customers.edit', $karim), route('customers.show', $karim)] as $url) {
            $this->get($url)->assertOk();
        }
        $this->delete(route('customers.destroy', $karim))->assertSessionHasErrors('delete');
    }

    public function test_these_screens_need_permission(): void
    {
        $this->actingAsCashier();

        $this->get(route('customers.index'))->assertForbidden();
        $this->get(route('shifts.index'))->assertForbidden();
        $this->post(route('prescriptions.store'))->assertForbidden();
    }

    public function test_a_second_shift_cannot_be_opened(): void
    {
        $this->get(route('shifts.index'))->assertOk();
        $this->post(route('shifts.store'), ['opening_cash' => '1000'])->assertSessionHasNoErrors();
        $this->post(route('shifts.store'), ['opening_cash' => '1000'])->assertSessionHasErrors('shift');

        $this->assertSame(1, CashRegisterShift::count());
    }

    public function test_collecting_500_cash_updates_due_ledger_and_expected_cash(): void
    {
        $customer = $this->customer();
        $this->owe($customer, '800.00');

        $input = ['amount' => '500', 'payment_method' => 'CASH'];
        $this->post(route('customers.collect', $customer), $input)->assertSessionHasErrors('shift');

        $shift = $this->openShift('1000');
        $this->post(route('customers.collect', $customer), $input)->assertSessionHasNoErrors();

        $this->assertSame('300.00', $customer->fresh()->current_due);
        $entry = CustomerLedgerEntry::where('entry_type', 'PAYMENT_RECEIVED')->sole();
        $this->assertSame(['500.00', '300.00', $shift->id], [$entry->credit, $entry->balance_after, $entry->shift_id]);
        $this->assertSame(150000, app(ShiftService::class)->expectedCash($shift));

        $this->post(route('customers.collect', $customer), ['amount' => '100', 'payment_method' => 'BKASH', 'transaction_ref' => 'TX1'])->assertSessionHasNoErrors();
        $this->assertSame(150000, app(ShiftService::class)->expectedCash($shift));
        $this->post(route('customers.collect', $customer), ['amount' => '200.01', 'payment_method' => 'BKASH'])->assertSessionHasErrors('amount');
    }

    public function test_closing_a_shift_stores_expected_cash_and_variance(): void
    {
        $shift = $this->openShift('1000');
        $customer = $this->customer();
        $this->owe($customer, '50.50');
        $this->post(route('customers.collect', $customer), ['amount' => '50.50', 'payment_method' => 'CASH']);

        $this->get(route('shifts.show', $shift))->assertOk()->assertSee('1050.50');
        $this->patch(route('shifts.close', $shift), ['actual_cash' => '1040'])->assertSessionHasNoErrors();

        $shift->refresh();
        $this->assertSame([ShiftStatus::Closed, '1050.50', '1040.00', '-10.50'], [$shift->status, $shift->expected_cash, $shift->actual_cash, $shift->variance]);
        $this->patch(route('shifts.close', $shift), ['actual_cash' => '1040'])->assertSessionHasErrors('shift');
        $this->post(route('shifts.store'), ['opening_cash' => '0'])->assertSessionHasNoErrors();
    }

    public function test_cash_paid_to_a_supplier_from_the_drawer_lowers_expected_cash(): void
    {
        $shift = $this->openShift('1000');
        $supplier = Supplier::factory()->create();
        $supplier->forceFill(['current_due' => '300'])->save();
        $this->cashier->role->permissions()->syncWithoutDetaching(Permission::where('code', 'purchase.create')->pluck('id'));
        $this->actingAs($this->cashier->fresh());

        $this->post(route('suppliers.pay', $supplier), ['amount' => '100', 'payment_method' => 'CASH', 'from_drawer' => '1'])->assertSessionHasNoErrors();
        $this->post(route('suppliers.pay', $supplier), ['amount' => '100', 'payment_method' => 'CASH', 'from_drawer' => '0'])->assertSessionHasNoErrors();

        $this->assertSame(90000, app(ShiftService::class)->expectedCash($shift));
    }

    public function test_cashiers_only_see_their_own_shifts(): void
    {
        $shift = $this->openShift('1000');

        $this->actingAsCashier(PermissionCode::PosCreate);
        $this->get(route('shifts.show', $shift))->assertForbidden();
        $this->patch(route('shifts.close', $shift), ['actual_cash' => '0'])->assertForbidden();

        $this->actingAsAdmin();
        $this->get(route('shifts.show', $shift))->assertOk();
        $this->patch(route('shifts.close', $shift), ['actual_cash' => '1000'])->assertSessionHasNoErrors();
    }

    public function test_prescriptions_are_stored_privately_and_can_be_viewed(): void
    {
        Storage::fake('local');
        $customer = $this->customer();
        $pdf = UploadedFile::fake()->createWithContent('rx.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");

        $this->post(route('prescriptions.store'), ['customer_id' => $customer->id, 'doctor_name' => 'Dr. Sen', 'file' => $pdf])->assertSessionHasNoErrors();

        $prescription = Prescription::sole();
        Storage::disk('local')->assertExists($prescription->file_url);
        $this->get(route('customers.show', $customer))->assertSee('Dr. Sen');
        $this->get(route('prescriptions.file', $prescription))->assertOk()->assertHeader('content-type', 'application/pdf')->assertHeader('x-content-type-options', 'nosniff');

        $this->post(route('prescriptions.store'), ['file' => UploadedFile::fake()->createWithContent('rx.html', '<script></script>')])->assertSessionHasErrors('file');
        auth()->logout();
        $this->get(route('prescriptions.file', $prescription))->assertRedirect(route('login'));
    }

    private function customer(): Customer
    {
        return Customer::create(['full_name' => 'Karim', 'phone' => fake()->unique()->numerify('017########')]);
    }

    private function owe(Customer $customer, string $amount): void
    {
        DB::transaction(fn () => app(CustomerService::class)->record($customer->id, CustomerLedgerType::Adjustment, Money::cents($amount), 0, $this->cashier->id));
    }

    private function openShift(string $cash): CashRegisterShift
    {
        $this->post(route('shifts.store'), ['opening_cash' => $cash])->assertSessionHasNoErrors();

        return CashRegisterShift::latest('id')->firstOrFail();
    }
}
