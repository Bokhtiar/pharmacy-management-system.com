@props(['route', 'active' => $route, 'params' => []])

<a href="{{ route($route, $params) }}" class="nav-link" @if (request()->routeIs($active)) aria-current="page" @endif>{{ $slot }}</a>
