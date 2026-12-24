@extends('layouts.app')

@section('title', $staff->exists ? 'Edit staff' : 'Add staff')

@section('content')
    <form method="POST" action="{{ $staff->exists ? route('staff.update', $staff) : route('staff.store') }}" class="card form">
        @csrf
        @if ($staff->exists)
            @method('PUT')
        @endif

        <x-field name="full_name" label="Full name" :value="$staff->full_name" required maxlength="120" />
        <x-field name="email" label="Email" type="email" :value="$staff->email" required maxlength="150" />
        <x-field name="phone" label="Phone" type="tel" :value="$staff->phone" required maxlength="30" />

        <div class="field">
            <label for="role_id">Role<span aria-hidden="true"> *</span></label>
            <select id="role_id" name="role_id" required @error('role_id') aria-invalid="true" aria-describedby="role_id-error" @enderror>
                <option value="">Select a role</option>
                @foreach ($roles as $role)
                    @if (! $role->isAdmin() || auth()->user()->isAdmin())
                        <option value="{{ $role->id }}" @selected((int) old('role_id', $staff->role_id) === $role->id)>{{ ucfirst($role->name) }}</option>
                    @endif
                @endforeach
            </select>
            @error('role_id')<p class="field-error" id="role_id-error">{{ $message }}</p>@enderror
        </div>

        <x-checkbox name="is_active" label="Active (can log in)" :checked="$staff->is_active" />

        <x-field name="password" label="Password" type="password" :required="! $staff->exists" autocomplete="new-password" :hint="$staff->exists ? 'Leave empty to keep the current password.' : 'At least 8 characters.'" />
        <x-field name="password_confirmation" label="Confirm password" type="password" :required="! $staff->exists" autocomplete="new-password" />

        <button type="submit" class="button">Save</button>
        <a class="button button-secondary" href="{{ route('staff.index') }}">Cancel</a>
    </form>
@endsection
