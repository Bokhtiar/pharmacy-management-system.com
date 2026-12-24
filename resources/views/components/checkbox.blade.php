@props(['name', 'label', 'checked' => false])

<div class="field">
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="check">
        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked))>
        {{ $label }}
    </label>
    @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
