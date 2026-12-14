<div
    x-data="somaSearchableSelect({
        options: @js($options),
        value: $wire.entangle('value'){{ $live ? '.live' : '' }},
        multiple: @js($multiple),
        placeholder: @js($placeholder),
        idPrefix: @js($inputId),
    })"
    x-on:click.outside="closeList()"
    class="soma-searchable-select"
>
    <div class="soma-select-control" :class="{ 'is-open': open, 'is-invalid': @js($invalid) }">
        @if ($multiple)
            <div class="soma-select-tags" x-show="selectedOptions.length">
                <template x-for="option in selectedOptions" :key="option.value">
                    <span class="soma-select-tag">
                        <span x-text="option.label"></span>
                        <button
                            type="button"
                            x-on:click.stop="removeOption(option)"
                            :aria-label="'Remove ' + option.label"
                        >×</button>
                    </span>
                </template>
            </div>
        @endif

        <input
            id="{{ $inputId }}"
            type="text"
            role="combobox"
            aria-autocomplete="list"
            aria-haspopup="listbox"
            aria-controls="{{ $listboxId }}"
            @if ($required) aria-required="true" @endif
            aria-expanded="false"
            @if ($invalid)
                aria-invalid="true"
                aria-describedby="{{ $inputId }}-error"
            @endif
            x-bind:aria-expanded="open.toString()"
            x-bind:aria-activedescendant="activeIndex >= 0 ? idPrefix + '-option-' + activeIndex : null"
            x-bind:value="{{ $multiple ? 'query' : '(open ? query : selectedLabel)' }}"
            x-bind:placeholder="{{ $multiple ? "(selectedOptions.length ? '' : placeholder)" : 'placeholder' }}"
            x-on:input="updateQuery($event.target.value)"
            x-on:click="if (! open) openList()"
            x-on:keydown="handleKeydown($event)"
            autocomplete="off"
            spellcheck="false"
            class="soma-select-input"
        >

        @if (! $multiple)
            <button
                type="button"
                x-show="selectedLabel"
                x-on:click="clearSelection()"
                class="soma-select-clear"
                aria-label="Clear selection"
            >
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                </svg>
            </button>
        @endif

        <svg class="soma-select-chevron" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </div>

    <ul
        id="{{ $listboxId }}"
        role="listbox"
        x-cloak
        x-show="open"
        @if ($multiple) aria-multiselectable="true" @endif
        class="soma-select-options"
    >
        <template x-for="(option, index) in filteredOptions" :key="option.value">
            <li
                :id="idPrefix + '-option-' + index"
                role="option"
                :aria-selected="isSelected(option).toString()"
                :class="{ 'is-active': index === activeIndex, 'is-selected': isSelected(option) }"
                x-on:mousemove="activeIndex = index"
                x-on:mousedown.prevent
                x-on:click="selectOption(option)"
                class="soma-select-option"
            >
                <span class="soma-select-option-label" x-text="option.label"></span>
                <span
                    class="soma-select-option-description"
                    x-show="option.description"
                    x-text="option.description"
                ></span>
            </li>
        </template>

        <li x-show="filteredOptions.length === 0" role="status" class="soma-select-empty">
            No results
        </li>
    </ul>
</div>
