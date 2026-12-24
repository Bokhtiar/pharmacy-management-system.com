@props(['action', 'confirm'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="button button-danger">{{ $slot->isEmpty() ? 'Delete' : $slot }}</button>
</form>
