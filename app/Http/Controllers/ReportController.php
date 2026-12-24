<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\ReportType;
use App\Models\User;
use App\Services\ReportService;
use App\Services\ShopSettingService;
use App\Services\SpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /** Rows shown on the screen; exports always contain everything. */
    private const SCREEN_ROWS = 500;

    public function __construct(private readonly ReportService $reportService) {}

    public function index(): View
    {
        return view('reports.index', [
            'types' => array_filter(ReportType::cases(), fn (ReportType $type): bool => Gate::allows($type->permission()->value)),
        ]);
    }

    public function show(Request $request, ReportType $type): View
    {
        $filters = $this->filters($request, $type);

        return view('reports.show', [
            'type' => $type,
            'report' => $this->reportService->build($type, $filters),
            'filters' => $filters,
            'limit' => self::SCREEN_ROWS,
            'cashiers' => User::withTrashed()->orderBy('full_name')->pluck('full_name', 'id'),
        ]);
    }

    public function export(Request $request, ReportType $type, SpreadsheetService $spreadsheetService): StreamedResponse
    {
        $filters = $this->filters($request, $type);
        $format = $request->validate(['format' => ['required', Rule::in(['csv', 'xlsx'])]])['format'];
        $report = $this->reportService->build($type, $filters);
        $isNumber = array_values($report->columns);

        $rows = (function () use ($report, $isNumber): \Generator {
            foreach ($report->rows as $row) {
                yield array_map(fn (string|int|null $value, bool $number): string|int|float|null => $number && is_string($value) ? (float) $value : $value, $row, $isNumber);
            }

            yield [''];

            foreach ($report->summary as $label => $value) {
                yield [$label, is_string($value) ? (float) $value : $value];
            }
        })();

        return $spreadsheetService->download($this->fileName($type, $filters), $format, array_keys($report->columns), $rows);
    }

    /**
     * A clean page that opens the print dialog, where it can be saved as a PDF.
     * The browser renders Bangla text correctly, which PHP PDF libraries do not.
     */
    public function print(Request $request, ReportType $type, ShopSettingService $shopSettingService): View
    {
        $filters = $this->filters($request, $type);

        return view('reports.print', [
            'type' => $type,
            'report' => $this->reportService->build($type, $filters),
            'filters' => $filters,
            'fileName' => $this->fileName($type, $filters),
            'shop' => $shopSettingService->get(),
        ]);
    }

    /**
     * @return array{from: Carbon, to: Carbon, group: string, cashier_id: int|null, payment_method: string|null, days: int}
     */
    private function filters(Request $request, ReportType $type): array
    {
        Gate::authorize($type->permission()->value);

        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'group' => ['nullable', Rule::in(['invoice', 'date', 'cashier', 'payment_method'])],
            'cashier_id' => ['nullable', 'integer'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)->only(PaymentMethod::forCustomers())],
            'days' => ['nullable', 'integer', 'between:1,3650'],
        ]);

        $to = isset($data['to']) ? Carbon::parse($data['to']) : today();

        return [
            'from' => isset($data['from']) ? Carbon::parse($data['from']) : $to->copy()->startOfMonth(),
            'to' => $to,
            'group' => $data['group'] ?? 'invoice',
            'cashier_id' => isset($data['cashier_id']) ? (int) $data['cashier_id'] : null,
            'payment_method' => $data['payment_method'] ?? null,
            'days' => (int) ($data['days'] ?? 90),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function fileName(ReportType $type, array $filters): string
    {
        return $type->value.'-'.($type->hasDateRange() ? $filters['from']->format('Y-m-d').'-to-'.$filters['to']->format('Y-m-d') : now()->format('Y-m-d'));
    }
}
