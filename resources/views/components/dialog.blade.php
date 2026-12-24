@props(['id', 'title', 'open' => false])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if ($open) data-open-on-load @endif>
    <div class="toolbar">
        <h2 id="{{ $id }}-title">{{ $title }}</h2>
        <button type="button" class="button button-secondary" data-close-dialog>Close</button>
    </div>
    {{ $slot }}
</dialog>
