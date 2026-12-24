@extends('layouts.app')

@section('title', $type->label())

@section('content')
    @include('settings.tabs')

    <div class="toolbar">
        <form method="GET" class="actions" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search" aria-label="Search {{ $type->label() }}" maxlength="100">
            <button type="submit" class="button button-secondary">Search</button>
        </form>
        <button type="button" class="button" data-open-dialog="add-dialog">+ Add {{ $type->singular() }}</button>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    @foreach ($type->fields() as $field => $maxLength)<th scope="col">{{ ucfirst($field) }}</th>@endforeach
                    <th scope="col">{{ ucfirst($type->usedBy()) }}</th><th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        @foreach ($type->fields() as $field => $maxLength)<td>{{ $item->$field }}</td>@endforeach
                        <td>{{ $item->used_count }}</td>
                        <td>
                            <div class="actions">
                                <a class="button button-secondary" href="{{ route('masters.edit', [$type, $item->id]) }}">Edit</a>
                                <x-delete-button :action="route('masters.destroy', [$type, $item->id])" :confirm="'Delete '.$item->{$type->keyField()}.'?'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ request('q') ? 'Nothing found.' : 'Nothing added yet.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $items->links() }}

    <x-dialog id="add-dialog" title="Add {{ $type->singular() }}" :open="$errors->hasAny(array_keys($type->fields()))">
        <form method="POST" action="{{ route('masters.store', $type) }}">
            @csrf
            @foreach ($type->fields() as $field => $maxLength)
                <x-field :name="$field" :label="ucfirst($field)" :required="$field === $type->keyField()" :maxlength="$maxLength" />
            @endforeach
            <button type="submit" class="button">Save</button>
        </form>
    </x-dialog>
@endsection
