<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\AuthorizesRoles;
use App\Http\Requests\SchoolClass\StoreSchoolClassRequest;
use App\Http\Requests\SchoolClass\UpdateSchoolClassRequest;
use App\Http\Resources\SchoolClassResource;
use App\Models\SchoolClass;
use App\Services\SchoolClassService;
use Illuminate\Http\Request;

class SchoolClassController extends Controller
{
    use AuthorizesRoles;

    public function __construct(private SchoolClassService $schoolClassService) {}

    public function index(Request $request)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        $classes = $this->schoolClassService->getForUser($request->user());

        return SchoolClassResource::collection($classes);
    }

    public function store(StoreSchoolClassRequest $request)
    {
        $class = $this->schoolClassService->create($request->validated(), $request->user());

        return response()->json([
            'message' => 'Class created successfully',
            'data' => new SchoolClassResource($class),
        ], 201);
    }

    public function show(Request $request, SchoolClass $schoolClass)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN, UserRole::TEACHER);

        return new SchoolClassResource($this->schoolClassService->find($schoolClass, $request->user()));
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass)
    {
        $schoolClass = $this->schoolClassService->update($schoolClass, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Class updated successfully',
            'data' => new SchoolClassResource($schoolClass),
        ]);
    }

    public function destroy(Request $request, SchoolClass $schoolClass)
    {
        $this->authorizeRole(UserRole::ADMIN, UserRole::SUPER_ADMIN);

        $this->schoolClassService->delete($schoolClass, $request->user());

        return response()->json(['message' => 'Class deleted successfully']);
    }
}
