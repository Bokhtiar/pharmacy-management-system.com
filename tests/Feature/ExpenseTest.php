<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsStaff;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use ActsAsStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        Storage::fake('local');
    }

    public function test_expenses_need_permission(): void
    {
        $this->actingAsCashier();

        $this->get(route('expenses.index'))->assertForbidden();
        $this->post(route('expenses.store'), $this->input())->assertForbidden();
    }

    public function test_cash_from_the_drawer_lowers_expected_cash_until_the_shift_is_closed(): void
    {
        $user = $this->actingAsCashier(PermissionCode::ExpenseManage);
        $shifts = app(ShiftService::class);

        $this->post(route('expenses.store'), $this->input(['from_drawer' => '1']))->assertSessionHasErrors('shift');
        $shift = $shifts->open($user, '1000', null);
        $this->post(route('expenses.store'), $this->input(['from_drawer' => '1']))->assertSessionHasNoErrors();
        $this->post(route('expenses.store'), $this->input(['from_drawer' => '0']))->assertSessionHasNoErrors();
        $this->post(route('expenses.store'), $this->input(['from_drawer' => '1', 'payment_method' => 'BKASH']))->assertSessionHasNoErrors();
        $this->assertSame(87950, $shifts->expectedCash($shift));

        $expense = Expense::firstWhere('shift_id', $shift->id);
        $this->put(route('expenses.update', $expense), $this->input(['from_drawer' => '1', 'amount' => '100']))->assertSessionHasNoErrors();
        $this->assertSame(90000, $shifts->expectedCash($shift));
        $this->assertSame('120.50', AuditLog::sole()->old_values['amount']);

        $shifts->close($shift, $user, '900', null);
        $this->put(route('expenses.update', $expense), $this->input())->assertSessionHasErrors('shift');
        $this->delete(route('expenses.destroy', $expense))->assertSessionHasErrors('shift');
        $this->assertSame('100.00', $expense->fresh()->amount);
    }

    public function test_the_list_shows_the_monthly_total_by_category(): void
    {
        $this->actingAsAdmin();
        $this->post(route('expenses.store'), $this->input());
        $this->post(route('expenses.store'), $this->input(['category_id' => ExpenseCategory::firstWhere('name', 'Salary')->id, 'amount' => '1000']));

        $this->get(route('expenses.index'))->assertOk()->assertSee('Total: 1120.50');
        $this->get(route('expenses.index', ['category_id' => $this->rent()]))->assertSee('Total: 120.50');
        $this->get(route('expenses.index', ['month' => '2020-01']))->assertSee('Total: 0.00');
        $this->get(route('expenses.create'))->assertOk();
        $this->get(route('expenses.edit', Expense::first()))->assertOk();
    }

    public function test_receipts_and_categories(): void
    {
        $this->actingAsAdmin();
        $pdf = UploadedFile::fake()->createWithContent('r.pdf', "%PDF-1.4\n%%EOF");
        $this->post(route('expenses.store'), $this->input(['receipt' => $pdf]))->assertSessionHasNoErrors();
        $expense = Expense::sole();
        $this->get(route('expenses.receipt', $expense))->assertOk();

        $this->post(route('expense-categories.store'), ['name' => 'Rent'])->assertSessionHasErrors('name');
        $this->post(route('expense-categories.store'), ['name' => 'Tea'])->assertSessionHasNoErrors();
        $this->delete(route('expense-categories.destroy', ExpenseCategory::firstWhere('name', 'Tea')))->assertSessionHasNoErrors();
        $this->delete(route('expense-categories.destroy', $this->rent()))->assertSessionHasErrors('name');

        $this->delete(route('expenses.destroy', $expense))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($expense->receipt_url);
    }

    private function rent(): int
    {
        return ExpenseCategory::firstWhere('name', 'Rent')->id;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function input(array $overrides = []): array
    {
        return ['category_id' => $this->rent(), 'amount' => '120.50', 'payment_method' => 'CASH', 'expense_date' => today()->format('Y-m-d'), 'description' => 'Shop rent', ...$overrides];
    }
}
