{{-- A ReportTable on screen. Expects: $table. --}}
<div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
            <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                <tr>
                    @foreach ($table->columns as $key => $heading)
                        <th class="px-4 py-3 {{ $table->isNumeric($key) ? 'text-right' : '' }}">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($table->rows as $row)
                    <tr class="hover:bg-slate-50/70">
                        @foreach ($table->columns as $key => $heading)
                            <td class="px-4 py-2.5 text-xs {{ $table->isNumeric($key) ? 'text-right whitespace-nowrap' : 'text-slate-700' }}">{{ $table->format($key, $row[$key] ?? null) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($table->columns) }}" class="py-10 text-center text-sm text-slate-500">{{ __('admin.no_records_found') }}</td></tr>
                @endforelse
            </tbody>
            @if ($table->totals !== null && $table->rows !== [])
                <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                    <tr>
                        @foreach ($table->columns as $key => $heading)
                            <td class="px-4 py-3 text-xs font-extrabold text-slate-900 {{ $table->isNumeric($key) ? 'text-right whitespace-nowrap' : '' }}">{{ $table->format($key, $table->totals[$key] ?? null) }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
