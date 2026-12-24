<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\MedicineRequest;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineUnit;
use App\Models\Rack;
use App\Services\MedicineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicineController extends Controller
{
    public function __construct(private readonly MedicineService $medicineService) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'rack_id' => ['nullable', 'integer'],
            'controlled' => ['nullable', 'boolean'],
        ]);

        $medicines = Medicine::with(['manufacturer', 'category', 'rack', 'units'])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->search($term))
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($filters['rack_id'] ?? null, fn ($query, $id) => $query->where('rack_id', $id))
            ->when(isset($filters['controlled']), fn ($query) => $query->where('is_controlled_drug', $filters['controlled']))
            ->orderBy('brand_name')->orderBy('id')
            ->paginate(25)->withQueryString();

        return view('medicines.index', ['medicines' => $medicines, ...$this->options()]);
    }

    public function create(): View
    {
        $medicine = new Medicine(['reorder_level_base' => 20, 'is_active' => true, 'is_controlled_drug' => false]);
        $medicine->setRelation('units', collect([new MedicineUnit([
            'unit_name' => 'Piece', 'conversion_factor' => 1, 'is_default_sale_unit' => true, 'is_default_purchase_unit' => true,
        ])]));

        return view('medicines.form', ['medicine' => $medicine, ...$this->options()]);
    }

    public function store(MedicineRequest $request): RedirectResponse
    {
        $medicine = $this->medicineService->create($request->validated());

        return redirect()->route('medicines.index')->with('status', "{$medicine->label()} has been added.");
    }

    public function edit(Medicine $medicine): View
    {
        return view('medicines.form', ['medicine' => $medicine->load('units'), ...$this->options()]);
    }

    public function update(MedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $this->medicineService->update($medicine, $request->validated(), $request->user(), $request->ip());

        return redirect()->route('medicines.index')->with('status', "{$medicine->label()} has been updated.");
    }

    public function destroy(Request $request, Medicine $medicine): RedirectResponse
    {
        $this->medicineService->delete($medicine, $request->user(), $request->ip());

        return redirect()->route('medicines.index')->with('status', "{$medicine->label()} has been deleted.");
    }

    /**
     * Used by the medicine pickers.
     */
    public function search(Request $request): JsonResponse
    {
        $term = $request->validate(['q' => ['required', 'string', 'max:100']])['q'];

        return response()->json([
            'data' => Medicine::with(['units', 'manufacturer'])->where('is_active', true)->search($term)
                ->orderBy('brand_name')->limit(20)->get()->map($this->summary(...)),
        ]);
    }

    public function alternatives(Medicine $medicine): JsonResponse
    {
        return response()->json([
            'data' => Medicine::with(['units', 'manufacturer'])->alternativesTo($medicine)
                ->orderBy('brand_name')->limit(20)->get()->map($this->summary(...)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Medicine $medicine): array
    {
        return [
            'id' => $medicine->id,
            'label' => $medicine->label(),
            'generic_name' => $medicine->generic_name,
            'manufacturer' => $medicine->manufacturer->name,
            'units' => $medicine->units->map(fn (MedicineUnit $unit): array => [
                'id' => $unit->id,
                'name' => $unit->unit_name,
                'factor' => $unit->conversion_factor,
                'default_sale' => $unit->is_default_sale_unit,
                'default_purchase' => $unit->is_default_purchase_unit,
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'manufacturers' => Manufacturer::orderBy('name')->pluck('name', 'id'),
            'categories' => MedicineCategory::orderBy('name')->pluck('name', 'id'),
            'racks' => Rack::orderBy('code')->pluck('code', 'id'),
        ];
    }
}
