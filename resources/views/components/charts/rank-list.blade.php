@props([
    'items' => [],
    'emptyMessage' => 'No records yet.',
])

@php
    $items = collect($items)
        ->map(fn ($item) => [
            'label' => (string) ($item['label'] ?? ''),
            'value' => max(0, (int) ($item['value'] ?? 0)),
        ])
        ->sortByDesc('value')
        ->values();

    $max = $items->max('value') ?: 0;
    $total = $items->sum('value');
@endphp

@if ($items->isEmpty() || $max === 0)
    <div class="soma-chart-rank-empty">
        <p>{{ $emptyMessage }}</p>
    </div>
@else
    <ul class="soma-chart-ranks">
        @foreach ($items as $item)
            <li>
                <div class="soma-chart-rank-head">
                    <span>{{ $item['label'] }}</span>
                    <strong>{{ number_format($item['value']) }}</strong>
                </div>
                <div class="soma-chart-rank-track">
                    <span
                        class="soma-chart-rank-fill"
                        style="width: {{ max(($item['value'] / $max) * 100, 4) }}%;"
                    ></span>
                </div>
            </li>
        @endforeach
    </ul>

    <p class="soma-chart-rank-total">{{ number_format($total) }} students shown</p>
@endif
