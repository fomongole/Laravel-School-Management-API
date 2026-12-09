<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Assessment\StoreAssessmentRequest;
use App\Http\Resources\AssessmentResource;
use App\Services\AssessmentService;

class AssessmentController extends Controller
{
    public function __construct(private AssessmentService $assessmentService) {}

    public function store(StoreAssessmentRequest $request)
    {
        $assessment = $this->assessmentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Assessment created successfully',
            'data' => new AssessmentResource($assessment),
        ], 201);
    }
}
