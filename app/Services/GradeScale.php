<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\School;

/**
 * Turns a normalised percentage into a letter grade and remark.
 *
 * Schools store an ordered list of grade bands in `schools.grading_scale`. A band only
 * stores its lower bound: the upper bound is implied by the next higher band, so a saved
 * scale can never contain gaps or overlaps. Schools without a custom scale fall back to
 * {@see self::DEFAULT_BANDS}.
 */
class GradeScale
{
    /**
     * Standard fallback scale, highest grade first.
     *
     * @var list<array{letter: string, min: int, remark: string}>
     */
    public const DEFAULT_BANDS = [
        ['letter' => 'A', 'min' => 80, 'remark' => 'Excellent'],
        ['letter' => 'A-', 'min' => 75, 'remark' => 'Excellent'],
        ['letter' => 'B+', 'min' => 70, 'remark' => 'Very good'],
        ['letter' => 'B', 'min' => 65, 'remark' => 'Very good'],
        ['letter' => 'B-', 'min' => 60, 'remark' => 'Good'],
        ['letter' => 'C+', 'min' => 55, 'remark' => 'Good'],
        ['letter' => 'C', 'min' => 50, 'remark' => 'Satisfactory'],
        ['letter' => 'C-', 'min' => 45, 'remark' => 'Satisfactory'],
        ['letter' => 'D+', 'min' => 40, 'remark' => 'Needs improvement'],
        ['letter' => 'D', 'min' => 35, 'remark' => 'Needs improvement'],
        ['letter' => 'D-', 'min' => 30, 'remark' => 'Below average'],
        ['letter' => 'E', 'min' => 0, 'remark' => 'Fail'],
    ];

    /**
     * The bands configured for a school, or the standard scale when none is saved.
     *
     * @return list<array{letter: string, min: int, remark: string}>
     */
    public static function forSchool(?School $school): array
    {
        return self::normalize($school?->grading_scale ?? self::DEFAULT_BANDS);
    }

    /**
     * Sanitise and order bands from highest to lowest threshold.
     *
     * @param  array<int|string, array<string, mixed>>|null  $bands
     * @return list<array{letter: string, min: int, remark: string}>
     */
    public static function normalize(?array $bands): array
    {
        if (empty($bands)) {
            return self::DEFAULT_BANDS;
        }

        $normalized = [];

        foreach ($bands as $band) {
            if (! is_array($band) || ! isset($band['letter'], $band['min'])) {
                continue;
            }

            $letter = trim((string) $band['letter']);

            if ($letter === '') {
                continue;
            }

            $normalized[] = [
                'letter' => $letter,
                'min' => max(0, min(100, (int) $band['min'])),
                'remark' => trim((string) ($band['remark'] ?? '')),
            ];
        }

        if ($normalized === []) {
            return self::DEFAULT_BANDS;
        }

        usort($normalized, fn (array $a, array $b): int => $b['min'] <=> $a['min']);

        return array_values($normalized);
    }

    /**
     * Find the grade that applies to a percentage.
     *
     * @param  list<array{letter: string, min: int, remark: string}>  $bands
     * @return array{letter: string, min: int, max: int, remark: string}
     */
    public static function resolve(array $bands, float $percentage): array
    {
        $bands = self::normalize($bands);
        $percentage = max(0, min(100, $percentage));

        foreach ($bands as $index => $band) {
            if ($percentage >= $band['min']) {
                return [
                    'letter' => $band['letter'],
                    'min' => $band['min'],
                    'max' => $index === 0 ? 100 : $bands[$index - 1]['min'] - 1,
                    'remark' => $band['remark'],
                ];
            }
        }

        $lowest = $bands[array_key_last($bands)];

        return [
            'letter' => $lowest['letter'],
            'min' => 0,
            'max' => $lowest['min'] - 1,
            'remark' => $lowest['remark'],
        ];
    }

    /**
     * The full scale with both bounds, highest grade first.
     *
     * @param  list<array{letter: string, min: int, remark: string}>  $bands
     * @return list<array{letter: string, min: int, max: int, remark: string}>
     */
    public static function ranges(array $bands): array
    {
        $bands = self::normalize($bands);
        $ranges = [];

        foreach ($bands as $index => $band) {
            $ranges[] = [
                'letter' => $band['letter'],
                'min' => $band['min'],
                'max' => $index === 0 ? 100 : $bands[$index - 1]['min'] - 1,
                'remark' => $band['remark'],
            ];
        }

        return $ranges;
    }

    /**
     * Format a ranking position as an ordinal ("1st", "2nd", "11th").
     */
    public static function ordinal(int $position): string
    {
        $modulo100 = $position % 100;

        if ($modulo100 >= 11 && $modulo100 <= 13) {
            return $position.'th';
        }

        return $position.match ($position % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
    }
}
