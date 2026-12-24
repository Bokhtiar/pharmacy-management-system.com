@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <div class="tiles">
        @foreach ($types as $type)
            <a class="card tile" href="{{ route('reports.show', $type) }}"><b>{{ $type->label() }}</b><small>{{ $type->description() }}</small></a>
        @endforeach
    </div>
@endsection
