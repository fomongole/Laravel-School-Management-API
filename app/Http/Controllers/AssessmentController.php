<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\Assessment\StoreAssessmentRequest;
use App\Http\Requests\Assessment\UpdateAssessmentRequest;
use App\Http\Resources\AssessmentResource;
use App\Models\Assessment;
use App\Services\AssessmentService;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private AssessmentService $assessmentService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return AssessmentResource::collection($this->assessmentService->getForUser($request->user()));
    }

    public function store(StoreAssessmentRequest $request)
    {
        $assessment = $this->assessmentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Assessment created successfully',
            'data' => new AssessmentResource($assessment),
        ], 201);
    }

    public function show(Request $request, Assessment $assessment)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return new AssessmentResource($this->assessmentService->find($assessment, $request->user()));
    }

    public function update(UpdateAssessmentRequest $request, Assessment $assessment)
    {
        $assessment = $this->assessmentService->update($assessment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Assessment updated successfully',
            'data' => new AssessmentResource($assessment),
        ]);
    }

    public function destroy(Request $request, Assessment $assessment)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        $this->assessmentService->delete($assessment, $request->user());

        return response()->json(['message' => 'Assessment deleted successfully']);
    }
}
