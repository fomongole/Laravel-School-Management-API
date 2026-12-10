<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\Teacher\StoreTeacherRequest;
use App\Http\Requests\Teacher\UpdateTeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Models\User;
use App\Services\TeacherService;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private TeacherService $teacherService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        return TeacherResource::collection($this->teacherService->getForUser($request->user()));
    }

    public function store(StoreTeacherRequest $request)
    {
        $teacher = $this->teacherService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Teacher created successfully',
            'data' => new TeacherResource($teacher),
        ], 201);
    }

    public function show(Request $request, User $teacher)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        return new TeacherResource($this->teacherService->find($teacher, $request->user()));
    }

    public function update(UpdateTeacherRequest $request, User $teacher)
    {
        $teacher = $this->teacherService->update($teacher, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Teacher updated successfully',
            'data' => new TeacherResource($teacher),
        ]);
    }

    public function destroy(Request $request, User $teacher)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $this->teacherService->delete($teacher, $request->user());

        return response()->json(['message' => 'Teacher deleted successfully']);
    }
}
