<?php

namespace App\Http\Controllers\Purchasing;

use App\Enums\PurchaseOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\PurchaseOrderRequest;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use App\Support\LineItems;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(private readonly PurchaseOrderService $purchaseOrderService) {}

    public function index(Request $request): View
    {
        $status = $request->validate(['status' => ['nullable', Rule::enum(PurchaseOrderStatus::class)]])['status'] ?? null;

        return view('purchase-orders.index', [
            'orders' => PurchaseOrder::with('supplier')->withCount('items')->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')->paginate(25)->withQueryString(),
            'suppliers' => $this->suppliers(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new PurchaseOrder(['supplier_id' => $request->integer('supplier_id') ?: null]), []);
    }

    public function store(PurchaseOrderRequest $request): RedirectResponse
    {
        $order = $this->purchaseOrderService->create($request->validated(), $request->user());

        return redirect()->route('purchase-orders.show', $order)->with('status', "{$order->po_number} has been created.");
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        return view('purchase-orders.show', ['order' => $purchaseOrder->load(['supplier', 'creator', 'items.medicine', 'items.unit', 'purchases'])]);
    }

    public function edit(PurchaseOrder $purchaseOrder): View
    {
        abort_unless($purchaseOrder->status === PurchaseOrderStatus::Draft, 404);

        return $this->form($purchaseOrder, $purchaseOrder->items->map->only(['medicine_id', 'unit_id', 'qty_ordered', 'estimated_unit_price'])->all());
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->purchaseOrderService->update($purchaseOrder, $request->validated());

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('status', 'Purchase order has been updated.');
    }

    public function send(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->purchaseOrderService->markSent($purchaseOrder);

        return back()->with('status', "{$purchaseOrder->po_number} is marked as sent.");
    }

    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->purchaseOrderService->cancel($purchaseOrder);

        return back()->with('status', "{$purchaseOrder->po_number} has been cancelled.");
    }

    public function fromLowStock(Request $request): RedirectResponse
    {
        $supplier = Supplier::findOrFail($request->validate(['supplier_id' => ['required', 'integer']])['supplier_id']);
        $order = $this->purchaseOrderService->createFromLowStock($supplier, $request->user());

        return redirect()->route('purchase-orders.edit', $order)->with('status', "{$order->po_number} has been drafted from low stock. Check the quantities before sending.");
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function form(PurchaseOrder $order, array $lines): View
    {
        return view('purchase-orders.form', [
            'order' => $order,
            'suppliers' => $this->suppliers(),
            'lines' => LineItems::forForm(old('lines', $lines)),
        ]);
    }

    /**
     * @return Collection<int, string>
     */
    private function suppliers(): Collection
    {
        return Supplier::orderBy('name')->pluck('name', 'id');
    }
}
