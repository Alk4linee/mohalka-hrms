@php
    $usesPeriod = $types[$type]['usesPeriod'];
    $query = request()->except('type', 'page');
    $exportUrl = fn ($format) => route('reports.export', ['type' => $type, 'format' => $format, ...$query]);
@endphp

<x-layouts.app title="Laporan" :breadcrumbs="['Laporan' => null]">
    <div x-data="{ loading: false }">
        <x-page-header title="Laporan" icon="file-bar-chart" description="Laporan kepegawaian Mohalka Company yang dapat diekspor">
            <x-slot:actions>
                <x-button :href="$exportUrl('excel')" variant="secondary" icon="file-spreadsheet"
                          x-on:click="$store.toast.push('success', 'Menyiapkan file Excel...')">Export Excel</x-button>
                <x-button :href="$exportUrl('pdf')" icon="file-text"
                          x-on:click="$store.toast.push('success', 'Menyiapkan file PDF...')">Export PDF</x-button>
            </x-slot:actions>
        </x-page-header>

        {{-- Jenis laporan --}}
        <div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
            @foreach ($types as $key => $item)
                <a href="{{ route('reports.index', ['type' => $key, ...request()->only('from', 'to', 'department')]) }}"
                   @class([
                       'glass flex items-start gap-3 p-4 transition hover:-translate-y-0.5',
                       '!bg-navy text-white shadow-lg shadow-navy/25' => $type === $key,
                   ])>
                    <span @class(['flex size-10 shrink-0 items-center justify-center rounded-xl', 'bg-white/15' => $type === $key, 'bg-mist text-navy' => $type !== $key])>
                        <i data-lucide="{{ $item['icon'] }}" class="size-5"></i>
                    </span>
                    <span class="min-w-0">
                        <span @class(['block text-sm font-bold', 'text-navy' => $type !== $key])>{{ $item['label'] }}</span>
                        <span @class(['block text-xs', 'text-soft' => $type === $key, 'text-corporate' => $type !== $key])>{{ $item['description'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Filter --}}
        <form method="GET" class="glass mb-6 grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4" @submit="loading = true">
            <input type="hidden" name="type" value="{{ $type }}">
            @if ($usesPeriod)
                <label class="flex items-center gap-2 rounded-xl border border-soft bg-white/70 px-3 text-sm text-corporate">
                    Dari <input type="date" name="from" value="{{ $filters['from']->toDateString() }}" x-on:change="$el.form.requestSubmit()" class="w-full bg-transparent py-2.5 text-ink focus:outline-none">
                </label>
                <label class="flex items-center gap-2 rounded-xl border border-soft bg-white/70 px-3 text-sm text-corporate">
                    s.d. <input type="date" name="to" value="{{ $filters['to']->toDateString() }}" x-on:change="$el.form.requestSubmit()" class="w-full bg-transparent py-2.5 text-ink focus:outline-none">
                </label>
            @endif
            @if ($canChooseDepartment)
                <x-filter-select name="department" :options="$departments" placeholder="Semua departemen" />
            @endif
            @if ($statusOptions !== [])
                <x-filter-select name="status" :options="$statusOptions" placeholder="Semua status" />
            @endif
        </form>

        {{-- Pratinjau --}}
        <section class="glass overflow-hidden transition" :class="loading && 'opacity-50'">
            <div class="flex flex-col gap-2 border-b border-white/70 px-6 py-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-navy">{{ $report->title }}</h2>
                    <p class="text-sm text-corporate">{{ $report->period }} · {{ $report->scope }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($report->summary as $label => $value)
                        <span class="rounded-xl bg-white/60 px-3 py-1.5 text-xs text-corporate">
                            {{ $label }}: <strong class="text-navy">{{ is_numeric($value) ? number_format((float) $value, 0, ',', '.') : $value }}</strong>
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-white/40 text-xs uppercase tracking-wide text-corporate">
                        <tr>
                            @foreach ($report->columns as $index => $column)
                                <th @class(['whitespace-nowrap px-4 py-3 font-semibold', 'text-right' => $report->isNumeric($index)])>{{ $column['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/70">
                        @forelse ($previewRows as $row)
                            <tr class="hover:bg-white/40">
                                @foreach (array_values($row) as $index => $value)
                                    <td @class(['px-4 py-2.5 text-ink/80', 'text-right tabular-nums' => $report->isNumeric($index), 'max-w-xs truncate' => ! $report->isNumeric($index)])>
                                        {{ $report->display($index, $value) }}
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($report->columns) }}"><x-empty-state icon="file-search" title="Tidak ada data untuk filter ini" /></td></tr>
                        @endforelse
                        @if ($report->totals !== [] && $previewRows !== [])
                            <tr class="bg-mist/70 font-bold text-navy">
                                @foreach ($report->columns as $index => $column)
                                    <td @class(['px-4 py-3', 'text-right tabular-nums' => $report->isNumeric($index)])>
                                        {{ $index === 0 ? 'TOTAL' : (array_key_exists($index, $report->totals) ? $report->display($index, $report->totals[$index]) : '') }}
                                    </td>
                                @endforeach
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            @if (count($report->rows) > count($previewRows))
                <p class="border-t border-white/70 px-6 py-4 text-sm text-corporate">
                    Pratinjau menampilkan {{ count($previewRows) }} dari {{ count($report->rows) }} baris. Gunakan Export untuk data lengkap.
                </p>
            @endif
        </section>
    </div>
</x-layouts.app>
