<?php

namespace App\Http\Controllers;

use App\Enums\PermissionCode;
use App\Enums\SaleStatus;
use App\Http\Requests\Sales\SaleReturnRequest;
use App\Models\Customer;
use App\Models\MedicineBatch;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\SaleReturnService;
use App\Services\ShiftService;
use App\Services\ShopSettingService;
use App\Support\LineItems;
use App\Support\OncePerRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    public function __construct(
        private readonly SaleReturnService $saleReturnService,
        private readonly ShiftService $shiftService,
        private readonly ShopSettingService $shopSettingService,
    ) {}

    public function index(): View
    {
        return view('returns.index', [
            'returns' => SaleReturn::with(['sale', 'exchangeSale', 'customer', 'creator'])->latest('id')->paginate(25),
            'allowNoInvoice' => $this->shopSettingService->get()->allow_no_invoice_return,
        ]);
    }

    public function create(Request $request, Sale $sale): View
    {
        abort_unless(in_array($sale->status, [SaleStatus::Completed, SaleStatus::PartialReturn], true), 404);

        return view('returns.create', [
            'sale' => $sale->load('customer'),
            'returnable' => $this->saleReturnService->returnable($sale),
            ...$this->formData($request),
        ]);
    }

    public function store(SaleReturnRequest $request, Sale $sale): RedirectResponse
    {
        $return = OncePerRequest::run($request->user()->id, $request->validated('request_id'), fn (): SaleReturn => $this->saleReturnService->returnFromInvoice($sale, $request->validated(), $request->user()));

        return redirect()->route('returns.show', $return)->with('status', "{$return->return_no} has been recorded.");
    }

    public function createWithoutInvoice(Request $request): View
    {
        abort_unless($this->shopSettingService->get()->allow_no_invoice_return, 404);

        $old = collect(old('items', []))->filter(fn (mixed $item): bool => is_array($item));

        return view('returns.create', [
            'sale' => null,
            'returnable' => collect(),
            'oldBatches' => MedicineBatch::with('medicine')->whereKey($old->keys())->get()
                ->map(fn (MedicineBatch $batch): array => [...$this->batch($batch), ...$old[$batch->id]])->values(),
            'needsApproval' => ! $request->user()->hasPermission(PermissionCode::PosReturnNoInvoice),
            ...$this->formData($request),
        ]);
    }

    public function storeWithoutInvoice(SaleReturnRequest $request): RedirectResponse
    {
        $return = OncePerRequest::run($request->user()->id, $request->validated('request_id'), fn (): SaleReturn => $this->saleReturnService->returnWithoutInvoice($request->validated(), $request->user(), $request->ip()));

        return redirect()->route('returns.show', $return)->with('status', "{$return->return_no} has been recorded.");
    }

    /**
     * Find the batch printed on a returned pack, even if it is sold out or expired.
     */
    public function batches(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => ['required', 'string', 'max:100']])['q'];

        return response()->json(['data' => MedicineBatch::with('medicine')
            ->where(fn ($query) => $query->where('batch_number', $term)->orWhereHas('medicine', fn ($query) => $query->search($term)))
            ->latest('expiry_date')->limit(20)->get()->map($this->batch(...))]);
    }

    public function show(SaleReturn $return): View
    {
        return view('returns.show', ['return' => $this->load($return)]);
    }

    public function receipt(SaleReturn $return): View
    {
        return view('returns.receipt', ['return' => $this->load($return), 'shop' => $this->shopSettingService->get()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request): array
    {
        return [
            'lines' => LineItems::forForm(old('lines', [])),
            'requestId' => (string) Str::uuid(),
            'hasShift' => $this->shiftService->current($request->user()) !== null,
            'customers' => Customer::orderBy('full_name')->limit(500)->get()->mapWithKeys(fn (Customer $customer): array => [$customer->id => "{$customer->full_name} ({$customer->phone})"]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function batch(MedicineBatch $batch): array
    {
        return [
            'id' => $batch->id,
            'label' => $batch->medicine->label(),
            'batch' => $batch->batch_number,
            'expiry' => $batch->expiry_date->format('d M Y'),
            'mrp' => $batch->mrp_base,
            'base_unit' => $batch->medicine->base_unit_name,
            'can_restock' => $batch->canRestock(),
        ];
    }

    private function load(SaleReturn $return): SaleReturn
    {
        return $return->load(['sale', 'customer', 'creator', 'approver', 'items.medicine', 'items.batch', 'exchangeSale.items.medicine', 'exchangeSale.items.unit', 'exchangeSale.payments']);
    }
}
