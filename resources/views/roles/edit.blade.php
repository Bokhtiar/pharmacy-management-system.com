@extends('layouts.app')

@section('title', 'Roles')

@section('content')
    <p class="muted">The admin role always has every permission.</p>

    <form method="POST" action="{{ route('roles.update') }}">
        @csrf
        @method('PUT')

        <div class="card table-wrap">
            <table class="matrix">
                <thead>
                    <tr>
                        <th scope="col">Permission</th>
                        @foreach ($roles as $role)
                            <th scope="col">{{ ucfirst($role->name) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">Maximum discount (%)</th>
                        @foreach ($roles as $role)
                            @php($key = "roles.{$role->id}.max_discount_percent")
                            <td>
                                <input type="number" name="roles[{{ $role->id }}][max_discount_percent]" value="{{ old($key, $role->max_discount_percent) }}" min="0" max="100" step="0.01" required aria-label="Maximum discount for {{ $role->name }}" @cannot('update', $role) disabled @endcannot @error($key) aria-invalid="true" @enderror>
                                @error($key)<p class="field-error">{{ $message }}</p>@enderror
                            </td>
                        @endforeach
                    </tr>
                    @foreach ($permissions as $permission)
                        <tr>
                            <th scope="row">{{ $permission->description }}<br><small class="muted">{{ $permission->code }}</small></th>
                            @foreach ($roles as $role)
                                <td>
                                    <input type="checkbox" name="roles[{{ $role->id }}][permissions][]" value="{{ $permission->id }}" aria-label="{{ $permission->description }}: {{ $role->name }}"
                                        @checked(in_array($permission->id, session()->hasOldInput() ? old("roles.{$role->id}.permissions", $role->isAdmin() ? $permissions->modelKeys() : []) : $role->permissions->modelKeys()))
                                        @disabled($role->isAdmin() || auth()->user()->cannot('update', $role))>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p><button type="submit" class="button">Save roles</button></p>
    </form>
@endsection
