document.addEventListener('alpine:init', () => {
    window.Alpine.data('somaAcademicYear', () => ({
        /**
         * Keep the "YYYY/YYYY" template visible while typing: each digit fills the next
         * dash and the rest stay in place ("2---/----", "2025/----", "2025/2026"). The
         * caret always follows the last digit so typing and backspace stay predictable,
         * and the value is pushed back to Livewire through a real input event.
         */
        format(event) {
            const input = event.target;
            const digits = input.value.replace(/\D/g, '').slice(0, 8);
            const display = this.mask(digits);

            if (input.value !== display) {
                input.value = display;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }

            const caret = Math.min(digits.length + (digits.length > 4 ? 1 : 0), display.length);
            input.setSelectionRange(caret, caret);
        },

        mask(digits) {
            if (! digits) return '';

            let result = '';
            let index = 0;

            for (const character of '----/----') {
                if (character === '/') {
                    result += '/';
                } else {
                    result += index < digits.length ? digits[index++] : '-';
                }
            }

            return result;
        },
    }));

    window.Alpine.data('somaSearchableSelect', ({ options, value, multiple, placeholder, idPrefix }) => ({
        options,
        value,
        multiple,
        placeholder,
        idPrefix,
        query: '',
        open: false,
        activeIndex: -1,
        visibleOptionLimit: 6,

        get filteredOptions() {
            const query = this.query.trim().toLocaleLowerCase();

            return this.options
                .filter((option) => `${option.label} ${option.description}`.toLocaleLowerCase().includes(query))
                .slice(0, this.visibleOptionLimit);
        },

        get selectedOptions() {
            const values = this.multiple
                ? (Array.isArray(this.value) ? this.value : []).map(String)
                : [this.value].filter(Boolean).map(String);

            return this.options.filter((option) => values.includes(option.value));
        },

        get selectedLabel() {
            return this.selectedOptions[0]?.label ?? '';
        },

        openList() {
            this.open = true;
            this.query = '';
            this.activeIndex = -1;
        },

        closeList() {
            this.open = false;
            this.query = '';
            this.activeIndex = -1;
        },

        updateQuery(query) {
            this.query = query;
            this.open = true;
            this.activeIndex = this.filteredOptions.length ? 0 : -1;
        },

        isSelected(option) {
            return this.selectedOptions.some((selected) => selected.value === option.value);
        },

        selectOption(option) {
            if (this.multiple) {
                const values = (Array.isArray(this.value) ? this.value : []).map(String);

                this.value = values.includes(option.value)
                    ? values.filter((value) => value !== option.value)
                    : [...values, option.value];

                return;
            }

            this.value = option.value;
            this.closeList();
        },

        removeOption(option) {
            this.value = (Array.isArray(this.value) ? this.value : [])
                .map(String)
                .filter((value) => value !== option.value);
        },

        clearSelection() {
            this.value = this.multiple ? [] : '';
            this.query = '';
            this.activeIndex = -1;
        },

        moveActive(direction) {
            this.open = true;

            const count = this.filteredOptions.length;

            if (! count) {
                this.activeIndex = -1;

                return;
            }

            if (this.activeIndex === -1) {
                this.activeIndex = direction > 0 ? 0 : count - 1;

                return;
            }

            this.activeIndex = (this.activeIndex + direction + count) % count;
        },

        handleKeydown(event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                this.moveActive(event.key === 'ArrowDown' ? 1 : -1);
            } else if (event.key === 'Enter' && ! this.open) {
                event.preventDefault();
                this.openList();
            } else if (event.key === 'Enter' && this.open) {
                event.preventDefault();

                const option = this.filteredOptions[this.activeIndex] ?? this.filteredOptions[0];

                if (option) this.selectOption(option);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                this.closeList();
            } else if (event.key === 'Backspace' && this.multiple && ! this.query) {
                const values = Array.isArray(this.value) ? this.value : [];

                if (values.length) this.value = values.slice(0, -1);
            }
        },
    }));
});

document.addEventListener('livewire:init', () => {
    window.Livewire.interceptAction(({ action, onFinish }) => {
        onFinish(() => {
            const form = Array.from(document.querySelectorAll('form[wire\\:submit]'))
                .find((element) => element.getAttribute('wire:submit') === action.name);
            const firstInvalidField = form?.querySelector('[aria-invalid="true"]');

            firstInvalidField?.focus();
        });
    });
});