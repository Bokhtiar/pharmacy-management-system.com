<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRolesRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function edit(): View
    {
        return view('roles.edit', [
            'roles' => Role::with('permissions')->orderBy('id')->get(),
            'permissions' => Permission::orderBy('module')->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateRolesRequest $request, RoleService $roleService): RedirectResponse
    {
        $roleService->updateRoles($request->validated('roles'), $request->user(), $request->ip());

        return redirect()->route('roles.edit')->with('status', 'Roles have been updated.');
    }
}
