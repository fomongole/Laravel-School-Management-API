@props([
    'labels' => [],
    'values' => [],
    'accent' => 'var(--color-brand-600)',
    'emptyMessage' => 'No data recorded yet.',
])

@php
    $values = array_map(fn ($value) => max(0.0, (float) $value), array_values($values));
    $labels = array_values($labels);
    $count = count($values);
    $rawMax = $count > 0 ? max($values) : 0.0;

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

    $points = [];
    foreach ($values as $index => $value) {
        $points[] = [
            'x' => round($count > 1 ? ($index / ($count - 1)) * 100 : 50, 2),
            'y' => round($niceMax > 0 ? 100 - (($value / $niceMax) * 100) : 100, 2),
            'value' => $value,
        ];
    }

    $linePath = '';
    $areaPath = '';
    if ($count > 0) {
        $linePath = 'M'.$points[0]['x'].' '.$points[0]['y'];
        foreach (array_slice($points, 1) as $point) {
            $linePath .= ' L'.$point['x'].' '.$point['y'];
        }
        $areaPath = $linePath.' L'.$points[$count - 1]['x'].' 100 L'.$points[0]['x'].' 100 Z';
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

    $gradientId = 'soma-line-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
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

                <svg class="soma-chart-svg" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                    <defs>
                        <linearGradient id="{{ $gradientId }}" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0%" style="stop-color: {{ $accent }}; stop-opacity: .3" />
                            <stop offset="100%" style="stop-color: {{ $accent }}; stop-opacity: .02" />
                        </linearGradient>
                    </defs>

                    @if ($hasData)
                        <path d="{{ $areaPath }}" fill="url(#{{ $gradientId }})" />
                        <path
                            d="{{ $linePath }}"
                            fill="none"
                            style="stroke: {{ $accent }}"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            vector-effect="non-scaling-stroke"
                        />
                    @endif
                </svg>

                @if ($hasData)
                    @foreach ($points as $index => $point)
                        <span
                            class="soma-chart-point"
                            style="left: {{ $point['x'] }}%; top: {{ $point['y'] }}%; --soma-chart-accent: {{ $accent }};"
                            title="{{ $labels[$index] ?? '' }}: {{ number_format($point['value']) }}"
                        ></span>
                    @endforeach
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

    <table class="sr-only">
        <caption>{{ $attributes->get('aria-label') ?? 'Chart data' }}</caption>
        <thead>
            <tr>
                <th scope="col">Period</th>
                <th scope="col">Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($labels as $index => $label)
                <tr>
                    <th scope="row">{{ $label }}</th>
                    <td>{{ number_format($values[$index] ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
