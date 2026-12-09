<?php

declare(strict_types=1);

namespace App\Enums;

enum AssessmentType: string
{
    case QUIZ = 'quiz';
    case TEST = 'test';
    case EXAM = 'exam';
    case ASSIGNMENT = 'assignment';
    case PROJECT = 'project';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
