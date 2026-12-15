<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Documents whose references are issued sequentially per school by the NumberGenerator.
 *
 * Each type has its own counter, prefix and label, so a school can issue admission and
 * employee numbers independently without the two sequences interfering.
 */
enum SequenceType: string
{
    case ADMISSION_NO = 'admission_no';
    case EMPLOYEE_NO = 'employee_no';

    /**
     * Prefix printed on the document, e.g. "ADM" in ADM-2026-0001.
     */
    public function prefix(): string
    {
        return match ($this) {
            self::ADMISSION_NO => 'ADM',
            self::EMPLOYEE_NO => 'EMP',
        };
    }

    /**
     * Human label used in validation messages and form hints.
     */
    public function label(): string
    {
        return match ($this) {
            self::ADMISSION_NO => 'admission number',
            self::EMPLOYEE_NO => 'employee number',
        };
    }

    /**
     * Render an issued reference: prefix, period (year) and the zero-padded sequence.
     */
    public function format(int $period, int $number): string
    {
        return sprintf('%s-%d-%04d', $this->prefix(), $period, $number);
    }
}
