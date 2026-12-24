<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Requests\Sales\CartRequest;
use App\Http\Requests\Sales\SaleRequest;
use App\Models\Medicine;
use App\Models\MedicineUnit;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\SalePricingService;
use App\Services\SaleService;
use App\Services\ShiftService;
use App\Support\Money;
use App\Support\OncePerRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        private readonly SalePricingService $pricingService,
        private readonly SaleService $saleService,
    ) {}

    public function index(Request $request, ShiftService $shiftService): View
    {
        return view('pos.index', [
            'shift' => $shiftService->current($request->user()),
            'maxDiscount' => $request->user()->role->max_discount_percent,
            'paymentMethods' => PaymentMethod::options(PaymentMethod::forCustomers()),
        ]);
    }

    /**
     * Medicines with stock and prices. A result that is out of stock also lists
     * the same medicine from other brands that can be sold.
     */
    public function medicines(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => ['required', 'string', 'max:100']])['q'];

        $medicines = $this->withPosData(Medicine::where('is_active', true)->search($term))
            ->orderBy('brand_name')->limit(15)->get();

        return response()->json(['data' => $medicines->map(fn (Medicine $medicine): array => [
            ...$this->medicine($medicine),
            'alternatives' => $medicine->stock_base > 0 ? [] : $this->withPosData(Medicine::alternativesTo($medicine))->get()
                ->where('stock_base', '>', 0)->take(5)->map($this->medicine(...))->values()->all(),
        ])]);
    }

    public function quote(CartRequest $request): JsonResponse
    {
        $cart = $this->pricingService->price($request->validated('lines'), $request->validated('invoice_discount'));
        $this->pricingService->ensureDiscountAllowed($cart, $request->user());

        return response()->json(['data' => [
            'lines' => collect($cart['rows'])->groupBy('key', preserveKeys: false)->map(fn ($rows): array => [
                'total' => Money::fromCents($rows->sum('total')),
                'batches' => $rows->map(fn (array $row): string => "{$row['qty']} {$row['unit']->unit_name} × ".Money::fromCents($row['unit_price'])." – batch {$row['batch']->batch_number}, exp {$row['batch']->expiry_date->format('M Y')}")->all(),
            ]),
            'subtotal' => Money::fromCents($cart['subtotal']),
            'discount' => Money::fromCents($cart['item_discount_total'] + $cart['invoice_discount']),
            'tax' => Money::fromCents($cart['tax_total']),
            'total' => Money::fromCents($cart['grand_total']),
            'needs_prescription' => $cart['has_controlled_drug'],
        ]]);
    }

    public function store(SaleRequest $request): JsonResponse
    {
        $sale = OncePerRequest::run($request->user()->id, $request->validated('request_id'), fn (): Sale => $this->saleService->complete($request->validated(), $request->user()));

        return response()->json(['data' => [
            'invoice_no' => $sale->invoice_no,
            'total' => $sale->grand_total,
            'change' => $sale->change_amount,
            'due' => $sale->due_amount,
            'url' => route('sales.show', $sale),
            'receipt_url' => route('sales.receipt', $sale),
        ]], 201);
    }

    public function held(): JsonResponse
    {
        $sales = Sale::with(['items.medicine.units', 'customer', 'cashier'])->where('status', SaleStatus::Hold)->latest('id')->limit(50)->get();

        return response()->json(['data' => $sales->map(fn (Sale $sale): array => [
            'id' => $sale->id,
            'number' => $sale->invoice_no,
            'cashier' => $sale->cashier->full_name,
            'held_at' => $sale->sold_at->format('d M, h:i A'),
            'total' => $sale->grand_total,
            'invoice_discount' => $sale->invoice_discount,
            'customer' => $sale->customer?->only(['id', 'full_name', 'phone', 'current_due']),
            'prescription_id' => $sale->prescription_id,
            'lines' => $sale->items->map(fn (SaleItem $item): array => [
                'medicine' => ['id' => $item->medicine_id, 'label' => $item->medicine->label(), 'units' => $this->units($item->medicine)],
                'unit_id' => $item->unit_id,
                'qty' => $item->qty_in_unit,
                'discount_amount' => $item->discount_amount,
            ]),
        ])]);
    }

    public function hold(CartRequest $request): JsonResponse
    {
        $sale = $this->saleService->hold($request->validated(), $request->user());

        return response()->json(['data' => ['id' => $sale->id, 'number' => $sale->invoice_no]], 201);
    }

    public function discard(Sale $sale): JsonResponse
    {
        $this->saleService->discardHeld($sale);

        return response()->json(status: 204);
    }

    /**
     * @param  Builder<Medicine>  $query
     * @return Builder<Medicine>
     */
    private function withPosData(Builder $query): Builder
    {
        return $query->withStock()->with(['units', 'rack', 'batches' => fn ($query) => $query->sellable()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function medicine(Medicine $medicine): array
    {
        $batch = $medicine->batches->first();

        return [
            'id' => $medicine->id,
            'label' => $medicine->label(),
            'generic_name' => $medicine->generic_name,
            'rack' => $medicine->rack?->code,
            'is_controlled_drug' => $medicine->is_controlled_drug,
            'stock' => (int) $medicine->stock_base,
            'base_unit' => $medicine->base_unit_name,
            'batch' => $batch === null ? null : ['number' => $batch->batch_number, 'expiry' => $batch->expiry_date->format('M Y')],
            'units' => $medicine->units->map(fn (MedicineUnit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->unit_name,
                'factor' => $unit->conversion_factor,
                'default_sale' => $unit->is_default_sale_unit,
                'price' => $batch === null ? null : Money::fromCents($this->pricingService->unitPrice($batch, $unit)),
            ])->all(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function units(Medicine $medicine): array
    {
        return $medicine->units->map(fn (MedicineUnit $unit): array => ['id' => $unit->id, 'name' => $unit->unit_name, 'factor' => $unit->conversion_factor])->all();
    }
}
