<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Reserved fee-head model.
 *
 * The table/migration exists, but invoicing currently uses ad-hoc `Invoice.total_amount`
 * instead of fee heads. Kept intentionally so a future "fee structure" feature can be added
 * without another schema change; do not delete without dropping the `fees` table.
 */
#[Fillable(['school_id', 'school_year_id', 'school_class_id', 'name', 'amount'])]
class Fee extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
