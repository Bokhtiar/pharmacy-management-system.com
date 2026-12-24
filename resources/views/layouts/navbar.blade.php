@php
    $name = auth()->user()->full_name;
    $initials = str($name)->explode(' ')->filter()->map(fn (string $part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp
<header class="topbar">
    <div class="topbar-start">
        <button class="menu-button button button-secondary" type="button" data-open-sidebar>Menu</button>
        <h1 class="topbar-title">@yield('title')</h1>
    </div>
    <div class="topbar-end">
        <p class="topbar-date muted">{{ now()->format('D, j M Y') }}</p>
        <div class="user-menu">
            <button class="user-menu-button" type="button" data-user-menu aria-expanded="false" aria-haspopup="true" aria-controls="user-menu-panel">
                <span class="avatar" aria-hidden="true">{{ $initials }}</span>
                <span class="user-menu-meta">
                    <strong>{{ $name }}</strong>
                    <span class="muted">{{ ucfirst(auth()->user()->role->name) }}</span>
                </span>
            </button>
            <div class="user-menu-panel" id="user-menu-panel" data-user-menu-panel hidden>
                <a href="{{ route('password.edit') }}">Change password</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </div>
        </div>
    </div>
</header>
