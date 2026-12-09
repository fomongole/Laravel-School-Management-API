<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'admission_no' => $this->studentProfile?->admission_no,
            'date_of_birth' => $this->studentProfile?->date_of_birth?->format('Y-m-d'),
            'guardian_name' => $this->studentProfile?->guardian_name,
            'guardian_phone' => $this->studentProfile?->guardian_phone,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
