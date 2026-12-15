<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Pagination\AbstractPaginator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Modelable;
use Livewire\Component;

class SearchableSelect extends Component
{
    #[Modelable]
    public string|array|int|null $value = '';

    #[Locked]
    public iterable $options = [];

    #[Locked]
    public string $inputId = '';

    #[Locked]
    public string $listboxId = '';

    #[Locked]
    public string $placeholder = 'Choose an option';

    #[Locked]
    public bool $multiple = false;

    #[Locked]
    public bool $required = false;

    #[Locked]
    public bool $live = false;

    #[Locked]
    public bool $invalid = false;

    public function mount(
        iterable $options,
        string $optionLabel = 'name',
        string $optionValue = 'id',
        ?string $optionDescription = null,
        string $inputId = 'searchable-select',
        string $placeholder = 'Choose an option',
        bool $multiple = false,
        bool $required = false,
        bool $live = false,
        bool $invalid = false,
    ): void {
        // List screens hand us paginators, whose JSON form is the pagination envelope
        // (current_page, data, links, ...) rather than the rows. Unwrap the page so the
        // picker is filled with the records, not an empty list.
        if ($options instanceof AbstractPaginator) {
            $options = $options->getCollection();
        }

        $this->options = collect($options)
            ->map(function ($option) use ($optionLabel, $optionValue, $optionDescription) {
                return [
                    'value' => (string) data_get($option, $optionValue),
                    'label' => (string) data_get($option, $optionLabel),
                    'description' => $optionDescription
                        ? (string) data_get($option, $optionDescription)
                        : '',
                ];
            })
            ->filter(fn (array $option) => $option['value'] !== '')
            ->values()
            ->all();

        $this->inputId = $inputId;
        $this->listboxId = $inputId.'-options';
        $this->placeholder = $placeholder;
        $this->multiple = $multiple;
        $this->required = $required;
        $this->live = $live;
        $this->invalid = $invalid;
    }

    public function render(): View
    {
        return view('livewire.searchable-select');
    }
}
