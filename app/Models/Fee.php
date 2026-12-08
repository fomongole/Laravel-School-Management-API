<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['school_id', 'school_year_id', 'school_class_id', 'name', 'amount'])]
class Fee extends Model
{
    protected function casts(): array { return ['amount' => 'decimal:2']; }
}