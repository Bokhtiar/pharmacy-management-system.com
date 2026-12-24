<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Rack;
use App\Models\StockAudit;
use App\Services\StockAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockAuditController extends Controller
{
    public function __construct(private readonly StockAuditService $stockAuditService) {}

    public function index(): View
    {
        return view('stock-audits.index', [
            'audits' => StockAudit::with(['rack', 'starter', 'approver'])->withCount('items')->withSum('items', 'variance_value')->latest('id')->paginate(25),
            'racks' => Rack::orderBy('code')->pluck('code', 'id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['rack_id' => ['nullable', 'integer', Rule::exists('racks', 'id')], 'notes' => ['nullable', 'string', 'max:1000']]);
        $audit = $this->stockAuditService->start(isset($data['rack_id']) ? (int) $data['rack_id'] : null, $data['notes'] ?? null, $request->user());

        return redirect()->route('stock-audits.show', $audit)->with('status', "{$audit->audit_no} has started.");
    }

    /**
     * 100 rows per page keeps the form below PHP's limit on form fields.
     */
    public function show(Request $request, StockAudit $stockAudit): View
    {
        $onlyVariance = $request->boolean('variance');

        return view('stock-audits.show', [
            'audit' => $stockAudit->load(['rack', 'starter', 'approver'])->loadSum('items', 'variance_value')->loadCount(['items', 'items as variance_count' => fn ($query) => $query->where('variance_base', '!=', 0)]),
            'items' => $stockAudit->items()->with(['medicine', 'batch'])->when($onlyVariance, fn ($query) => $query->where('variance_base', '!=', 0))
                ->orderBy('medicine_id')->orderBy('id')->paginate(100)->withQueryString(),
        ]);
    }

    public function update(Request $request, StockAudit $stockAudit): RedirectResponse
    {
        $counts = $request->validate(['counts' => ['required', 'array', 'max:100'], 'counts.*' => ['required', 'integer', 'between:0,10000000']], attributes: ['counts.*' => 'counted quantity'])['counts'];
        $this->stockAuditService->saveCounts($stockAudit, $counts);

        return back()->with('status', 'Counts have been saved.');
    }

    public function approve(Request $request, StockAudit $stockAudit): RedirectResponse
    {
        $this->stockAuditService->approve($stockAudit, $request->user(), $request->ip());

        return redirect()->route('stock-audits.show', $stockAudit)->with('status', "{$stockAudit->audit_no} is approved and the stock is corrected.");
    }

    public function cancel(StockAudit $stockAudit): RedirectResponse
    {
        $this->stockAuditService->cancel($stockAudit);

        return redirect()->route('stock-audits.index')->with('status', "{$stockAudit->audit_no} has been cancelled.");
    }
}
