<?php

namespace Tests\Feature;

use App\Enums\PermissionCode;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Manufacturer;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsStaff;
use Tests\TestCase;

class SystemSettingsTest extends TestCase
{
    use ActsAsStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
    }

    public function test_all_lists_are_reachable_from_system_settings(): void
    {
        $this->actingAsAdmin();

        $this->get(route('home'))->assertSee('System settings')->assertSee(route('masters.index', 'manufacturers'));
        foreach (['manufacturers', 'categories', 'racks', 'expense-categories'] as $type) {
            $this->get(route('masters.index', $type))->assertOk()->assertSeeInOrder(['Manufacturers', 'Categories', 'Racks', 'Expense categories', 'Shop'])->assertSee('+ Add');
        }
        $this->get(route('settings.edit'))->assertOk()->assertSee(route('masters.index', 'racks'));
    }

    public function test_the_popup_creates_an_option_with_json(): void
    {
        $this->actingAsAdmin();

        $this->get(route('medicines.create'))->assertOk()->assertSee('data-quick-create="manufacturers"', false)
            ->assertSee('data-quick-create="categories"', false)->assertSee('data-quick-create="racks"', false);
        $this->postJson(route('masters.store', 'manufacturers'), ['name' => 'Square'])->assertCreated()
            ->assertExactJson(['data' => ['id' => Manufacturer::sole()->id, 'label' => 'Square']]);
        $this->postJson(route('masters.store', 'manufacturers'), ['name' => 'Square'])->assertJsonValidationErrors('name');
        $this->postJson(route('masters.store', 'racks'), ['code' => 'A-01'])->assertJsonPath('data.label', 'A-01');

        foreach (['purchases.create', 'purchase-orders.create'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('data-quick-create="suppliers"', false);
        }
        $this->postJson(route('suppliers.store'), ['name' => 'Incepta', 'phone' => '017', 'opening_balance' => '0'])->assertCreated()
            ->assertJsonPath('data.id', Supplier::sole()->id)->assertJsonPath('data.label', 'Incepta');
    }

    public function test_each_list_checks_its_own_permission(): void
    {
        $this->actingAsCashier(PermissionCode::ExpenseManage);

        $this->get(route('masters.index', 'expense-categories'))->assertOk()->assertDontSee(route('masters.index', 'racks'));
        $this->get(route('expenses.create'))->assertSee('data-quick-create="expense-categories"', false);
        $this->postJson(route('masters.store', 'expense-categories'), ['name' => 'Tea'])->assertCreated();
        $this->get(route('masters.index', 'manufacturers'))->assertForbidden();
        $this->postJson(route('masters.store', 'manufacturers'), ['name' => 'X'])->assertForbidden();

        $manufacturer = Manufacturer::create(['name' => 'Square']);
        $this->delete(route('masters.destroy', ['manufacturers', $manufacturer->id]))->assertForbidden();
        $this->put(route('masters.update', ['manufacturers', $manufacturer->id]), ['name' => 'Y'])->assertForbidden();
    }

    public function test_used_expense_categories_cannot_be_deleted_and_lists_can_be_searched(): void
    {
        $admin = $this->actingAsAdmin();
        $rent = ExpenseCategory::firstWhere('name', 'Rent');
        Expense::create(['category_id' => $rent->id, 'amount' => '10', 'payment_method' => 'BANK', 'expense_date' => today(), 'description' => 'x', 'created_by' => $admin->id]);

        $this->delete(route('masters.destroy', ['expense-categories', $rent->id]))->assertSessionHasErrors('delete');
        $this->delete(route('masters.destroy', ['expense-categories', ExpenseCategory::firstWhere('name', 'Misc')->id]))->assertSessionHasNoErrors();
        $this->get(route('masters.index', ['expense-categories', 'q' => 'sal']))->assertSee('Salary')->assertDontSee('Transport');
    }
}
