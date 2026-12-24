{{-- Net sales per day as one series. Each bar has a tooltip, and the table below holds the same figures. --}}
@php
    $highest = max(1, $trend->max('amount'));
    $step = 10 ** floor(log10($highest));
    $top = (int) (collect([1, 2, 2.5, 5, 10])->first(fn ($factor) => $factor * $step >= $highest) * $step);
    $slot = 720 / $days;
    $barWidth = min(24, $slot * 0.7);
    $labelEvery = $days === 30 ? 5 : 1;
@endphp
<section class="card chart" data-chart>
    <div class="toolbar">
        <h2>Net sales, last {{ $days }} days</h2>
        <nav class="actions" aria-label="Period">
            @foreach ([7, 30] as $option)
                <a class="button button-secondary" href="{{ route('home', ['days' => $option]) }}" @if ($option === $days) aria-current="true" @endif>{{ $option }} days</a>
            @endforeach
        </nav>
    </div>
    <div class="chart-area">
        <svg viewBox="0 0 800 240" role="img" aria-label="Bar chart of net sales per day. The table below shows the same figures.">
            @foreach ([0, 0.5, 1] as $line)
                <line x1="70" x2="790" y1="{{ 200 - 180 * $line }}" y2="{{ 200 - 180 * $line }}" class="chart-grid" />
                <text x="62" y="{{ 204 - 180 * $line }}" text-anchor="end">{{ number_format($top * $line / 100) }}</text>
            @endforeach
            @foreach ($trend as $index => $day)
                @php
                    $height = max(0, 180 * $day['amount'] / $top);
                    $x = 70 + $slot * $index;
                    $radius = min(4, $height);
                    $left = $x + ($slot - $barWidth) / 2;
                    $amount = \App\Support\Money::fromCents($day['amount']);
                @endphp
                <g data-tip="{{ $day['date']->format('D, d M') }}: {{ $amount }}">
                    <rect x="{{ $x }}" y="20" width="{{ $slot }}" height="180" class="chart-hit" />
                    @if ($height > 0)
                        <path class="chart-bar" d="M{{ $left }} 200V{{ 200 - $height + $radius }}q0 -{{ $radius }} {{ $radius }} -{{ $radius }}H{{ $left + $barWidth - $radius }}q{{ $radius }} 0 {{ $radius }} {{ $radius }}V200Z" />
                    @endif
                </g>
                @if (($days - 1 - $index) % $labelEvery === 0)
                    <text x="{{ $x + $slot / 2 }}" y="220" text-anchor="middle">{{ $day['date']->format('d M') }}</text>
                @endif
            @endforeach
        </svg>
        <div class="chart-tip" data-chart-tip hidden></div>
    </div>
    <details>
        <summary>Show as table</summary>
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col" class="number">Net sales</th></tr></thead>
            <tbody>@foreach ($trend as $day)<tr><td>{{ $day['date']->format('d M Y') }}</td><td class="number">{{ \App\Support\Money::fromCents($day['amount']) }}</td></tr>@endforeach</tbody>
        </table>
    </details>
</section>
@push('scripts')
    <script src="{{ asset('js/chart.js') }}" defer></script>
@endpush
