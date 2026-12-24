<nav class="tabs" aria-label="System settings">
    @foreach (\App\Enums\MasterType::cases() as $tab)
        @can($tab->permission()->value)
            <a href="{{ route('masters.index', $tab) }}" @if ($tab === ($type ?? null)) aria-current="page" @endif>{{ $tab->label() }}</a>
        @endcan
    @endforeach
    @can('settings.manage')
        <a href="{{ route('settings.edit') }}" @if (request()->routeIs('settings.*')) aria-current="page" @endif>Shop</a>
    @endcan
</nav>
