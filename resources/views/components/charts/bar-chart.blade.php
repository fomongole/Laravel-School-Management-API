@props([
    'labels' => [],
    'series' => [],
    'emptyMessage' => 'No data recorded yet.',
])

@php
    $labels = array_values($labels);
    $series = collect($series)
        ->map(fn ($item) => [
            'label' => (string) ($item['label'] ?? ''),
            'color' => $item['color'] ?? 'var(--color-brand-600)',
            'values' => array_map(fn ($value) => max(0.0, (float) $value), array_values($item['values'] ?? [])),
        ])
        ->all();

    $allValues = collect($series)->flatMap(fn ($item) => $item['values'])->all();
    $rawMax = $allValues === [] ? 0.0 : max($allValues);

    $niceMax = 0.0;
    if ($rawMax > 0) {
        $magnitude = 10 ** floor(log10($rawMax));

        foreach ([1, 2, 2.5, 5, 10] as $step) {
            if ($step * $magnitude >= $rawMax) {
                $niceMax = $step * $magnitude;
                break;
            }
        }
    }

    $formatTick = function (float $value): string {
        if ($value >= 1000000) {
            return rtrim(rtrim(number_format($value / 1000000, 1), '0'), '.').'M';
        }

        if ($value >= 1000) {
            return rtrim(rtrim(number_format($value / 1000, 1), '0'), '.').'k';
        }

        return number_format($value, 0);
    };

    $hasData = $rawMax > 0;
@endphp

<div {{ $attributes->merge(['class' => 'soma-chart']) }}>
    <div class="soma-chart-body">
        <div class="soma-chart-y-axis" aria-hidden="true">
            @foreach ([$niceMax, $niceMax / 2, 0.0] as $tick)
                <span>{{ $hasData || $loop->last ? $formatTick((float) $tick) : '' }}</span>
            @endforeach
        </div>

        <div class="soma-chart-main">
            <div class="soma-chart-plot">
                <div class="soma-chart-grid" aria-hidden="true"></div>

                @if ($hasData)
                    <div class="soma-chart-bars">
                        @foreach ($labels as $index => $label)
                            <div class="soma-chart-bar-group">
                                @foreach ($series as $item)
                                    @php($value = $item['values'][$index] ?? 0)
                                    <span
                                        class="soma-chart-bar"
                                        style="height: {{ $value > 0 ? max(($value / $niceMax) * 100, 3) : 0 }}%; background: {{ $item['color'] }};"
                                        title="{{ $label }} · {{ $item['label'] }}: {{ number_format($value) }}"
                                    ></span>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="soma-chart-empty">{{ $emptyMessage }}</p>
                @endif
            </div>

            <div class="soma-chart-x-axis" style="--soma-chart-columns: {{ max(count($labels), 1) }};" aria-hidden="true">
                @foreach ($labels as $label)
                    <span>{{ $label }}</span>
                @endforeach
            </div>
        </div>
    </div>

    @if ($hasData)
        <div class="soma-chart-series-legend">
            @foreach ($series as $item)
                <span class="soma-chart-legend-item">
                    <span class="soma-chart-legend-dot" style="background: {{ $item['color'] }}"></span>
                    {{ $item['label'] }}
                </span>
            @endforeach
        </div>
    @endif

    <table class="sr-only">
        <caption>{{ $attributes->get('aria-label') ?? 'Chart data' }}</caption>
        <thead>
            <tr>
                <th scope="col">Period</th>
                @foreach ($series as $item)
                    <th scope="col">{{ $item['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($labels as $index => $label)
                <tr>
                    <th scope="row">{{ $label }}</th>
                    @foreach ($series as $item)
                        <td>{{ number_format($item['values'][$index] ?? 0) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
