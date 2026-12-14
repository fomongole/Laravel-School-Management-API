@props([
    'segments' => [],
    'centerValue' => null,
    'centerLabel' => '',
    'emptyMessage' => 'No data recorded yet.',
])

@php
    $segments = collect($segments)
        ->map(fn ($segment) => [
            'label' => (string) ($segment['label'] ?? ''),
            'value' => (int) ($segment['value'] ?? 0),
            'color' => $segment['color'] ?? 'var(--color-brand-600)',
        ])
        ->filter(fn ($segment) => $segment['value'] > 0)
        ->values();

    $total = $segments->sum('value');
    $offset = 0.0;

    $rings = $segments
        ->map(function ($segment) use (&$offset, $total) {
            $length = $total > 0 ? ($segment['value'] / $total) * 100 : 0;
            $ring = $segment + ['length' => $length, 'offset' => $offset];
            $offset += $length;

            return $ring;
        })
        ->all();

    $hasData = $total > 0;
@endphp

<div {{ $attributes->merge(['class' => 'soma-chart-donut']) }}>
    <div class="soma-chart-donut-ring">
        <svg viewBox="0 0 42 42" aria-hidden="true" focusable="false">
            <circle cx="21" cy="21" r="15.9155" fill="none" style="stroke: var(--color-gray-100)" stroke-width="6.5" />

            @if ($hasData)
                @foreach ($rings as $ring)
                    @php($length = max($ring['length'] - 0.8, 0.5))
                    <circle
                        cx="21"
                        cy="21"
                        r="15.9155"
                        fill="none"
                        style="stroke: {{ $ring['color'] }}"
                        stroke-width="6.5"
                        pathLength="100"
                        stroke-dasharray="{{ $length }} {{ 100 - $length }}"
                        stroke-dashoffset="{{ -$ring['offset'] }}"
                        stroke-linecap="butt"
                    >
                        <title>{{ $ring['label'] }}: {{ number_format($ring['value']) }}</title>
                    </circle>
                @endforeach
            @endif
        </svg>

        <div class="soma-chart-donut-center">
            @if ($hasData && $centerValue)
                <strong>{{ $centerValue }}</strong>
                <span>{{ $centerLabel }}</span>
            @else
                <strong>—</strong>
                <span>No data</span>
            @endif
        </div>
    </div>

    @if ($hasData)
        <div class="soma-chart-legend">
            @foreach ($segments as $segment)
                <div class="soma-chart-legend-item">
                    <span class="soma-chart-legend-dot" style="background: {{ $segment['color'] }}"></span>
                    <span>{{ $segment['label'] }}</span>
                    <span class="soma-chart-legend-meta">{{ (int) round(($segment['value'] / $total) * 100) }}%</span>
                    <span class="soma-chart-legend-value">{{ number_format($segment['value']) }}</span>
                </div>
            @endforeach
        </div>
    @else
        <p class="soma-chart-donut-empty">{{ $emptyMessage }}</p>
    @endif
</div>
