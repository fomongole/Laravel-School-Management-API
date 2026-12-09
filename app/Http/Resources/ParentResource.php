<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'school_id' => $this->school_id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'phone' => $this->parentProfile?->phone,
            'occupation' => $this->parentProfile?->occupation,
            'relationship' => $this->parentProfile?->relationship,
            'children' => $this->whenLoaded('children', fn () => $this->children->map(fn ($child) => [
                'id' => $child->id,
                'name' => $child->name,
                'admission_no' => $child->studentProfile?->admission_no,
            ])),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
