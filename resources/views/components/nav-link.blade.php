@props(['route', 'active' => $route, 'params' => [], 'icon'])

<a href="{{ route($route, $params) }}" class="nav-link" @if (request()->routeIs($active)) aria-current="page" @endif>
    <x-nav-icon :name="$icon" />
    <span>{{ $slot }}</span>
</a>
