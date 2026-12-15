<?php

use App\Enums\UserRole;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();

    $this->school = School::factory()->create(['name' => 'Green Valley School']);
    $this->admin = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => UserRole::ADMIN,
    ]);
});

it('loads the standard grading scale when the school has none configured', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->assertSet('bands.0.letter', 'A')
        ->assertSet('bands.0.min', 80)
        ->assertSet('bands.11.letter', 'E')
        ->assertSet('bands.11.min', 0)
        ->assertSee('Excellent')
        ->assertSee('Fail');
});

it('saves a custom grading scale for the admin school', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
            ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Grading scale updated for Green Valley School.');

    // JSON object keys are unordered: MySQL returns them sorted (min, letter, remark),
    // SQLite keeps the written order. Compare values, not key order.
    expect($this->school->fresh()->grading_scale)->toEqual([
        ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
        ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
    ]);
});

it('orders a saved scale from the highest grade to the lowest', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [
            ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect($this->school->fresh()->grading_scale)->toEqual([
        ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
        ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
    ]);
});

it('requires a grade that starts at zero percent', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
            ['letter' => 'F', 'min' => 40, 'remark' => 'Fail'],
        ])
        ->call('save')
        ->assertHasErrors(['bands'])
        ->assertSee('Include a grade that starts at 0% so every score has a grade.');

    expect($this->school->fresh()->grading_scale)->toBeNull();
});

it('rejects duplicate letters and duplicate thresholds', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
            ['letter' => 'P', 'min' => 0, 'remark' => 'Fail'],
        ])
        ->call('save')
        ->assertHasErrors(['bands'])
        ->assertSee('Each grade needs a unique letter.');

    Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
            ['letter' => 'D', 'min' => 50, 'remark' => 'Distinction'],
            ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
        ])
        ->call('save')
        ->assertHasErrors(['bands'])
        ->assertSee('Each grade must start at a different percentage.');
});

it('validates required grade fields', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [['letter' => '', 'min' => '', 'remark' => '']])
        ->call('save')
        ->assertHasErrors([
            'bands.0.letter' => 'required',
            'bands.0.min' => 'required',
            'bands.0.remark' => 'required',
        ]);
});

it('lets a super admin configure any school', function () {
    $superAdmin = User::factory()->create([
        'school_id' => null,
        'role' => UserRole::SUPER_ADMIN,
    ]);
    $otherSchool = School::factory()->create(['name' => 'Riverside School']);

    $this->actingAs($superAdmin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->set('selectedSchoolId', $otherSchool->id)
        ->set('bands', [
            ['letter' => 'A', 'min' => 70, 'remark' => 'Great'],
            ['letter' => 'E', 'min' => 0, 'remark' => 'Fail'],
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect($otherSchool->fresh()->grading_scale)->toEqual([
        ['letter' => 'A', 'min' => 70, 'remark' => 'Great'],
        ['letter' => 'E', 'min' => 0, 'remark' => 'Fail'],
    ])
        ->and($this->school->fresh()->grading_scale)->toBeNull();
});

it('shows the scale read-only to teachers', function () {
    $teacher = User::factory()->create([
        'school_id' => $this->school->id,
        'role' => UserRole::TEACHER,
    ]);

    $this->actingAs($teacher)
        ->get('/grading-scale')
        ->assertOk()
        ->assertSee('Only school admins can change the grading scale.')
        ->assertDontSee('Save grading scale');

    $component = Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
            ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
        ]);

    expect(fn () => $component->instance()->save())->toThrow(HttpException::class)
        ->and($this->school->fresh()->grading_scale)->toBeNull();
});

it('disables save when nothing changed and enables it after an edit', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::⚡manage-grading-scale')
        ->assertSet('savedBands.0.letter', 'A')
        ->assertSee('No changes to save.')
        ->set('bands.0.remark', 'Outstanding')
        ->assertDontSee('No changes to save.');
});

it('asks for confirmation before removing a grade row', function () {
    $this->actingAs($this->admin);

    $component = Livewire::test('pages::⚡manage-grading-scale')
        ->set('bands', [
            ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
            ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->call('confirmRemoveBand', 0)
        ->assertSet('confirmingRemovalIndex', 0)
        ->assertSee('Remove grade?')
        ->assertSee('Remove the');

    expect($component->get('bands'))->toHaveCount(2);

    $component->call('removeBand')
        ->assertSet('confirmingRemovalIndex', null);

    expect($component->get('bands'))->toHaveCount(1)
        ->and($component->get('bands')[0]['letter'])->toBe('F');

    $component->call('save')->assertHasNoErrors();

    expect($this->school->fresh()->grading_scale)->toEqual([
        ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
    ]);
});
