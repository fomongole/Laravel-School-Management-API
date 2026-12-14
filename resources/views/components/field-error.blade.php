@props(['field', 'id'])

@error($field)
    <span id="{{ $id }}" role="alert" class="text-red-500 text-xs">{{ $message }}</span>
@enderror
