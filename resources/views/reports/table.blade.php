<table class="items">
    <thead><tr>@foreach ($report->columns as $heading => $isNumber)<th scope="col" @class(['number' => $isNumber])>{{ $heading }}</th>@endforeach</tr></thead>
    <tbody>
        @php($numbers = array_values($report->columns))
        @forelse ($rows as $row)
            <tr>@foreach ($row as $index => $value)<td @class(['number' => $numbers[$index]])>{{ $value }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($report->columns) }}">Nothing to show for these filters.</td></tr>
        @endforelse
    </tbody>
</table>
