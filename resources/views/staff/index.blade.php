@extends('layouts.app')

@section('title', 'Staff')

@section('content')
    <div class="toolbar">
        <span class="muted">{{ $staff->total() }} staff</span>
        <a class="button" href="{{ route('staff.create') }}">Add staff</a>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($staff as $member)
                    <tr>
                        <td>{{ $member->full_name }}</td>
                        <td>{{ $member->email }}</td>
                        <td>{{ $member->phone }}</td>
                        <td>{{ ucfirst($member->role->name) }}</td>
                        <td><span @class(['badge', 'badge-off' => ! $member->is_active])>{{ $member->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <div class="actions">
                                @can('update', $member)
                                    <a class="button button-secondary" href="{{ route('staff.edit', $member) }}">Edit</a>
                                @endcan
                                @can('delete', $member)
                                    <form method="POST" action="{{ route('staff.destroy', $member) }}" data-confirm="Delete {{ $member->full_name }}? They will no longer be able to log in.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button button-danger">Delete</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No staff yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $staff->links() }}
@endsection
