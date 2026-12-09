<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssessmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_class_id' => $this->school_class_id,
            'subject_id' => $this->subject_id,
            'name' => $this->name,
            'type' => $this->type,
            'max_score' => $this->max_score,
            'date' => $this->date->format('Y-m-d'),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
