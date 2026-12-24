<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Services\MedicineImportService;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicineTransferController extends Controller
{
    public function __construct(private readonly SpreadsheetService $spreadsheetService) {}

    public function create(): View
    {
        return view('medicines.import', ['result' => null]);
    }

    public function store(Request $request, MedicineImportService $importService): View
    {
        $file = $request->validate(['file' => ['required', 'file', 'extensions:csv,xlsx', 'max:2048']])['file'];

        return view('medicines.import', ['result' => $importService->import($file->getRealPath(), $file->getClientOriginalExtension())]);
    }

    public function template(): StreamedResponse
    {
        return $this->spreadsheetService->download('medicine-import-template', 'xlsx', MedicineImportService::COLUMNS, [
            ['Example Brand', 'Paracetamol', '500mg', 'TABLET', '', 'Example Pharma', 'Painkiller', 'A-01', 'Piece:1|Strip:10|Box:100', 20, 0, '', 1],
        ]);
    }

    /**
     * The columns match the import file, so an export can be edited and used elsewhere.
     */
    public function export(Request $request): StreamedResponse
    {
        $format = $request->validate(['format' => ['required', Rule::in(['csv', 'xlsx'])]])['format'];

        $rows = (function (): \Generator {
            foreach (Medicine::with(['manufacturer', 'category', 'rack', 'units'])->lazyById(500) as $medicine) {
                yield [
                    $medicine->brand_name, $medicine->generic_name, $medicine->strength, $medicine->dosage_form->value,
                    $medicine->barcode, $medicine->manufacturer->name, $medicine->category->name, $medicine->rack?->code,
                    $medicine->units->map(fn ($unit): string => "{$unit->unit_name}:{$unit->conversion_factor}")->implode('|'),
                    $medicine->reorder_level_base, (int) $medicine->is_controlled_drug, $medicine->default_tax_percent, (int) $medicine->is_active,
                ];
            }
        })();

        return $this->spreadsheetService->download('medicines-'.now()->format('Y-m-d'), $format, MedicineImportService::COLUMNS, $rows);
    }
}
