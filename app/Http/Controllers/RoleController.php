<?php

namespace App\Http\Controllers;

use App\Enums\PermissionCode;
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
        $ids = Permission::pluck('id', 'code');

        return view('roles.edit', [
            'roles' => Role::with('permissions')->orderBy('id')->get(),
            'permissionIds' => $ids,
            // In the order of the sidebar.
            'groups' => collect(['Counter', 'Inventory', 'Purchasing', 'Office'])->mapWithKeys(fn (string $group): array => [
                $group => array_filter(PermissionCode::cases(), fn (PermissionCode $code): bool => $code->group() === $group && $ids->has($code->value)),
            ]),
        ]);
    }

    public function update(UpdateRolesRequest $request, RoleService $roleService): RedirectResponse
    {
        $roleService->updateRoles($request->validated('roles'), $request->user(), $request->ip());

        return redirect()->route('roles.edit')->with('status', 'Roles have been updated.');
    }
}
