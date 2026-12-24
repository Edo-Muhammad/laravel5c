@props(['title', 'data', 'format' => null, 'full' => null, 'unit' => '', 'horizontal' => false])
{{-- Grafik batang satu seri: nilai di ujung batang, tooltip saat disorot atau difokus. --}}
@php
    $max = max(1, $data->max() ?? 0);
    $short = $format ?? fn ($value) => (string) $value;
    $long = $full ?? fn ($value) => trim("$value $unit");
@endphp
@once
    @push('styles')
        <style>
            .chart { --bar: #257de0; }
            [data-bs-theme=dark] .chart { --bar: #338ced; }
            .chart-cols { display: flex; height: 210px; align-items: flex-end; border-bottom: 1px solid var(--bs-border-color); }
            .chart-col { flex: 1 1 0; min-width: 0; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; }
            .chart-col .bar { width: min(24px, 70%); background: var(--bar); border-radius: 4px 4px 0 0; }
            .chart-labels { display: flex; }
            .chart-labels span { flex: 1 1 0; min-width: 0; text-align: center; }
            .chart small, .chart-labels { font-size: .75rem; color: var(--bs-secondary-color); }
            .chart-row { display: grid; grid-template-columns: minmax(9rem, 28%) 1fr; gap: .75rem; align-items: center; padding: .3rem 0; }
            .chart-row .bar { height: 16px; background: var(--bar); border-radius: 0 4px 4px 0; }
            .chart [data-tip] { position: relative; }
            .chart [data-tip]:hover .bar, .chart [data-tip]:focus .bar { filter: brightness(1.15); }
            .chart [data-tip]:hover::after, .chart [data-tip]:focus::after {
                content: attr(data-tip); position: absolute; top: 0; left: 50%; transform: translateX(-50%); z-index: 5; white-space: nowrap;
                background: var(--bs-body-color); color: var(--bs-body-bg); padding: .2rem .5rem; border-radius: 4px; font-size: .75rem; pointer-events: none;
            }
        </style>
    @endpush
@endonce
<div class="card h-100">
    <div class="card-header"><h2 class="card-title">{{ $title }}</h2></div>
    <div class="card-body chart">
        @if ($data->sum() == 0)
            <p class="text-body-secondary mb-0">Belum ada data.</p>
        @elseif ($horizontal)
            @foreach ($data as $label => $value)
                <div class="chart-row" tabindex="0" data-tip="{{ $label }}: {{ $long($value) }}">
                    <span>{{ $label }}</span>
                    <span class="d-flex align-items-center gap-2"><span class="bar" style="width: {{ round($value / $max * 88, 1) }}%"></span><small>{{ $short($value) }}</small></span>
                </div>
            @endforeach
        @else
            <div class="chart-cols">
                @foreach ($data as $label => $value)
                    <div class="chart-col" tabindex="0" data-tip="{{ $label }}: {{ $long($value) }}">
                        <small class="text-nowrap">{{ $short($value) }}</small>
                        <div class="bar" style="height: {{ round($value / $max * 82, 1) }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="chart-labels" aria-hidden="true">
                @foreach ($data as $label => $value) <span>{{ $label }}</span> @endforeach
            </div>
        @endif
    </div>
</div>
