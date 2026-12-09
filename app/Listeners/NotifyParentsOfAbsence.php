<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\StudentMarkedAbsent;
use App\Notifications\StudentAbsentNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyParentsOfAbsence implements ShouldQueue
{
    public function handle(StudentMarkedAbsent $event): void
    {
        $student = $event->attendance->student;

        if (! $student) {
            return;
        }

        // Notify ALL parents of the student — this works because we built the pivot relationship
        foreach ($student->parents as $parent) {
            $parent->notify(new StudentAbsentNotification($event->attendance));
        }
    }
}
