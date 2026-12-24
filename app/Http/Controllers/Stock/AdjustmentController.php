<?php

namespace App\Http\Controllers\Stock;

use App\Enums\AdjustmentReason;
use App\Http\Controllers\Controller;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdjustmentController extends Controller
{
    public function index(Request $request): View
    {
        $reason = $request->validate(['reason' => ['nullable', Rule::enum(AdjustmentReason::class)]])['reason'] ?? null;

        return view('adjustments.index', [
            'adjustments' => StockAdjustment::with(['medicine', 'batch', 'creator'])->when($reason, fn ($query) => $query->where('reason_type', $reason))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function store(Request $request, StockAdjustmentService $stockAdjustmentService): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer'],
            'reason_type' => ['required', Rule::enum(AdjustmentReason::class)],
            'quantity' => ['required', 'integer', 'between:1,10000000'],
            'notes' => ['nullable', 'required_if:reason_type,OTHER', 'string', 'max:1000'],
        ]);

        $adjustment = $stockAdjustmentService->remove((int) $data['batch_id'], AdjustmentReason::from($data['reason_type']), (int) $data['quantity'], $data['notes'] ?? null, $request->user(), $request->ip());

        return redirect()->route('batches.show', $adjustment->batch_id)->with('status', "Stock removed. Loss: {$adjustment->loss_value}.");
    }
}
