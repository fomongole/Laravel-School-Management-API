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

// <-- ADDED 'role' TO FILLABLE
#[Fillable(['name', 'email', 'password', 'role'])] 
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
}