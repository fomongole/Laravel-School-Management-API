<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\Subject\StoreSubjectRequest;
use App\Http\Requests\Subject\UpdateSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Subject;
use App\Services\SubjectService;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private SubjectService $subjectService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        $subjects = $this->subjectService->getForUser($request->user());

        return SubjectResource::collection($subjects);
    }

    public function store(StoreSubjectRequest $request)
    {
        $subject = $this->subjectService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Subject created successfully',
            'data' => new SubjectResource($subject),
        ], 201);
    }

    public function show(Request $request, Subject $subject)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return new SubjectResource($this->subjectService->find($subject, $request->user()));
    }

    public function update(UpdateSubjectRequest $request, Subject $subject)
    {
        $subject = $this->subjectService->update($subject, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Subject updated successfully',
            'data' => new SubjectResource($subject),
        ]);
    }

    public function destroy(Request $request, Subject $subject)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $this->subjectService->delete($subject, $request->user());

        return response()->json(['message' => 'Subject deleted successfully']);
    }
}
