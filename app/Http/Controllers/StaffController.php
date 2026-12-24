<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $staffService) {}

    public function index(): View
    {
        return view('staff.index', [
            'staff' => User::with('role')->orderBy('full_name')->orderBy('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('staff.form', ['staff' => new User(['is_active' => true]), 'roles' => $this->roles()]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $staff = $this->staffService->create($request->validated(), $request->user(), $request->ip());

        return redirect()->route('staff.index')->with('status', "{$staff->full_name} has been added.");
    }

    public function edit(User $staff): View
    {
        Gate::authorize('update', $staff);

        return view('staff.form', ['staff' => $staff, 'roles' => $this->roles()]);
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        $this->staffService->update($staff, $request->validated(), $request->user(), $request->ip());

        return redirect()->route('staff.index')->with('status', "{$staff->full_name} has been updated.");
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        Gate::authorize('delete', $staff);

        $this->staffService->delete($staff, $request->user(), $request->ip());

        return redirect()->route('staff.index')->with('status', "{$staff->full_name} has been deleted.");
    }

    /**
     * @return Collection<int, Role>
     */
    private function roles(): Collection
    {
        return Role::orderBy('id')->get();
    }
}
