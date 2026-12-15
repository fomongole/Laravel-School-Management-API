<?php

use App\Enums\UserRole;
use App\Livewire\Concerns\HasFormValidationMessages;
use App\Models\School;
use App\Services\GradeScale;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.admin')] class extends Component
{
    use HasFormValidationMessages;

    public $selectedSchoolId = null;

    /** @var list<array{letter: string, min: int, remark: string}> */
    public $bands = [];

    /**
     * Snapshot of the last saved/loaded bands, used to disable Save when unchanged.
     *
     * @var list<array{letter: string, min: int, remark: string}>
     */
    public array $savedBands = [];

    public ?int $confirmingRemovalIndex = null;

    public function mount(): void
    {
        $this->selectedSchoolId = $this->availableSchools()->first()?->id;
        $this->loadBands();
    }

    public function updatedSelectedSchoolId(): void
    {
        $this->loadBands();
        $this->resetValidation();
        $this->confirmingRemovalIndex = null;
    }

    public function addBand(): void
    {
        $this->ensureCanEdit();

        $this->bands[] = ['letter' => '', 'min' => 0, 'remark' => ''];
        $this->confirmingRemovalIndex = null;
    }

    public function confirmRemoveBand(int $index): void
    {
        $this->ensureCanEdit();

        if (count($this->bands) <= 1 || ! array_key_exists($index, $this->bands)) {
            return;
        }

        $this->confirmingRemovalIndex = $index;
    }

    public function cancelRemoveBand(): void
    {
        $this->confirmingRemovalIndex = null;
    }

    public function removeBand(?int $index = null): void
    {
        $this->ensureCanEdit();

        $index ??= $this->confirmingRemovalIndex;

        if ($index === null || count($this->bands) <= 1 || ! array_key_exists($index, $this->bands)) {
            $this->confirmingRemovalIndex = null;

            return;
        }

        unset($this->bands[$index]);
        $this->bands = array_values($this->bands);
        $this->confirmingRemovalIndex = null;
        $this->resetValidation();
    }

    public function resetToDefault(): void
    {
        $this->ensureCanEdit();

        $this->bands = $this->snapshotBands(GradeScale::DEFAULT_BANDS);
        $this->resetValidation();

        session()->flash(
            'message',
            $this->hasUnsavedChanges()
                ? 'Standard grading scale loaded. Save to apply it.'
                : 'Standard grading scale is already in use.',
        );
    }

    public function save(): void
    {
        $this->ensureCanEdit();

        $validated = $this->validate();
        $bands = GradeScale::normalize($validated['bands']);
        $mins = array_column($bands, 'min');
        $letters = array_map(fn (array $band): string => mb_strtolower($band['letter']), $bands);

        if (! in_array(0, $mins, true)) {
            $this->addError('bands', 'Include a grade that starts at 0% so every score has a grade.');

            return;
        }

        if (count($mins) !== count(array_unique($mins))) {
            $this->addError('bands', 'Each grade must start at a different percentage.');

            return;
        }

        if (count($letters) !== count(array_unique($letters))) {
            $this->addError('bands', 'Each grade needs a unique letter.');

            return;
        }

        $school = $this->school();

        if ($school === null) {
            $this->addError('selectedSchoolId', 'Select a school to configure.');

            return;
        }

        $school->update(['grading_scale' => $bands]);

        $this->bands = $this->snapshotBands($bands);
        $this->savedBands = $this->snapshotBands($bands);

        session()->flash('message', 'Grading scale updated for '.$school->name.'.');
    }

    public function canEdit(): bool
    {
        return in_array(auth()->user()->role, [UserRole::ADMIN, UserRole::SUPER_ADMIN], true);
    }

    public function hasUnsavedChanges(): bool
    {
        return $this->snapshotBands($this->bands) !== $this->savedBands;
    }

    public function render()
    {
        $confirmingRemoval = $this->confirmingRemovalIndex !== null
            ? ($this->bands[$this->confirmingRemovalIndex] ?? null)
            : null;

        return $this->view([
            'schools' => $this->availableSchools(),
            'ranges' => GradeScale::ranges($this->bands),
            'confirmingRemoval' => $confirmingRemoval,
            'hasUnsavedChanges' => $this->hasUnsavedChanges(),
        ]);
    }

    protected function rules(): array
    {
        return [
            'selectedSchoolId' => 'required|integer|exists:schools,id',
            'bands' => 'required|array|min:1|max:20',
            'bands.*.letter' => 'required|string|max:4',
            'bands.*.min' => 'required|integer|min:0|max:100',
            'bands.*.remark' => 'required|string|max:40',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'selectedSchoolId' => 'school',
            'bands' => 'grading scale',
            'bands.*.letter' => 'grade',
            'bands.*.min' => 'starting percentage',
            'bands.*.remark' => 'remark',
        ];
    }

    private function loadBands(): void
    {
        $bands = $this->snapshotBands(GradeScale::forSchool($this->school()));

        $this->bands = $bands;
        $this->savedBands = $bands;
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $bands
     * @return list<array{letter: string, min: int, remark: string}>
     */
    private function snapshotBands(array $bands): array
    {
        $snapshot = [];

        foreach (array_values($bands) as $band) {
            $snapshot[] = [
                'letter' => trim((string) ($band['letter'] ?? '')),
                'min' => max(0, min(100, (int) ($band['min'] ?? 0))),
                'remark' => trim((string) ($band['remark'] ?? '')),
            ];
        }

        return $snapshot;
    }

    private function school(): ?School
    {
        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            return School::find(auth()->user()->school_id);
        }

        return $this->selectedSchoolId ? School::find($this->selectedSchoolId) : null;
    }

    private function availableSchools()
    {
        $query = School::query()->orderBy('name');

        if (auth()->user()->role !== UserRole::SUPER_ADMIN) {
            $query->whereKey(auth()->user()->school_id);
        }

        return $query->get(['id', 'name']);
    }

    private function ensureCanEdit(): void
    {
        abort_unless(
            $this->canEdit(),
            403,
            'Only school admins can change the grading scale.',
        );
    }
};
