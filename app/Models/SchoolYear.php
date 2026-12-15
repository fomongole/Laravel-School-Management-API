<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['school_id', 'name', 'start_date', 'end_date', 'is_active'])]
class SchoolYear extends Model
{
    use HasFactory;

    /**
     * A school year label always spans two consecutive calendar years, e.g. "2025/2026".
     */
    public const NAME_PATTERN = '/^\d{4}\/\d{4}$/';

    /**
     * Turn a typed or pasted label into "YYYY/YYYY", so users only have to type the digits.
     *
     * Anything that is not a digit is ignored, which makes "20252026", "2025-2026" and
     * "2025 / 2026" all resolve to the same canonical value.
     */
    public static function normalizeName(string $value): string
    {
        $digits = substr(preg_replace('/\D+/', '', $value) ?? '', 0, 8);

        return strlen($digits) > 4
            ? substr($digits, 0, 4).'/'.substr($digits, 4)
            : $digits;
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
