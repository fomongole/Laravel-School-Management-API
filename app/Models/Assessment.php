<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AssessmentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['school_id', 'school_class_id', 'subject_id', 'name', 'type', 'max_score', 'date'])]
class Assessment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => AssessmentType::class,
            'max_score' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }
}
