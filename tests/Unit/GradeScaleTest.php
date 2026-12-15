<?php

use App\Services\GradeScale;

it('resolves percentages with the standard grading scale', function () {
    $bands = GradeScale::forSchool(null);

    expect(GradeScale::resolve($bands, 100)['letter'])->toBe('A')
        ->and(GradeScale::resolve($bands, 80)['letter'])->toBe('A')
        ->and(GradeScale::resolve($bands, 79.9)['letter'])->toBe('A-')
        ->and(GradeScale::resolve($bands, 65)['letter'])->toBe('B')
        ->and(GradeScale::resolve($bands, 50)['letter'])->toBe('C')
        ->and(GradeScale::resolve($bands, 49.9)['letter'])->toBe('C-')
        ->and(GradeScale::resolve($bands, 0)['letter'])->toBe('E')
        ->and(GradeScale::resolve($bands, 0)['remark'])->toBe('Fail');
});

it('derives the upper bound of each band from the next grade', function () {
    $ranges = GradeScale::ranges([
        ['letter' => 'F', 'min' => 0, 'remark' => 'Fail'],
        ['letter' => 'P', 'min' => 50, 'remark' => 'Pass'],
    ]);

    expect($ranges)->toBe([
        ['letter' => 'P', 'min' => 50, 'max' => 100, 'remark' => 'Pass'],
        ['letter' => 'F', 'min' => 0, 'max' => 49, 'remark' => 'Fail'],
    ]);
});

it('formats ranking positions as ordinals', function () {
    expect(GradeScale::ordinal(1))->toBe('1st')
        ->and(GradeScale::ordinal(2))->toBe('2nd')
        ->and(GradeScale::ordinal(3))->toBe('3rd')
        ->and(GradeScale::ordinal(4))->toBe('4th')
        ->and(GradeScale::ordinal(11))->toBe('11th')
        ->and(GradeScale::ordinal(12))->toBe('12th')
        ->and(GradeScale::ordinal(13))->toBe('13th')
        ->and(GradeScale::ordinal(21))->toBe('21st')
        ->and(GradeScale::ordinal(22))->toBe('22nd')
        ->and(GradeScale::ordinal(23))->toBe('23rd');
});
