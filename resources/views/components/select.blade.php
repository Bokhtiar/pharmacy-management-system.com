@props(['name', 'label', 'options', 'value' => null, 'required' => false, 'placeholder' => null, 'create' => null])
{{-- "create" adds a "+" button that opens a popup to add an option (App\Support\QuickCreate). --}}
@php
    $quickCreate = $create === null ? null : \App\Support\QuickCreate::for($create);
    $canCreate = $quickCreate !== null && auth()->user()->can($quickCreate->permission->value);
@endphp

<div class="field">
    <label for="{{ $name }}">{{ $label }}@if ($required)<span aria-hidden="true"> *</span>@endif</label>
    <div class="select-row">
        <select id="{{ $name }}" name="{{ $name }}" @if ($canCreate) data-creatable="{{ $create }}" @endif @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror {{ $attributes }}>
            @if ($placeholder !== null)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
        @if ($canCreate)
            <button type="button" class="button button-add" data-quick-create="{{ $create }}" data-target="{{ $name }}" aria-label="{{ $quickCreate->title }}" title="{{ $quickCreate->title }}">+</button>
        @endif
    </div>
    @error($name)
        <p class="field-error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>

@if ($canCreate)
    @push('dialogs')
        <x-quick-create :id="$create" :config="$quickCreate" />
    @endpush
    @pushOnce('scripts')
        <script src="{{ asset('js/quick-create.js') }}" defer></script>
    @endPushOnce
@endif
