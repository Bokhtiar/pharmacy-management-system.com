@props(['name'])
<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>
            @break
        @case('pos')
            <circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.5L21 8H7"/>
            @break
        @case('sales')
            <path d="M7 3h8l4 4v14H7z"/><path d="M15 3v4h4"/><path d="M10 12h6M10 16h4"/>
            @break
        @case('returns')
            <path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 1 1 0 12h-3"/>
            @break
        @case('customers')
            <circle cx="9" cy="8" r="3"/><path d="M3.5 19a5.5 5.5 0 0 1 11 0"/><circle cx="17" cy="9" r="2.4"/><path d="M16 19a4.5 4.5 0 0 1 4.5-4.2"/>
            @break
        @case('shifts')
            <circle cx="12" cy="12" r="8"/><path d="M12 8v4.5l3 1.8"/>
            @break
        @case('medicines')
            <path d="M8.5 4.5h7v4.2l2.3 2.3a4 4 0 0 1 0 5.6l-3.4 3.4a4 4 0 0 1-5.6 0L6.5 16.6a4 4 0 0 1 0-5.6L8.5 8.7z"/><path d="M9 13h6"/>
            @break
        @case('catalog')
            <path d="M4 7.5 12 4l8 3.5-8 3.5z"/><path d="M4 12.5 12 16l8-3.5"/><path d="M4 17 12 20.5 20 17"/>
            @break
        @case('stock')
            <path d="M3 8.5 12 4l9 4.5v7L12 20 3 15.5z"/><path d="M12 12v8"/><path d="M3 8.5 12 13l9-4.5"/>
            @break
        @case('expiry')
            <rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/><path d="M12 14v3"/>
            @break
        @case('adjustments')
            <path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>
            @break
        @case('audits')
            <rect x="6" y="4" width="12" height="16" rx="2"/><path d="M9 4.5h6V7H9z"/><path d="m9 13 2 2 4-4"/>
            @break
        @case('purchases')
            <path d="M3 7h11v10H3z"/><path d="M14 10h4l3 3v4h-7"/><circle cx="7" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/>
            @break
        @case('orders')
            <path d="M8 4h8v3H8z"/><rect x="5" y="6" width="14" height="14" rx="2"/><path d="M9 12h6M9 16h4"/>
            @break
        @case('purchase-returns')
            <path d="M4 8h11l5 5v7H4z"/><path d="M15 8v5h5"/><path d="M9 16h6"/>
            @break
        @case('suppliers')
            <path d="M4 20V8l8-4 8 4v12"/><path d="M9 20v-6h6v6"/><path d="M9 10h.01M15 10h.01"/>
            @break
        @case('expenses')
            <rect x="3" y="7" width="18" height="12" rx="2"/><path d="M3 11h18"/><path d="M8 7V5.5A1.5 1.5 0 0 1 9.5 4h5A1.5 1.5 0 0 1 16 5.5V7"/>
            @break
        @case('reports')
            <path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v-4M12 15V8M16 15v-6"/>
            @break
        @case('staff')
            <circle cx="12" cy="8" r="3.2"/><path d="M5 19.5a7 7 0 0 1 14 0"/>
            @break
        @case('roles')
            <path d="M12 3 5 6v6c0 4.2 2.8 7.2 7 8.5 4.2-1.3 7-4.3 7-8.5V6z"/>
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3"/><path d="M12 3.5v2.2M12 18.3v2.2M4.8 7.2l1.9 1.1M17.3 15.7l1.9 1.1M4.8 16.8l1.9-1.1M17.3 8.3l1.9-1.1"/>
            @break
        @case('audit')
            <path d="M8 6h12M8 12h12M8 18h12"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>
            @break
        @case('history')
            <path d="M4 12a8 8 0 1 0 2.3-5.6"/><path d="M4 5v4h4"/><path d="M12 8v4.5l3 1.7"/>
            @break
        @case('backups')
            <ellipse cx="12" cy="6.5" rx="7" ry="2.5"/><path d="M5 6.5v5c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5v-5"/><path d="M5 11.5v5c0 1.4 3.1 2.5 7 2.5s7-1.1 7-2.5v-5"/>
            @break
    @endswitch
</svg>
