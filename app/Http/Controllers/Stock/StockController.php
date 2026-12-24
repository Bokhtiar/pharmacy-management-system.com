<?php

namespace App\Http\Controllers\Stock;

use App\Enums\PermissionCode;
use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Support\LineItems;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockController extends Controller
{
    /**
     * Every active medicine with its stock, including those that have none yet.
     */
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', Rule::in(['low', 'out'])],
            'add' => ['nullable', 'integer'],
        ]);
        $canAdd = $request->user()->hasPermission(PermissionCode::PurchaseCreate);
        $level = $filters['level'] ?? null;

        $medicines = Medicine::withStock()->with(['rack', ...LineItems::RELATIONS])
            ->withMin(['batches as next_expiry' => fn ($query) => $query->sellable()->reorder()], 'expiry_date')
            ->where('is_active', true)
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->search($term))
            ->when($level === 'low', fn ($query) => $query->lowStock())
            ->when($level === 'out', fn ($query) => $query->whereDoesntHave('batches', fn ($query) => $query->sellable()->reorder()))
            ->orderBy('brand_name')->orderBy('id')->paginate(30)->withQueryString();

        $toAdd = $canAdd && isset($filters['add']) ? Medicine::with(LineItems::RELATIONS)->where('is_active', true)->find($filters['add']) : null;

        return view('stock.index', [
            'medicines' => $medicines,
            'canAdd' => $canAdd,
            'addNow' => $toAdd === null ? null : LineItems::medicine($toAdd, true),
            'suppliers' => $canAdd ? Supplier::orderBy('name')->pluck('name', 'id') : collect(),
            'lastSupplierId' => $canAdd ? Purchase::latest('id')->value('supplier_id') : null,
        ]);
    }
}
