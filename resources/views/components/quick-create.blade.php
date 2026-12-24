@props(['id', 'config'])

<x-dialog id="quick-{{ $id }}" :title="$config->title">
    <form method="POST" action="{{ $config->url }}" data-quick-form="{{ $id }}">
        @csrf
        @foreach ($config->defaults as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        @foreach ($config->fields as $field)
            <div class="field">
                <label for="quick-{{ $id }}-{{ $field['name'] }}">{{ $field['label'] }}@if ($field['required'])<span aria-hidden="true"> *</span>@endif</label>
                <input id="quick-{{ $id }}-{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" maxlength="{{ $field['max'] }}" autocomplete="off" @required($field['required'])>
            </div>
        @endforeach
        <p class="field-error" data-quick-error role="alert" hidden></p>
        <button type="submit" class="button">Save</button>
    </form>
</x-dialog>
