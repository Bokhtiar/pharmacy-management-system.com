<?php

namespace Tests\Feature;

use App\Enums\AdjustmentReason;
use App\Enums\PermissionCode;
use App\Enums\ReportType;
use App\Models\Customer;
use App\Models\ExpenseCategory;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Sale;
use App\Models\User;
use App\Services\ExpenseService;
use App\Services\ProfitService;
use App\Services\ReportService;
use App\Services\SaleReturnService;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Services\SpreadsheetService;
use App\Services\StockAdjustmentService;
use App\Support\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsStaff;
use Tests\Concerns\BuildsStock;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use ActsAsStaff, BuildsStock, RefreshDatabase;

    private User $admin;

    private Medicine $medicine;

    private MedicineBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedDefaults();
        $this->admin = $this->actingAsAdmin();
        app(ShiftService::class)->open($this->admin, '0', null);
        $this->medicine = Medicine::factory()->create();
        $this->batch = $this->stock($this->medicine, 200, cost: '1.25', mrp: '2.00');
    }

    public function test_net_profit_matches_a_manual_calculation(): void
    {
        $this->trade();

        // Sales 100 x 2.00 = 200.00; returns 10 (restocked) + 4 (thrown away) = 28.00
        // Cost 100 x 1.25 = 125.00, less 10 restocked = 12.50
        // Expenses 15.00; wastage 8 x 1.25 = 10.00
        $profit = app(ProfitService::class)->summary(today(), today());

        $this->assertSame([20000, 2800, 17200], [$profit['sales'], $profit['returns'], $profit['net_sales']]);
        $this->assertSame([12500, 1250, 11250], [$profit['cogs'], $profit['returned_cogs'], $profit['net_cogs']]);
        $this->assertSame([5950, 1500, 1000, 3450], [$profit['gross_profit'], $profit['expenses'], $profit['wastage'], $profit['net_profit']]);
        $this->assertSame(0, app(ProfitService::class)->summary(today()->subDay(), today()->subDay())['net_profit']);
    }

    public function test_a_new_purchase_price_does_not_change_past_profit(): void
    {
        $this->trade();
        $before = app(ProfitService::class)->summary(today(), today());

        $this->stock($this->medicine, 100, cost: '9.00', mrp: '12.00');
        $this->assertNotSame('1.2500', $this->batch->fresh()->purchase_price_base);

        $this->assertSame($before, app(ProfitService::class)->summary(today(), today()));
    }

    public function test_reports_show_the_right_figures(): void
    {
        $this->trade();

        $this->assertSame(['200.00', '28.00', '172.00'], array_values(array_intersect_key($this->report(ReportType::Sales)->summary, array_flip(['Total sales', 'Returns', 'Net sales']))));
        $this->assertSame([[$this->admin->full_name, 1, '200.00', '50.00']], $this->report(ReportType::Sales, ['group' => 'cashier'])->rows);
        $this->assertSame([[today()->format('Y-m-d'), 1, '200.00', '50.00']], $this->report(ReportType::Sales, ['group' => 'date'])->rows);
        $this->assertEqualsCanonicalizing([['bKash', 1, '30.00'], ['Cash', 1, '120.00']], $this->report(ReportType::Sales, ['group' => 'payment_method'])->rows);
        $this->assertSame([86, '172.00'], [$this->report(ReportType::TopSelling)->rows[0][2], $this->report(ReportType::TopSelling)->rows[0][4]]);

        // 200 - 100 + 10 - 8 = 102 pieces left
        $this->assertSame([[$this->medicine->label(), 102, 'Piece', '127.50', '204.00']], $this->report(ReportType::Valuation)->rows);
        $this->assertSame('10.00', $this->report(ReportType::Wastage)->summary['Total loss']);
        $this->assertSame(['Customer receivable' => '50.00', 'Supplier payable' => '250.00'], $this->report(ReportType::Dues)->summary);

        $payments = collect($this->report(ReportType::Payments)->rows)->keyBy(0);
        $this->assertSame(['Cash', '120.00', '0.00', '28.00', '15.00', '0.00', '77.00'], $payments['Cash']);
        $this->assertSame('30.00', $payments['bKash'][6]);
    }

    public function test_dead_stock_lists_medicines_without_recent_sales(): void
    {
        $this->trade();
        $dead = Medicine::factory()->create();
        $this->stock($dead, 10, cost: '3.00');

        $this->assertSame([[$dead->label(), 10, 'Piece', 'Never', '30.00']], $this->report(ReportType::DeadStock)->rows);

        Sale::query()->update(['sold_at' => now()->subDays(100)]);
        $this->assertCount(2, $this->report(ReportType::DeadStock)->rows);
        $this->assertCount(1, $this->report(ReportType::DeadStock, ['days' => 120])->rows);
    }

    public function test_every_report_opens_and_exports(): void
    {
        $this->trade();
        $this->get(route('reports.index'))->assertOk();

        foreach (ReportType::cases() as $type) {
            $this->get(route('reports.show', $type))->assertOk()->assertSee($type->label());
            $this->get(route('reports.print', $type))->assertOk()->assertSee('Your Pharmacy Name');
            $this->assertNotSame('', $this->get(route('reports.export', [$type, 'format' => 'csv']))->assertOk()->streamedContent());

            $file = UploadedFile::fake()->createWithContent('r.xlsx', $this->get(route('reports.export', [$type, 'format' => 'xlsx']))->assertOk()->streamedContent());
            $this->assertGreaterThan(1, count(iterator_to_array(app(SpreadsheetService::class)->read($file->getRealPath(), 'xlsx'))));
        }

        $this->get(route('reports.show', [ReportType::Sales, 'from' => '2026-02-01', 'to' => '2026-01-01']))->assertSessionHasErrors('to');
    }

    public function test_report_permissions(): void
    {
        $this->actingAsCashier();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('home'))->assertOk()->assertDontSee('Net sales');

        $this->actingAsCashier(PermissionCode::ReportView);
        $this->get(route('reports.show', ReportType::Sales))->assertOk();
        $this->get(route('reports.index'))->assertDontSee('Profit and loss');
        $this->get(route('reports.show', ReportType::Profit))->assertForbidden();
        $this->get(route('reports.export', [ReportType::Profit, 'format' => 'csv']))->assertForbidden();
        $this->get(route('home'))->assertSee('Net sales')->assertDontSee('Gross profit');
    }

    public function test_the_dashboard_shows_todays_figures_and_alerts(): void
    {
        $this->trade();
        $low = Medicine::factory()->create();
        $this->stock($low, 5, 'SOON', 10);

        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['Net sales', '172.00', 'Gross profit', '59.50', 'Net profit', '34.50', 'Received in cash', '120.00', 'Received digitally', '30.00'])
            ->assertSee('Low stock (1)')->assertSee($low->label())->assertSee('1 expiring soon')->assertSee('Batch SOON');
        $this->get(route('home', ['days' => 30]))->assertOk()->assertSee('last 30 days');
    }

    /**
     * Sell 100 pieces (120 cash, 30 bKash, 50 due), take back 10 good and 4
     * damaged pieces, spend 15.00 and break 8 pieces.
     */
    private function trade(): void
    {
        $customer = Customer::create(['full_name' => 'Karim', 'phone' => '017']);
        $sale = app(SaleService::class)->complete([
            'lines' => [['medicine_id' => $this->medicine->id, 'unit_id' => $this->unitId($this->medicine, 'Box'), 'qty' => 1]], 'customer_id' => $customer->id,
            'payments' => [['payment_method' => 'CASH', 'amount' => '120'], ['payment_method' => 'BKASH', 'amount' => '30']],
        ], $this->admin);
        $item = $sale->items()->sole()->id;

        foreach ([[10, true], [4, false]] as [$quantity, $restock]) {
            app(SaleReturnService::class)->returnFromInvoice($sale, ['mode' => 'refund', 'refund_method' => 'CASH', 'items' => [$item => ['qty' => $quantity, 'restock' => $restock]]], $this->admin);
        }

        app(ExpenseService::class)->create(['category_id' => ExpenseCategory::first()->id, 'amount' => '15', 'payment_method' => 'CASH', 'expense_date' => today()->format('Y-m-d'), 'description' => 'Tea'], null, $this->admin);
        app(StockAdjustmentService::class)->remove($this->batch->id, AdjustmentReason::Damage, 8, null, $this->admin, null);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function report(ReportType $type, array $filters = []): Report
    {
        return app(ReportService::class)->build($type, ['from' => today(), 'to' => today(), 'group' => 'invoice', 'cashier_id' => null, 'payment_method' => null, 'days' => 90, ...$filters]);
    }
}
