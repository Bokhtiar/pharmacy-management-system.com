<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ExpenseService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenseService) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['category_id' => ['nullable', 'integer'], 'month' => ['nullable', 'date_format:Y-m']]);
        $month = Carbon::createFromFormat('!Y-m', $filters['month'] ?? now()->format('Y-m'));

        $query = Expense::whereBetween('expense_date', [$month->copy()->startOfMonth()->format('Y-m-d'), $month->copy()->endOfMonth()->format('Y-m-d')])
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id));

        return view('expenses.index', [
            'month' => $month->format('Y-m'),
            'total' => Money::fromCents(Money::cents((clone $query)->sum('amount'))),
            'expenses' => $query->with(['category', 'creator'])->latest('expense_date')->latest('id')->paginate(30)->withQueryString(),
            'categories' => ExpenseCategory::withCount('expenses')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Expense(['expense_date' => today()]));
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $this->expenseService->create($request->validated(), $request->file('receipt'), $request->user());

        return redirect()->route('expenses.index')->with('status', 'Expense has been recorded.');
    }

    public function edit(Expense $expense): View
    {
        return $this->form($expense);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $this->expenseService->update($expense, $request->validated(), $request->file('receipt'), $request->user(), $request->ip());

        return redirect()->route('expenses.index')->with('status', 'Expense has been updated.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $this->expenseService->delete($expense, $request->user(), $request->ip());

        return redirect()->route('expenses.index')->with('status', 'Expense has been deleted.');
    }

    public function receipt(Expense $expense): StreamedResponse
    {
        abort_unless($expense->receipt_url !== null && Storage::disk(ExpenseService::DISK)->exists($expense->receipt_url), 404);

        return Storage::disk(ExpenseService::DISK)->response($expense->receipt_url, headers: ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function form(Expense $expense): View
    {
        return view('expenses.form', ['expense' => $expense, 'categories' => ExpenseCategory::orderBy('name')->pluck('name', 'id')]);
    }
}
