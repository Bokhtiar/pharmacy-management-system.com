@extends('layouts.app')

@section('title', 'Audit logs')

@section('content')
    <form method="GET" class="card inline-form">
        <x-select name="user_id" label="User" :options="$users" :value="request('user_id')" placeholder="All" />
        <x-select name="action" label="Action" :options="$actions" :value="request('action')" placeholder="All" />
        <x-select name="entity_type" label="Record type" :options="$entityTypes" :value="request('entity_type')" placeholder="All" />
        <x-field name="from" label="From" type="date" :value="request('from')" />
        <x-field name="to" label="To" type="date" :value="request('to')" />
        <button type="submit" class="button">Filter</button>
    </form>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Record</th><th scope="col">IP address</th><th scope="col">Changes</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d M Y, h:i:s A') }}</td><td>{{ $log->user->full_name }}</td><td>{{ $log->action }}</td>
                        <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td><td>{{ $log->ip_address }}</td>
                        <td>
                            <details>
                                <summary>Show</summary>
                                <table class="diff">
                                    <thead><tr><th scope="col">Field</th><th scope="col">Before</th><th scope="col">After</th></tr></thead>
                                    <tbody>
                                        @foreach (array_keys(($log->old_values ?? []) + ($log->new_values ?? [])) as $field)
                                            @php([$old, $new] = [$log->old_values[$field] ?? null, $log->new_values[$field] ?? null])
                                            <tr @class(['changed' => $old !== $new])>
                                                <th scope="row">{{ $field }}</th>
                                                <td>{{ is_scalar($old) && ! is_bool($old) ? $old : ($old === null ? '–' : json_encode($old, JSON_UNESCAPED_UNICODE)) }}</td>
                                                <td>{{ is_scalar($new) && ! is_bool($new) ? $new : ($new === null ? '–' : json_encode($new, JSON_UNESCAPED_UNICODE)) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Nothing found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection
