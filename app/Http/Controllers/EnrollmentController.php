<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\Enrollment\StoreEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private EnrollmentService $enrollmentService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return EnrollmentResource::collection($this->enrollmentService->getForUser($request->user()));
    }

    public function store(StoreEnrollmentRequest $request)
    {
        $enrollment = $this->enrollmentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Student enrolled successfully',
            'data' => new EnrollmentResource($enrollment),
        ], 201);
    }

    public function show(Request $request, Enrollment $enrollment)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return new EnrollmentResource($this->enrollmentService->find($enrollment, $request->user()));
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment)
    {
        $enrollment = $this->enrollmentService->update($enrollment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Enrollment updated successfully',
            'data' => new EnrollmentResource($enrollment),
        ]);
    }

    public function destroy(Request $request, Enrollment $enrollment)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $this->enrollmentService->delete($enrollment, $request->user());

        return response()->json(['message' => 'Enrollment deleted successfully']);
    }
}
