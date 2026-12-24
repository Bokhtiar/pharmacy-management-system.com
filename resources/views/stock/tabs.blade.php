<nav class="tabs" aria-label="Stock views">
    <a href="{{ route('stock.index') }}" @if (request()->routeIs('stock.*')) aria-current="page" @endif>By medicine</a>
    <a href="{{ route('batches.index') }}" @if (request()->routeIs('batches.*')) aria-current="page" @endif>By batch and expiry</a>
</nav>
