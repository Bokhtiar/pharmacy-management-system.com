<?php

namespace App\Http\Controllers;

use App\Enums\SaleStatus;
use App\Http\Requests\Customers\CollectPaymentRequest;
use App\Http\Requests\Customers\CustomerRequest;
use App\Models\Customer;
use App\Models\Prescription;
use App\Services\CustomerService;
use App\Services\ShiftService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * Also answers the customer search on the POS screen with JSON.
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'due' => ['nullable', 'boolean']]);

        $query = Customer::when($filters['q'] ?? null, fn ($query, $term) => $query
            ->where(fn ($query) => $query->whereLike('full_name', "%{$term}%")->orWhereLike('phone', "%{$term}%")))
            ->when($filters['due'] ?? false, fn ($query) => $query->where('current_due', '>', 0))
            ->orderBy('full_name')->orderBy('id');

        if ($request->expectsJson()) {
            return response()->json(['data' => $query->limit(10)->get()->map($this->summary(...))]);
        }

        return view('customers.index', ['customers' => $query->paginate(25)->withQueryString()]);
    }

    public function create(): View
    {
        return view('customers.form', ['customer' => new Customer]);
    }

    public function store(CustomerRequest $request): RedirectResponse|JsonResponse
    {
        $customer = Customer::create($request->validated());

        if ($request->expectsJson()) {
            return response()->json(['data' => $this->summary($customer->refresh())], 201);
        }

        return redirect()->route('customers.show', $customer)->with('status', "{$customer->full_name} has been added.");
    }

    public function show(Request $request, Customer $customer, ShiftService $shiftService): View
    {
        return view('customers.show', [
            'customer' => $customer,
            'ledger' => $customer->ledger()->with('creator')->latest('id')->paginate(20, pageName: 'ledger'),
            'prescriptions' => $customer->prescriptions()->latest('id')->limit(50)->get(),
            'sales' => $customer->sales()->whereIn('status', SaleStatus::sold())->latest('id')->paginate(20, pageName: 'sales'),
            'hasShift' => $shiftService->current($request->user()) !== null,
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('customers.form', ['customer' => $customer]);
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)->with('status', 'Customer has been updated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if (Money::cents($customer->current_due) !== 0) {
            return back()->withErrors(['delete' => 'A customer with an open balance cannot be deleted.']);
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('status', "{$customer->full_name} has been deleted.");
    }

    public function collect(CollectPaymentRequest $request, Customer $customer, CustomerService $customerService): RedirectResponse
    {
        $entry = $customerService->collect($customer, $request->validated(), $request->user());

        return redirect()->route('customers.show', $customer)->with('status', "Payment of {$entry->credit} has been recorded.");
    }

    /**
     * Lets the POS screen reuse a prescription that was uploaded before.
     */
    public function prescriptions(Customer $customer): JsonResponse
    {
        return response()->json(['data' => $customer->prescriptions()->latest('id')->limit(20)->get()->map(fn (Prescription $prescription): array => [
            'id' => $prescription->id,
            'label' => trim(($prescription->doctor_name ?? 'Prescription').' '.($prescription->prescription_date ?? $prescription->created_at)->format('d M Y')),
        ])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Customer $customer): array
    {
        return $customer->only(['id', 'full_name', 'phone', 'current_due']);
    }
}
