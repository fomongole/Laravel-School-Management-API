<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use \Illuminate\Database\Eloquent\Relations\HasMany;
use \Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['school_id', 'name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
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
            'role' => UserRole::class,
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

        public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class);
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

        // A user has one parent profile (if they are a parent)
    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class);
    }

    // A parent user can have many student users (their children)
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,       // The related model
            'parent_student',  // The pivot table
            'parent_id',       // Foreign key for this model (parent)
            'student_id'       // Foreign key for the related model (student)
        )->withTimestamps();
    }

    // A student user can have many parent users
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,       // The related model
            'parent_student',  // The pivot table
            'student_id',      // Foreign key for this model (student)
            'parent_id'        // Foreign key for the related model (parent)
        )->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function marks(): HasMany
    {
        // A user (student) can have many marks across different assessments
        return $this->hasMany(Mark::class, 'student_id');
    }
}