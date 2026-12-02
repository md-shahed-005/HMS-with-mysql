<x-hotel::document-layout :client="$client" :setting="$setting" :for-pdf="$forPdf" :title="$table->title">
    <p class="muted">@if ($dated) {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} @else {{ __('hotel::hotel.as_of_now') }} @endif</p>

    <table class="lines">
        <thead>
            <tr>
                @foreach ($table->columns as $key => $heading)
                    <th class="{{ $table->isNumeric($key) ? 'num' : '' }}">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($table->rows as $row)
                <tr>
                    @foreach ($table->columns as $key => $heading)
                        <td class="{{ $table->isNumeric($key) ? 'num' : '' }}">{{ $table->format($key, $row[$key] ?? null) }}</td>
                    @endforeach
                </tr>
            @endforeach
            @if ($table->totals !== null)
                <tr>
                    @foreach ($table->columns as $key => $heading)
                        <td class="{{ $table->isNumeric($key) ? 'num' : '' }}" style="font-weight:bold; border-top:2px solid #0f172a">{{ $table->format($key, $table->totals[$key] ?? null) }}</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>
</x-hotel::document-layout>
