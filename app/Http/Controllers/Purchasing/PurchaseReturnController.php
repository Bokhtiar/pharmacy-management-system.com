<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\PurchaseReturnRequest;
use App\Models\MedicineBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Services\PurchaseReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseReturnController extends Controller
{
    public function index(): View
    {
        return view('purchase-returns.index', [
            'returns' => PurchaseReturn::with(['supplier', 'purchase'])->latest('id')->paginate(25),
            'suppliers' => Supplier::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * List the batches that can go back: those bought on one invoice, or all
     * batches bought from one supplier.
     */
    public function create(Request $request): View
    {
        $input = $request->validate(['supplier_id' => ['required_without:purchase_id', 'integer'], 'purchase_id' => ['nullable', 'integer'], 'batch_id' => ['nullable', 'integer']]);
        $purchase = isset($input['purchase_id']) ? Purchase::findOrFail($input['purchase_id']) : null;
        $supplier = Supplier::withTrashed()->findOrFail($purchase?->supplier_id ?? $input['supplier_id']);

        $bought = PurchaseItem::select('batch_id')->whereIn('purchase_id', $purchase !== null
            ? [$purchase->id]
            : Purchase::where('supplier_id', $supplier->id)->select('id'));

        return view('purchase-returns.create', [
            'supplier' => $supplier,
            'purchase' => $purchase,
            'batches' => MedicineBatch::with('medicine')->whereIn('id', $bought)->where('qty_available', '>', 0)
                ->when($input['batch_id'] ?? null, fn ($query, $id) => $query->whereKey($id))
                ->orderBy('expiry_date')->limit(200)->get(),
        ]);
    }

    public function store(PurchaseReturnRequest $request, PurchaseReturnService $purchaseReturnService): RedirectResponse
    {
        $return = $purchaseReturnService->create($request->validated(), $request->user());

        return redirect()->route('purchase-returns.show', $return)->with('status', "{$return->return_no} has been recorded.");
    }

    public function show(PurchaseReturn $purchaseReturn): View
    {
        return view('purchase-returns.show', ['return' => $purchaseReturn->load(['supplier', 'purchase', 'creator', 'items.medicine', 'items.batch'])]);
    }
}
