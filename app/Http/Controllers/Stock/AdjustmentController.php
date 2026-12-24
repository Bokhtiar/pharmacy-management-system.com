<?php

namespace App\Http\Controllers\Stock;

use App\Enums\AdjustmentReason;
use App\Http\Controllers\Controller;
use App\Models\MedicineBatch;
use App\Models\MedicineUnit;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\JsonResponse;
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

    /**
     * Batches with stock for the "Remove stock" popup, earliest expiry first.
     */
    public function batches(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? null;

        $batches = MedicineBatch::with('medicine.units')->where('qty_available', '>', 0)
            ->when($term, fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('medicine', fn ($query) => $query->search($term))->orWhere('batch_number', $term)))
            ->orderBy('expiry_date')->orderBy('id')->limit(20)->get();

        return response()->json(['data' => $batches->map(fn (MedicineBatch $batch): array => [
            'id' => $batch->id,
            'medicine' => $batch->medicine->label(),
            'number' => $batch->batch_number,
            'expiry' => $batch->expiry_date->format('d M Y'),
            'expired' => $batch->isExpired(),
            'stock' => $batch->qty_available,
            'base_unit' => $batch->medicine->base_unit_name,
            'cost' => $batch->purchase_price_base,
            'units' => $batch->medicine->units->sortBy('conversion_factor')->values()
                ->map(fn (MedicineUnit $unit): array => ['name' => $unit->unit_name, 'factor' => $unit->conversion_factor]),
        ])]);
    }

    public function store(Request $request, StockAdjustmentService $stockAdjustmentService): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', 'integer'],
            'reason_type' => ['required', Rule::enum(AdjustmentReason::class)],
            'quantity' => ['required', 'integer', 'between:1,10000000'],
            'notes' => ['nullable', 'required_if:reason_type,OTHER', 'string', 'max:1000'],
        ]);

        $adjustment = $stockAdjustmentService->remove((int) $data['batch_id'], AdjustmentReason::from($data['reason_type']), (int) $data['quantity'], $data['notes'] ?? null, $request->user(), $request->ip());

        $message = "Stock removed. Loss: {$adjustment->loss_value}.";

        if ($request->expectsJson()) {
            // The popup reloads its page, which then shows the message.
            $request->session()->flash('status', $message);

            return response()->json(['message' => $message], 201);
        }

        return redirect()->route('batches.show', $adjustment->batch_id)->with('status', $message);
    }
}
