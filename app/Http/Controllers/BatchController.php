<?php

namespace App\Http\Controllers;

use App\Models\MedicineBatch;
use App\Services\ShopSettingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BatchController extends Controller
{
    public const STATES = ['available' => 'Available', 'expiring' => 'Expiring soon', 'expired' => 'Expired', 'depleted' => 'Depleted'];

    public function index(Request $request, ShopSettingService $shopSettingService): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(array_keys(self::STATES))],
        ]);
        $alertDate = today()->addDays($shopSettingService->get()->expiry_alert_days);

        $batches = MedicineBatch::with(['medicine.rack'])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query
                ->whereHas('medicine', fn ($query) => $query->search($term))->orWhere('batch_number', $term)))
            ->when($filters['state'] ?? null, fn ($query, $state) => match ($state) {
                'available' => $query->where('qty_available', '>', 0)->whereDate('expiry_date', '>', today()),
                'expiring' => $query->where('qty_available', '>', 0)->whereDate('expiry_date', '>', today())->whereDate('expiry_date', '<=', $alertDate),
                'expired' => $query->where('qty_available', '>', 0)->whereDate('expiry_date', '<=', today()),
                'depleted' => $query->where('qty_available', 0),
            })
            ->orderBy('expiry_date')->orderBy('id')->paginate(30)->withQueryString();

        return view('batches.index', ['batches' => $batches]);
    }

    public function show(MedicineBatch $batch): View
    {
        return view('batches.show', [
            'batch' => $batch->load('medicine.units'),
            'movements' => $batch->movements()->with('creator')->latest('id')->paginate(30),
        ]);
    }
}
