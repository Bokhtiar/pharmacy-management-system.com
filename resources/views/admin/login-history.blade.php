@extends('layouts.app')

@section('title', 'Login history')

@section('content')
    <form method="GET" class="card inline-form">
        <x-select name="user_id" label="User" :options="$users" :value="request('user_id')" placeholder="All" />
        <x-select name="event_type" label="Event" :options="collect(\App\Enums\LoginEventType::cases())->mapWithKeys(fn ($event) => [$event->value => str($event->value)->replace('_', ' ')->lower()->ucfirst()])" :value="request('event_type')" placeholder="All" />
        <x-field name="from" label="From" type="date" :value="request('from')" />
        <x-field name="to" label="To" type="date" :value="request('to')" />
        <button type="submit" class="button">Filter</button>
    </form>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">User</th><th scope="col">Event</th><th scope="col">IP address</th><th scope="col">Browser</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d M Y, h:i:s A') }}</td>
                        <td>{{ $log->user?->full_name ?? 'Unknown' }}@if ($log->attempted_email)<br><span class="muted">{{ $log->attempted_email }}</span>@endif</td>
                        <td><span @class(['badge', 'badge-danger' => $log->event_type === \App\Enums\LoginEventType::LoginFailed])>{{ str($log->event_type->value)->replace('_', ' ')->lower()->ucfirst() }}</span></td>
                        <td>{{ $log->ip_address }}</td><td>{{ str($log->user_agent)->limit(80) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Nothing found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
@endsection
