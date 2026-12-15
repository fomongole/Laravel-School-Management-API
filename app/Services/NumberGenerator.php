<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SequenceType;
use App\Models\NumberSequence;
use Illuminate\Support\Facades\DB;

/**
 * Issues the reference numbers a school would otherwise type by hand.
 *
 * Numbers are per school, per document type and per calendar year, e.g. ADM-2026-0001.
 * The counter row is locked while it is incremented, so two simultaneous requests can
 * never receive the same number, and a number is never reused after a record is deleted
 * (the counter only ever moves forward).
 */
class NumberGenerator
{
    /**
     * Reserve and return the next number of the given type for a school.
     */
    public function next(int $schoolId, SequenceType $type): string
    {
        $period = (int) now()->format('Y');

        return DB::transaction(function () use ($schoolId, $type, $period): string {
            // Create the counter on first use. insertOrIgnore leans on the unique index so
            // two first-time requests cannot both insert a counter.
            DB::table('number_sequences')->insertOrIgnore([
                'school_id' => $schoolId,
                'type' => $type->value,
                'period' => $period,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = NumberSequence::query()
                ->where('school_id', $schoolId)
                ->where('type', $type->value)
                ->where('period', $period)
                ->lockForUpdate()
                ->firstOrFail();

            $next = $sequence->last_number + 1;

            $sequence->update(['last_number' => $next]);

            return $type->format($period, $next);
        });
    }
}
