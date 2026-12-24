@extends('layouts.app')

@section('title', 'Roles')

@section('content')
    <p class="muted">Tick what each role may do. Under every permission you see the sidebar menus it opens. The admin role always has everything.</p>

    <form method="POST" action="{{ route('roles.update') }}" data-roles-form>
        @csrf
        @method('PUT')

        <div class="card table-wrap roles-card">
            <table class="matrix roles">
                <thead>
                    <tr>
                        <th scope="col">Menu and permission</th>
                        @foreach ($roles as $role)
                            <th scope="col">{{ ucfirst($role->name) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr class="roles-all">
                        <th scope="row">Select all</th>
                        @foreach ($roles as $role)
                            <td><input type="checkbox" data-check-all="{{ $role->id }}" aria-label="Select all: {{ $role->name }}" @disabled($role->isAdmin() || auth()->user()->cannot('update', $role))></td>
                        @endforeach
                    </tr>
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
                </tbody>
                @foreach ($groups as $group => $permissions)
                    <tbody>
                        <tr class="roles-group">
                            <th scope="rowgroup">{{ $group }}</th>
                            @foreach ($roles as $role)
                                <td><input type="checkbox" data-check-group="{{ $role->id }}:{{ $group }}" aria-label="All of {{ $group }}: {{ $role->name }}" title="All of {{ $group }}" @disabled($role->isAdmin() || auth()->user()->cannot('update', $role))></td>
                            @endforeach
                        </tr>
                        @foreach ($permissions as $permission)
                            @php($id = $permissionIds[$permission->value])
                            <tr>
                                <th scope="row">
                                    {{ $permission->description() }} <small class="muted">{{ $permission->value }}</small>
                                    <span class="menu-chips">
                                        @forelse ($permission->menus() as $menu => $icon)
                                            <span class="menu-chip"><x-nav-icon :name="$icon" />{{ $menu }}</span>
                                        @empty
                                            <span class="muted">Extra right, opens no menu by itself</span>
                                        @endforelse
                                    </span>
                                </th>
                                @foreach ($roles as $role)
                                    <td>
                                        <input type="checkbox" name="roles[{{ $role->id }}][permissions][]" value="{{ $id }}" data-role="{{ $role->id }}" data-group="{{ $group }}" aria-label="{{ $permission->description() }}: {{ $role->name }}"
                                            @checked(in_array($id, session()->hasOldInput() ? old("roles.{$role->id}.permissions", $role->isAdmin() ? $permissionIds->all() : []) : $role->permissions->modelKeys()))
                                            @disabled($role->isAdmin() || auth()->user()->cannot('update', $role))>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>

        <div class="roles-save">
            <span class="muted" data-roles-changed aria-live="polite"></span>
            <button type="submit" class="button">Save roles</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/roles-form.js') }}" defer></script>
@endpush
