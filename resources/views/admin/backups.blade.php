@extends('layouts.app')

@section('title', 'Backups')

@section('content')
    <div class="toolbar">
        <p class="muted">
            @if ($settings->auto_backup_enabled) A backup is made automatically every day at {{ $settings->auto_backup_time }}. @else Automatic backups are off. @endif
            Backups contain the database, not uploaded files. Download copies regularly and keep them on another device.
        </p>
        <form method="POST" action="{{ route('backups.store') }}">@csrf<button type="submit" class="button">Back up now</button></form>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">File</th><th scope="col">Date</th><th scope="col">Type</th><th scope="col" class="number">Size</th><th scope="col">Status</th><th scope="col">By</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($backups as $backup)
                    @php($ok = $backup->status === \App\Enums\BackupStatus::Success)
                    <tr>
                        <td>{{ $backup->file_name }}@if ($backup->error_message)<br><span class="field-error">{{ $backup->error_message }}</span>@endif</td>
                        <td>{{ $backup->created_at->format('d M Y, h:i A') }}</td><td>{{ ucfirst(strtolower($backup->backup_type->value)) }}</td>
                        <td class="number">{{ \Illuminate\Support\Number::fileSize($backup->size_bytes, 1) }}</td>
                        <td><span @class(['badge', 'badge-danger' => ! $ok])>{{ $ok ? 'Success' : 'Failed' }}</span></td>
                        <td>{{ $backup->creator?->full_name ?? 'System' }}</td>
                        <td>
                            @if ($ok)
                                <div class="actions">
                                    <a class="button button-secondary" href="{{ route('backups.download', $backup) }}">Download</a>
                                    @if (auth()->user()->isAdmin())<button type="button" class="button button-danger" data-open-dialog="restore-{{ $backup->id }}">Restore</button>@endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No backups yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $backups->links() }}

    @if (auth()->user()->isAdmin())
        @foreach ($backups->where('status', \App\Enums\BackupStatus::Success) as $backup)
            <x-dialog id="restore-{{ $backup->id }}" title="Restore backup">
                <p class="alert alert-error">All sales, stock and other changes made after {{ $backup->created_at->format('d M Y, h:i A') }} will be replaced. The current data is backed up first.</p>
                <form method="POST" action="{{ route('backups.restore', $backup) }}">
                    @csrf
                    <div class="field"><label for="confirm-{{ $backup->id }}">Type RESTORE to confirm</label><input id="confirm-{{ $backup->id }}" name="confirmation" required autocomplete="off"></div>
                    <div class="field"><label for="password-{{ $backup->id }}">Your password</label><input id="password-{{ $backup->id }}" name="current_password" type="password" required autocomplete="current-password"></div>
                    <button type="submit" class="button button-danger">Restore</button>
                </form>
            </x-dialog>
        @endforeach
    @endif
@endsection
