@extends('layouts.app')

@section('title', 'Edit '.$item->{$type->keyField()})

@section('content')
    <form method="POST" action="{{ route('masters.update', [$type, $item->id]) }}" class="card form">
        @csrf
        @method('PUT')
        @foreach ($type->fields() as $field => $maxLength)
            <x-field :name="$field" :label="ucfirst($field)" :value="$item->$field" :required="$field === $type->keyField()" :maxlength="$maxLength" />
        @endforeach
        <button type="submit" class="button">Save</button>
        <a class="button button-secondary" href="{{ route('masters.index', $type) }}">Cancel</a>
    </form>
@endsection
