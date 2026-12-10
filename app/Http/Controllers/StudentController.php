<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\Student\StoreStudentRequest;
use App\Http\Requests\Student\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\User;
use App\Services\StudentService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private StudentService $studentService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return StudentResource::collection($this->studentService->getForUser($request->user()));
    }

    public function store(StoreStudentRequest $request)
    {
        $student = $this->studentService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Student created successfully',
            'data' => new StudentResource($student),
        ], 201);
    }

    public function show(Request $request, User $student)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return new StudentResource($this->studentService->find($student, $request->user()));
    }

    public function update(UpdateStudentRequest $request, User $student)
    {
        $student = $this->studentService->update($student, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Student updated successfully',
            'data' => new StudentResource($student),
        ]);
    }

    public function destroy(Request $request, User $student)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $this->studentService->delete($student, $request->user());

        return response()->json(['message' => 'Student deleted successfully']);
    }
}
