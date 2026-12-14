@props(['type' => 'checkbox'])

<label class="soma-choice {{ $attributes->get('class') }}">
    <input type="{{ $type }}" {{ $attributes->except('class') }}>
    <span>{{ $slot }}</span>
</label>
