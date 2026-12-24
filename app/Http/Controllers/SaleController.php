<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Services\SaleService;
use App\Services\ShopSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly ShopSettingService $shopSettingService) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(SaleStatus::class)->except(SaleStatus::Hold)],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return view('sales.index', [
            'sales' => Sale::with(['customer', 'cashier'])->where('status', '!=', SaleStatus::Hold)
                ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query
                    ->whereLike('invoice_no', "%{$term}%")->orWhereHas('customer', fn ($query) => $query->whereLike('phone', "%{$term}%")->orWhereLike('full_name', "%{$term}%"))))
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('sold_at', $date))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(Sale $sale): View
    {
        return view('sales.show', ['sale' => $this->load($sale)]);
    }

    public function receipt(Sale $sale): View
    {
        return view('sales.receipt', ['sale' => $this->load($sale), 'shop' => $this->shopSettingService->get()]);
    }

    public function invoice(Sale $sale): View
    {
        return view('sales.invoice', ['sale' => $this->load($sale), 'shop' => $this->shopSettingService->get()]);
    }

    public function void(Request $request, Sale $sale, SaleService $saleService): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $saleService->void($sale, $reason, $request->user(), $request->ip());

        return redirect()->route('sales.show', $sale)->with('status', "{$sale->invoice_no} has been voided.");
    }

    private function load(Sale $sale): Sale
    {
        abort_if($sale->status === SaleStatus::Hold, 404);

        return $sale->load(['customer', 'cashier', 'shift', 'prescription', 'payments', 'returns', 'items.medicine', 'items.batch', 'items.unit']);
    }
}
