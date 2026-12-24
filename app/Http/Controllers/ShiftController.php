<?php

namespace App\Http\Controllers;

use App\Enums\PermissionCode;
use App\Models\CashRegisterShift;
use App\Services\ShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShiftController extends Controller
{
    private const CASH_RULES = ['required', 'numeric', 'decimal:0,2', 'between:0,99999999'];

    public function __construct(private readonly ShiftService $shiftService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('shifts.index', [
            'current' => $this->shiftService->current($user),
            'shifts' => CashRegisterShift::with(['opener', 'closer'])
                ->unless($user->hasPermission(PermissionCode::ReportView), fn ($query) => $query->where('opened_by', $user->id))
                ->latest('id')->paginate(25),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(PermissionCode::PosCreate->value);

        $data = $request->validate(['opening_cash' => self::CASH_RULES, 'notes' => ['nullable', 'string', 'max:1000']]);
        $this->shiftService->open($request->user(), $data['opening_cash'], $data['notes'] ?? null);

        return redirect()->route('shifts.index')->with('status', 'Your shift is open.');
    }

    public function show(CashRegisterShift $shift): View
    {
        Gate::authorize('view', $shift);

        return view('shifts.show', [
            'shift' => $shift->load(['opener', 'closer']),
            'summary' => $this->shiftService->cashSummary($shift),
        ]);
    }

    public function close(Request $request, CashRegisterShift $shift): RedirectResponse
    {
        Gate::authorize('close', $shift);

        $data = $request->validate(['actual_cash' => self::CASH_RULES, 'notes' => ['nullable', 'string', 'max:1000']]);
        $this->shiftService->close($shift, $request->user(), $data['actual_cash'], $data['notes'] ?? null);

        return redirect()->route('shifts.show', $shift)->with('status', 'The shift has been closed.');
    }
}
