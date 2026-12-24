<?php

namespace App\Http\Controllers\Purchasing;

use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\PurchaseRequest;
use App\Models\Purchase;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Support\LineItems;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:60'],
            'supplier_id' => ['nullable', 'integer'],
        ]);

        return view('purchases.index', [
            'purchases' => Purchase::with('supplier')
                ->when($filters['q'] ?? null, fn ($query, $term) => $query->whereLike('invoice_no', "%{$term}%"))
                ->when($filters['supplier_id'] ?? null, fn ($query, $id) => $query->where('supplier_id', $id))
                ->latest('id')->paginate(25)->withQueryString(),
            'suppliers' => Supplier::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request): View
    {
        $order = null;
        $lines = [];

        if ($request->filled('purchase_order_id')) {
            $order = PurchaseOrder::with('items')->whereIn('status', [PurchaseOrderStatus::Sent, PurchaseOrderStatus::Partial])->findOrFail($request->integer('purchase_order_id'));
            $lines = $order->items->filter(fn (PurchaseOrderItem $item): bool => $item->qty_ordered > $item->qty_received)
                ->map(fn (PurchaseOrderItem $item): array => [
                    'medicine_id' => $item->medicine_id,
                    'unit_id' => $item->unit_id,
                    'qty_in_unit' => $item->qty_ordered - $item->qty_received,
                    'purchase_price_per_unit' => $item->estimated_unit_price,
                ])->all();
        }

        return view('purchases.create', [
            'order' => $order,
            'supplierId' => $order?->supplier_id ?? $request->integer('supplier_id'),
            'suppliers' => Supplier::orderBy('name')->pluck('name', 'id'),
            'lines' => LineItems::forForm(old('lines', $lines)),
        ]);
    }

    /**
     * Also answers the "Add stock" popup with JSON.
     */
    public function store(PurchaseRequest $request, PurchaseService $purchaseService): RedirectResponse|JsonResponse
    {
        $purchase = $purchaseService->receive($request->validated(), $request->user());

        if ($request->expectsJson()) {
            $request->session()->flash('status', 'Stock has been added.');

            return response()->json(['data' => ['id' => $purchase->id]], 201);
        }

        return redirect()->route('purchases.show', $purchase)->with('status', "Invoice {$purchase->invoice_no} has been received into stock.");
    }

    public function show(Purchase $purchase): View
    {
        return view('purchases.show', ['purchase' => $purchase->load(['supplier', 'creator', 'purchaseOrder', 'items.medicine', 'items.unit', 'items.batch', 'returns'])]);
    }
}
