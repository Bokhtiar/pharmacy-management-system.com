<?php

namespace App\Http\Controllers\Purchasing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchasing\SupplierPaymentRequest;
use App\Http\Requests\Purchasing\SupplierRequest;
use App\Models\Supplier;
use App\Services\SupplierService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(private readonly SupplierService $supplierService) {}

    public function index(Request $request): View
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;

        return view('suppliers.index', [
            'suppliers' => Supplier::when($term, fn ($query) => $query->whereLike('name', "%{$term}%"))
                ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier(['opening_balance' => 0])]);
    }

    public function store(SupplierRequest $request): RedirectResponse|JsonResponse
    {
        $supplier = $this->supplierService->create($request->validated(), $request->user());

        if ($request->expectsJson()) {
            return response()->json(['data' => ['id' => $supplier->id, 'label' => $supplier->name]], 201);
        }

        return redirect()->route('suppliers.show', $supplier)->with('status', "{$supplier->name} has been added.");
    }

    public function show(Supplier $supplier): View
    {
        return view('suppliers.show', [
            'supplier' => $supplier,
            'ledger' => $supplier->ledger()->with('creator')->latest('id')->paginate(25),
        ]);
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()->route('suppliers.show', $supplier)->with('status', 'Supplier has been updated.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if (Money::cents($supplier->current_due) !== 0) {
            return back()->withErrors(['delete' => 'A supplier with an open balance cannot be deleted.']);
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('status', "{$supplier->name} has been deleted.");
    }

    public function pay(SupplierPaymentRequest $request, Supplier $supplier): RedirectResponse
    {
        $entry = $this->supplierService->pay($supplier, $request->validated(), $request->user());

        return redirect()->route('suppliers.show', $supplier)->with('status', "Payment of {$entry->debit} has been recorded.");
    }
}
