<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\MedicineBatch;
use App\Models\PurchaseItem;
use App\Services\StockAdjustmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpiryController extends Controller
{
    public const TABS = ['expired' => 'Expired', '30' => 'Within 30 days', '60' => 'Within 60 days', '90' => 'Within 90 days'];

    public function __construct(private readonly StockAdjustmentService $stockAdjustmentService) {}

    public function index(Request $request): View
    {
        $tab = (string) ($request->validate(['tab' => ['nullable', Rule::in(array_keys(self::TABS))]])['tab'] ?? 'expired');
        $batches = $this->query($tab)->with('medicine.rack')->orderBy('expiry_date')->orderBy('id')->paginate(50)->withQueryString();

        return view('expiry.index', [
            'tab' => $tab,
            'counts' => collect(self::TABS)->map(fn (string $label, int|string $key): int => $this->query((string) $key)->count()),
            'batches' => $batches,
            // The latest supplier of each batch, for the "Return to supplier" link.
            'suppliers' => PurchaseItem::with('purchase')->whereIn('batch_id', $batches->modelKeys())->orderBy('id')->get()
                ->mapWithKeys(fn (PurchaseItem $item): array => [$item->batch_id => $item->purchase->supplier_id]),
        ]);
    }

    public function check(): RedirectResponse
    {
        return back()->with('status', $this->stockAdjustmentService->markExpired().' batches marked as expired.');
    }

    public function writeOff(Request $request): RedirectResponse
    {
        $batchId = $request->validate(['batch_id' => ['nullable', 'integer']])['batch_id'] ?? null;
        $count = $this->stockAdjustmentService->writeOffExpired($batchId === null ? null : [(int) $batchId], $request->user(), $request->ip());

        return redirect()->route('expiry.index')->with('status', "{$count} expired batches written off.");
    }

    /**
     * @return Builder<MedicineBatch>
     */
    private function query(string $tab): Builder
    {
        $query = MedicineBatch::where('qty_available', '>', 0);

        return $tab === 'expired'
            ? $query->whereDate('expiry_date', '<=', today())
            : $query->whereDate('expiry_date', '>', today())->whereDate('expiry_date', '<=', today()->addDays((int) $tab));
    }
}
