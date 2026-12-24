<?php

namespace App\Services;

use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\Rack;
use App\Support\MedicineRules;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MedicineImportService
{
    public const COLUMNS = [
        'brand_name', 'generic_name', 'strength', 'dosage_form', 'barcode', 'manufacturer', 'category', 'rack',
        'units', 'reorder_level_base', 'is_controlled_drug', 'default_tax_percent', 'is_active',
    ];

    public const MAX_ROWS = 5000;

    private const REQUIRED_COLUMNS = ['brand_name', 'generic_name', 'strength', 'dosage_form', 'manufacturer', 'category', 'units'];

    public function __construct(
        private readonly SpreadsheetService $spreadsheetService,
        private readonly MedicineService $medicineService,
    ) {}

    /**
     * Valid rows are saved and invalid rows are reported with their line number.
     *
     * @return array{created: int, errors: list<array{line: int, messages: list<string>}>}
     */
    public function import(string $path, string $extension): array
    {
        $columns = null;
        $created = 0;
        $read = 0;
        $errors = [];

        foreach ($this->spreadsheetService->read($path, $extension) as $line => $cells) {
            if ($columns === null) {
                $columns = array_map(fn (string $cell): string => Str::snake(Str::lower($cell)), $cells);
                $missing = array_diff(self::REQUIRED_COLUMNS, $columns);

                if ($missing !== []) {
                    return ['created' => 0, 'errors' => [['line' => $line, 'messages' => ['Missing columns: '.implode(', ', $missing).'.']]]];
                }

                continue;
            }

            if (implode('', $cells) === '') {
                continue;
            }

            if (++$read > self::MAX_ROWS) {
                $errors[] = ['line' => $line, 'messages' => ['Only the first '.self::MAX_ROWS.' rows were read. Import the rest in another file.']];
                break;
            }

            $row = [];
            foreach ($columns as $index => $column) {
                $row[$column] = $cells[$index] ?? '';
            }

            $messages = $this->importRow($row);
            $messages === [] ? $created++ : $errors[] = ['line' => $line, 'messages' => $messages];
        }

        return ['created' => $created, 'errors' => $errors];
    }

    /**
     * @param  array<string, string>  $row
     * @return list<string>
     */
    private function importRow(array $row): array
    {
        $optional = fn (string $column, ?string $default): ?string => ($row[$column] ?? '') === '' ? $default : $row[$column];

        $data = [
            ...Arr::only($row, ['brand_name', 'generic_name', 'strength', 'manufacturer', 'category']),
            'dosage_form' => Str::upper($row['dosage_form']),
            'barcode' => $optional('barcode', null),
            'rack' => $optional('rack', null),
            'reorder_level_base' => $optional('reorder_level_base', '20'),
            'is_controlled_drug' => $this->toBoolean($optional('is_controlled_drug', '0')),
            'default_tax_percent' => $optional('default_tax_percent', null),
            'is_active' => $this->toBoolean($optional('is_active', '1')),
            'units' => $this->parseUnits($row['units']),
        ];

        $validator = Validator::make($data, [
            ...MedicineRules::fields(),
            'manufacturer' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'rack' => ['nullable', 'string', 'max:40'],
        ], ['units.required' => 'Write units like Piece:1|Strip:10|Box:100.']);

        if ($validator->fails()) {
            return $validator->errors()->all();
        }

        $messages = MedicineRules::unitErrors($data['units']);

        if ($messages !== []) {
            return $messages;
        }

        $exists = Medicine::where(Arr::only($data, ['brand_name', 'strength', 'dosage_form']))
            ->whereRelation('manufacturer', 'name', $data['manufacturer'])
            ->exists();

        if ($exists) {
            return ['This medicine already exists.'];
        }

        DB::transaction(function () use ($data): void {
            $factors = array_column($data['units'], 'conversion_factor');

            $this->medicineService->create([
                ...Arr::except($data, ['manufacturer', 'category', 'rack']),
                'manufacturer_id' => Manufacturer::firstOrCreate(['name' => $data['manufacturer']])->id,
                'category_id' => MedicineCategory::firstOrCreate(['name' => $data['category']])->id,
                'rack_id' => $data['rack'] === null ? null : Rack::firstOrCreate(['code' => $data['rack']])->id,
                'default_sale_unit' => array_search(min($factors), $factors, true),
                'default_purchase_unit' => array_search(max($factors), $factors, true),
            ]);
        });

        return [];
    }

    /**
     * Turn "Piece:1|Strip:10" into unit rows.
     *
     * @return list<array{unit_name: string, conversion_factor: int|string}>
     */
    private function parseUnits(string $value): array
    {
        $units = [];

        foreach (array_filter(array_map(trim(...), explode('|', $value))) as $part) {
            [$name, $factor] = array_pad(array_map(trim(...), explode(':', $part, 2)), 2, '');
            $units[] = ['unit_name' => $name, 'conversion_factor' => ctype_digit($factor) ? (int) $factor : $factor];
        }

        return $units;
    }

    private function toBoolean(?string $value): bool|string|null
    {
        return match (Str::lower((string) $value)) {
            '1', 'yes', 'true' => true,
            '0', 'no', 'false' => false,
            default => $value,
        };
    }
}
