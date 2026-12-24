<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\SaleReturn;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly ProfitService $profitService,
        private readonly ShopSettingService $shopSettingService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function today(): array
    {
        $today = [today(), today()->endOfDay()];
        $payments = SalePayment::whereBetween('paid_at', $today)->where('payment_method', '!=', PaymentMethod::ExchangeCredit)
            ->whereHas('sale', fn ($query) => $query->whereIn('status', SaleStatus::sold()));
        $cash = Money::cents((clone $payments)->where('payment_method', PaymentMethod::Cash)->sum('amount'));

        return [
            'profit' => array_map(Money::fromCents(...), $this->profitService->summary(today(), today())),
            'invoices' => Sale::whereIn('status', SaleStatus::sold())->whereBetween('sold_at', $today)->count(),
            'cash' => Money::fromCents($cash),
            'digital' => Money::fromCents(Money::cents($payments->sum('amount')) - $cash),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function stock(): array
    {
        $inStock = MedicineBatch::with('medicine')->where('qty_available', '>', 0);
        $alertDate = today()->addDays($this->shopSettingService->get()->expiry_alert_days);
        $nearExpiry = (clone $inStock)->whereDate('expiry_date', '>', today())->whereDate('expiry_date', '<=', $alertDate);

        return [
            'low_count' => Medicine::lowStock()->count(),
            'low' => Medicine::lowStock()->orderBy('brand_name')->limit(8)->get(),
            'expired_count' => $inStock->whereDate('expiry_date', '<=', today())->count(),
            'near_count' => $nearExpiry->count(),
            'near' => $nearExpiry->orderBy('expiry_date')->limit(8)->get(),
        ];
    }

    /**
     * Net sales per day, oldest first. Days without sales are included.
     *
     * @return Collection<int, array{date: Carbon, amount: int}>
     */
    public function trend(int $days): Collection
    {
        $from = today()->subDays($days - 1);
        $sales = Sale::whereIn('status', SaleStatus::sold())->where('sold_at', '>=', $from)
            ->selectRaw('DATE(sold_at) AS day, SUM(grand_total) AS total')->groupByRaw('DATE(sold_at)')->toBase()->pluck('total', 'day');
        $returns = SaleReturn::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) AS day, SUM(total_return_value) AS total')->groupByRaw('DATE(created_at)')->toBase()->pluck('total', 'day');

        return collect(range(0, $days - 1))->map(function (int $offset) use ($from, $sales, $returns): array {
            $date = $from->copy()->addDays($offset);
            $key = $date->format('Y-m-d');

            return ['date' => $date, 'amount' => Money::cents($sales[$key] ?? 0) - Money::cents($returns[$key] ?? 0)];
        });
    }
}
