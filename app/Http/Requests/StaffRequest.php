<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $staff = $this->staff();

        return $staff === null || $this->user()->can('update', $staff);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $staff = $this->staff();

        return [
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff)],
            'phone' => ['required', 'string', 'max:30'],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'is_active' => ['required', 'boolean'],
            'password' => [$staff === null ? 'required' : 'nullable', 'string', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $actor = $this->user();
                $staff = $this->staff();

                if (! $actor->isAdmin() && Role::findOrFail($this->integer('role_id'))->isAdmin()) {
                    $validator->errors()->add('role_id', 'Only an admin can assign the admin role.');
                }

                if ($staff !== null && $actor->is($staff)) {
                    if ($this->integer('role_id') !== $staff->role_id) {
                        $validator->errors()->add('role_id', 'You cannot change your own role.');
                    }

                    if (! $this->boolean('is_active')) {
                        $validator->errors()->add('is_active', 'You cannot deactivate your own account.');
                    }
                }
            },
        ];
    }

    private function staff(): ?User
    {
        return $this->route('staff');
    }
}
