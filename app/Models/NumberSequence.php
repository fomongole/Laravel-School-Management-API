<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SequenceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The per-school counter behind system-generated numbers (admission, employee).
 *
 * One row exists per school, document type and year. The row is locked while it is
 * incremented, which is what makes number issuance safe under concurrent requests.
 */
#[Fillable(['school_id', 'type', 'period', 'last_number'])]
class NumberSequence extends Model
{
    protected function casts(): array
    {
        return [
            'type' => SequenceType::class,
            'period' => 'integer',
            'last_number' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
