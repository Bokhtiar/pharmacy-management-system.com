@extends('layouts.app')

@section('title', 'Import medicines')

@section('content')
    @if ($result)
        <div class="alert {{ $result['errors'] ? 'alert-error' : 'alert-success' }}" role="status">
            {{ $result['created'] }} medicines added. {{ count($result['errors']) }} rows rejected.
        </div>
    @endif

    <form method="POST" action="{{ route('medicines.import.store') }}" enctype="multipart/form-data" class="card form">
        @csrf
        <p>Upload a CSV or Excel file. Valid rows are added and invalid rows are listed below. New manufacturers, categories and racks are created automatically.</p>
        <p><a href="{{ route('medicines.import.template') }}">Download the template</a></p>
        <x-field name="file" label="File" type="file" accept=".csv,.xlsx" required hint="Up to 2 MB and 5,000 rows. Write units like Piece:1|Strip:10|Box:100." />
        <button type="submit" class="button">Import</button>
        <a class="button button-secondary" href="{{ route('medicines.index') }}">Back to medicines</a>
    </form>

    @if ($result && $result['errors'])
        <h2>Rejected rows</h2>
        <div class="card table-wrap">
            <table>
                <thead><tr><th scope="col">Row</th><th scope="col">Problem</th></tr></thead>
                <tbody>
                    @foreach ($result['errors'] as $error)
                        <tr><td>{{ $error['line'] }}</td><td>{{ implode(' ', $error['messages']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
