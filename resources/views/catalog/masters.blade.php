@extends('layouts.app')

@section('title', 'Catalog setup')

@section('content')
    <nav class="tabs" aria-label="Catalog lists">
        @foreach (\App\Enums\MasterType::cases() as $tab)
            <a href="{{ route('masters.index', $tab) }}" @if ($tab === $type) aria-current="page" @endif>{{ $tab->label() }}</a>
        @endforeach
    </nav>

    <form method="POST" action="{{ route('masters.store', $type) }}" class="card inline-form">
        @csrf
        @foreach ($type->fields() as $field => $maxLength)
            <x-field :name="$field" :label="ucfirst($field)" :required="$field === $type->keyField()" :maxlength="$maxLength" />
        @endforeach
        <button type="submit" class="button">Add</button>
    </form>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    @foreach ($type->fields() as $field => $maxLength)<th scope="col">{{ ucfirst($field) }}</th>@endforeach
                    <th scope="col">Medicines</th><th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        @foreach ($type->fields() as $field => $maxLength)<td>{{ $item->$field }}</td>@endforeach
                        <td>{{ $item->medicines_count }}</td>
                        <td>
                            <div class="actions">
                                <a class="button button-secondary" href="{{ route('masters.edit', [$type, $item->id]) }}">Edit</a>
                                <x-delete-button :action="route('masters.destroy', [$type, $item->id])" :confirm="'Delete '.$item->{$type->keyField()}.'?'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Nothing added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $items->links() }}
@endsection
