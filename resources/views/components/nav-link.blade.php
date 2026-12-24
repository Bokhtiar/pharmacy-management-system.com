@props(['route', 'active' => $route])

<a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs($active)) aria-current="page" @endif>{{ $slot }}</a>
