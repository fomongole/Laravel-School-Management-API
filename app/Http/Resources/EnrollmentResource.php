<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student' => [
                'id' => $this->student->id,
                'name' => $this->student->name,
                'admission_no' => $this->student->studentProfile?->admission_no,
            ],
            'class' => [
                'id' => $this->schoolClass->id,
                'name' => $this->schoolClass->name,
            ],
            'year' => [
                'id' => $this->schoolYear->id,
                'name' => $this->schoolYear->name,
            ],
            'status' => $this->status,
            'enrolled_at' => $this->enrolled_at->format('Y-m-d'),
        ];
    }
}
