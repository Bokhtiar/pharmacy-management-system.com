<?php

namespace App\Http\Controllers;

use App\Enums\PermissionCode;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Everyone gets the quick actions; figures need the report permission.
     */
    public function __invoke(Request $request, DashboardService $dashboardService): View
    {
        if (! $request->user()->hasPermission(PermissionCode::ReportView)) {
            return view('welcome', ['today' => null]);
        }

        $days = (int) ($request->validate(['days' => ['nullable', Rule::in(['7', '30'])]])['days'] ?? 7);

        return view('welcome', [
            'today' => $dashboardService->today(),
            'stock' => $dashboardService->stock(),
            'days' => $days,
            'trend' => $dashboardService->trend($days),
        ]);
    }
}
