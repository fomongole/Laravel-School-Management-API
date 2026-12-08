<?php

namespace App\Models;

use App\Enums\UserRole; // <-- ADDED THIS
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // <-- ADDED THIS
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// <-- ADDED 'role' TO FILLABLE
#[Fillable(['school_id', 'name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    // <-- ADDED HasApiTokens HERE
    use HasApiTokens, HasFactory, Notifiable; 

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class, // <-- ADDED THIS ENUM CAST
        ];
    }

    // Add this to the bottom of the User class:
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}