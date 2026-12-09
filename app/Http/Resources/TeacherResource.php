<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'employee_no' => $this->teacherProfile?->employee_no,
            'hire_date' => $this->teacherProfile?->hire_date?->format('Y-m-d'),
            'qualification' => $this->teacherProfile?->qualification,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
