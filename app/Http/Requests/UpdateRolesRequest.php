<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRolesRequest extends FormRequest
{
    /**
     * Every role this user may edit must be present, so a partial request can
     * never silently remove permissions.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = ['roles' => ['required', 'array']];

        foreach (Role::all()->filter(fn (Role $role): bool => $this->user()->can('update', $role)) as $role) {
            $rules["roles.{$role->id}"] = ['required', 'array'];
            $rules["roles.{$role->id}.max_discount_percent"] = ['required', 'numeric', 'decimal:0,2', 'between:0,100'];
            $rules["roles.{$role->id}.permissions"] = ['sometimes', 'array'];
            $rules["roles.{$role->id}.permissions.*"] = ['integer', Rule::exists('permissions', 'id')];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['roles.*.max_discount_percent' => 'maximum discount'];
    }
}
